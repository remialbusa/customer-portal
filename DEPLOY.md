# Manual SSH deployment

GitHub Actions runs the existing CI checks. Production is released explicitly over SSH from a reviewed `main` commit, using the same Git-based workflow as admin-system.

The customer portal lives at `/home4/mcbtsjq1/customer-portal.mcbtsi.com/portal` and serves `https://customer-portal.mcbtsi.com`. Use a separate checkout at `~/customer-portal-release`. The cPanel document root can stay in place.

## One-time checkout

Run on cPanel after approving the cutover.

```bash
git clone --branch main https://github.com/remialbusa/customer-portal.git ~/customer-portal-release
```

## Release

1. Build frontend assets locally with `npm ci` and `npm run build` from `portal/`. Include `portal/public/build` in the approved release commit with an explicit force-add of that path, since the build is ignored by default. Review the artifact and changed files before stage, commit, and push. Wait for CI on the approved `main` commit.
2. Back up the existing portal files before the first cutover. Take a database backup for the first SSH deploy and any release that changes migrations.
3. Connect through the existing cPanel SSH account. From the separate checkout, fast-forward and deploy the full reviewed commit SHA.

```bash
cd ~/customer-portal-release
git pull --ff-only origin main
bash portal/scripts/deploy-ssh.sh "$PWD" "$HOME/customer-portal.mcbtsi.com/portal" REVIEWED_COMMIT_SHA --db-backup-confirmed
```

Pass `--db-backup-confirmed` only after taking the database backup. Subsequent releases with unchanged migrations can omit it. The script verifies the commit and built assets, installs production Composer dependencies before copying release files, keeps server environment and storage files, rebuilds Laravel caches, and checks the portal login over HTTPS. It retains existing files that are absent from the release. For a code rollback, review and release a Git revert with rebuilt assets. Database restore is a separate operation.

Keep the existing cPanel cron running `php artisan schedule:run` every minute. The deployment does not change the scheduler or hosting settings.
