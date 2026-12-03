            @if (session('duplicate_tickets'))
                @php $dupes = session('duplicate_tickets'); @endphp
                <x-ui.card tone="warning" padding="p-5">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-warning/15 text-warning flex items-center justify-center text-xl flex-shrink-0" aria-hidden="true">
                            !
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-base-content">
                                You already have {{ count($dupes) === 1 ? 'an open ticket' : count($dupes) . ' open tickets' }}
                                with the same subject.
                            </h3>
                            <p class="mt-1 text-sm text-base-content/70">
                                Please review the existing request{{ count($dupes) === 1 ? '' : 's' }} — our team may
                                already be working on it.
                            </p>
                            <ul class="mt-3 space-y-2">
                                @foreach ($dupes as $d)
                                    <li class="flex items-start gap-2 bg-base-100 border border-warning/30 rounded-lg px-3 py-2">
                                        <span class="mt-0.5">🎫</span>
                                        <div class="flex-1 min-w-0">
                                            <a href="{{ route('tickets.show', ['id' => $d['id']]) }}"
                                               class="text-primary hover:text-primary/80 font-medium break-words">
                                                #{{ $d['id'] }} — {{ $d['name'] }}
                                            </a>
                                            <div class="text-xs text-base-content/60 mt-0.5 flex flex-wrap gap-x-3 gap-y-0.5">
                                                @if (! empty($d['status_text']))       <span>Status: <span class="font-medium">{{ $d['status_text'] }}</span></span> @endif
                                                @if (! empty($d['request_type_text'])) <span>Type: <span class="font-medium">{{ $d['request_type_text'] }}</span></span> @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            @if (count($dupes) >= 2)
                                <p class="mt-3 text-xs text-base-content/60 italic">
                                    You already have {{ count($dupes) }} open tickets with this subject.
                                    Please contact our support team to consolidate them before submitting a new one.
                                </p>
                            @else
                                <form method="POST"
                                      action="{{ route('tickets.store', ['force' => 1]) }}"
                                      class="mt-3 flex items-center justify-end gap-2">
                                    @csrf
                                    <input type="hidden" name="subject"      value="{{ old('subject') }}">
                                    <input type="hidden" name="description"  value="{{ old('description') }}">
                                    <input type="hidden" name="request_type" value="{{ old('request_type') }}">
                                    <input type="hidden" name="machine_id"   value="{{ old('machine_id') }}">
                                    <input type="hidden" name="brand"        value="{{ old('brand') }}">
                                    <input type="hidden" name="model"        value="{{ old('model') }}">
                                    <input type="hidden" name="serial"       value="{{ old('serial') }}">
                                    <button type="submit" class="btn btn-warning btn-sm">
                                        Submit anyway
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @endif
