#!/usr/bin/env bash
set -euo pipefail

if [[ $# -lt 3 || $# -gt 4 || ! $3 =~ ^[0-9a-f]{40}$ || ( $# -eq 4 && $4 != --db-backup-confirmed ) ]]; then
    echo 'Usage: deploy-ssh.sh CHECKOUT APP_DIR APPROVED_SHA [--db-backup-confirmed]' >&2
    exit 2
fi

checkout=$(cd "$1" && pwd -P)
app_dir=$(cd "$2" && pwd -P)
approved_sha=$3
php_bin=${PHP_BIN:-php}
composer_bin=${COMPOSER_BIN:-/opt/cpanel/composer/bin/composer}
health_url=https://customer-portal.mcbtsi.com/login

checkout_git() (
    cd "$checkout"
    git "$@"
)

if [[ "$app_dir" != "$HOME/customer-portal.mcbtsi.com/portal" || "$checkout" == "$app_dir" || ! -f "$app_dir/artisan" || ! -f "$app_dir/.env" ]]; then
    echo 'Expected the existing customer portal application and a separate release checkout.' >&2
    exit 1
fi

mkdir -p "$app_dir/storage/app"
exec 9>"$app_dir/storage/app/ssh-deploy.lock"
flock -n 9 || { echo 'A customer portal deployment is already running.' >&2; exit 1; }

if [[ $(checkout_git rev-parse --abbrev-ref HEAD) != main || -n $(checkout_git status --porcelain --untracked-files=no) ]]; then
    echo 'Release checkout must be on a clean main branch.' >&2
    exit 1
fi
checkout_git fetch origin main
if [[ $(checkout_git rev-parse FETCH_HEAD) != "$approved_sha" ]]; then
    echo 'The reviewed commit is no longer the head of origin/main.' >&2
    exit 1
fi
checkout_git merge --ff-only "$approved_sha"
if [[ $(checkout_git rev-parse HEAD) != "$approved_sha" ]]; then
    echo 'Release checkout is ahead of the reviewed commit.' >&2
    exit 1
fi

last_release="$app_dir/storage/app/ssh-deploy.sha"
previous_sha=''
if [[ -f "$last_release" ]]; then read -r previous_sha < "$last_release"; fi
needs_migration=true
if [[ "$previous_sha" =~ ^[0-9a-f]{40}$ ]] && checkout_git cat-file -e "$previous_sha^{commit}" 2>/dev/null &&
    checkout_git diff --quiet "$previous_sha" "$approved_sha" -- portal/database/migrations; then
    needs_migration=false
fi
if $needs_migration && [[ ${4:-} != --db-backup-confirmed ]]; then
    echo 'First SSH release or changed migrations. Confirm a database backup before proceeding.' >&2
    exit 1
fi

release=$(mktemp -d)
trap 'rm -rf -- "$release"' EXIT
checkout_git archive "$approved_sha" portal | tar -xf - -C "$release"
cd "$release/portal"
if [[ ! -f public/build/manifest.json ]]; then
    echo 'The reviewed commit must include the locally built public/build assets.' >&2
    exit 1
fi
"$php_bin" -r '
    $manifest = json_decode(file_get_contents("public/build/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
    if (!$manifest) exit(1);
    foreach ($manifest as $entry) {
        foreach (array_merge([$entry["file"]], $entry["css"] ?? [], $entry["assets"] ?? []) as $file) {
            if (!is_file("public/build/" . $file)) {
                fwrite(STDERR, "Missing build asset: " . $file . PHP_EOL);
                exit(1);
            }
        }
    }'
"$php_bin" "$composer_bin" install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts

rsync -a --delay-updates \
    --exclude='/.env*' --exclude='/storage/' --exclude='/bootstrap/cache/' \
    --exclude='/database/*.sqlite*' --exclude='/public/storage' \
    --exclude='/public/hot' --exclude='/tests/' --exclude='/phpunit.xml' \
    ./ "$app_dir/"

cd "$app_dir"
"$php_bin" artisan config:clear
"$php_bin" artisan package:discover --ansi
if $needs_migration; then "$php_bin" artisan migrate --force; fi
"$php_bin" artisan config:cache
"$php_bin" artisan route:cache
"$php_bin" artisan view:cache
status=$(curl --silent --show-error --max-time 20 --output /dev/null --write-out '%{http_code}' "$health_url")
[[ "$status" == 200 ]] || { echo "Portal login health check returned HTTP $status." >&2; exit 1; }
printf '%s\n' "$approved_sha" > "$last_release"
echo "Deploy complete: $approved_sha (login HTTP $status)"
