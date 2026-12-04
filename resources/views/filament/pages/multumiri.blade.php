<x-filament-panels::page>
    <div style="display:grid;gap:16px;">
        <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:16px;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));align-items:end;">
            <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;text-transform:uppercase;">
                Săptămâna
                <select wire:model.live="weekFilter" style="border:1px solid #b9c8bf;border-radius:6px;min-height:42px;padding:8px 10px;background:#fff;">
                    @foreach ($this->weekOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div style="color:#66756e;font-size:13px;">
                @if ($this->selectedWeek)
                    <strong>{{ count($this->meals) }}</strong> zile ·
                    <strong>{{ count($this->cookRecipients) }}</strong> congregații care gătesc ·
                    <strong>{{ count($this->snackRecipients) }}</strong> congregații pentru gustări
                @else
                    Nu există săptămâni înregistrate.
                @endif
            </div>
        </section>

        @if ($this->selectedWeek === null)
            <div style="border:1px dashed #aebcb5;border-radius:8px;color:#66756e;padding:32px;text-align:center;">
                Selectează o săptămână pentru a pregăti mulțumirile.
            </div>
        @else
            @php($thankYou = $this->thankYou)

            @if ($this->hasEstimatedDays)
                <div role="alert" style="background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;color:#92400e;display:grid;gap:3px;padding:12px 14px;">
                    <strong style="font-size:14px;">Unele zile nu au numar real</strong>
                    <span style="font-size:12px;">Zilele fără număr real folosesc estimarea și apar cu „aproximativ” în mesaj.</span>
                </div>
            @endif

            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">
                <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;">
                    Numele tău (doar pentru gustări)
                    <input type="text" wire:model="senderName" maxlength="120" style="border:1px solid #b9c8bf;border-radius:6px;min-height:38px;padding:6px 8px;font-size:13px;">
                </label>
                <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;">
                    Congregația ta (doar pentru gustări)
                    <input type="text" wire:model="senderCongregation" maxlength="120" style="border:1px solid #b9c8bf;border-radius:6px;min-height:38px;padding:6px 8px;font-size:13px;">
                </label>
                <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;">
                    Tonul mesajului
                    <select wire:model.live="tone" style="border:1px solid #b9c8bf;border-radius:6px;min-height:38px;padding:6px 8px;background:#fff;font-size:13px;">
                        <option value="cald">Cald</option>
                        <option value="scurt">Scurt</option>
                    </select>
                </label>
                <label style="align-items:center;color:#334155;display:flex;font-size:13px;gap:8px;min-height:38px;">
                    <input type="checkbox" wire:model.live="includeDayNotes" value="1">
                    Include notele personale în mesajul pentru gătitori
                </label>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:end;">
                    <button type="button" wire:click="save" style="background:#047857;border:1px solid #047857;border-radius:6px;cursor:pointer;color:#fff;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Salvează mulțumirile</button>
                    <span style="color:#66756e;font-size:12px;">{{ $thankYou ? 'Salvat pentru săptămâna aleasă.' : 'Nu este încă salvat.' }}</span>
                </div>
            </section>

            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:16px;display:grid;gap:12px;">
                <header style="display:grid;gap:3px;border-bottom:1px solid #eef2f0;padding-bottom:10px;">
                    <h2 style="font-size:15px;font-weight:800;margin:0;">Date reale</h2>
                    <span style="color:#66756e;font-size:12px;">
                        Completează persoanele servite în fiecare zi. Se salvează automat, iar previzualizarea mesajelor se actualizează.
                    </span>
                </header>

                <div style="overflow-x:auto;">
                    <table style="border-collapse:collapse;font-size:13px;min-width:760px;width:100%;">
                        <thead>
                            <tr style="background:#f8faf9;color:#475569;text-align:left;">
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Ziua</th>
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Congregația</th>
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Estimat</th>
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Persoane servite (real)</th>
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Sursă</th>
                                <th style="border-bottom:1px solid #e2e8e4;padding:8px;">Notă personală</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->meals as $meal)
                                <tr wire:key="real-data-{{ $meal->id }}" style="border-bottom:1px solid #eef2f0;vertical-align:top;">
                                    <td style="padding:8px;white-space:nowrap;">
                                        {{ $meal->meal_date->copy()->locale('ro')->translatedFormat('D, d.m') }}
                                    </td>
                                    <td style="padding:8px;">{{ $meal->cookingCongregation?->name ?? '—' }}</td>
                                    <td style="padding:8px;">{{ $meal->estimated_people }}</td>
                                    <td style="padding:8px;">
                                        <input
                                            type="number"
                                            min="0"
                                            step="1"
                                            wire:model.live.debounce.700ms="dateRows.{{ $meal->id }}.actual"
                                            @disabled(! $this->canEditMeal($meal))
                                            style="border:1px solid #b9c8bf;border-radius:6px;font-size:13px;max-width:110px;min-height:34px;padding:4px 7px;width:100%;"
                                        >
                                        @error("dateRows.{$meal->id}.actual")
                                            <span style="color:#b91c1c;display:block;font-size:11px;margin-top:3px;">{{ $message }}</span>
                                        @enderror
                                    </td>
                                    <td style="padding:8px;">
                                        @if ($meal->hasRealAttendees())
                                            <span style="background:#d1fae5;border-radius:999px;color:#065f46;font-size:11px;font-weight:700;padding:3px 9px;">real</span>
                                        @else
                                            <span style="background:#fef3c7;border-radius:999px;color:#92400e;font-size:11px;font-weight:700;padding:3px 9px;">estimat</span>
                                        @endif
                                    </td>
                                    <td style="padding:8px;">
                                        <input
                                            type="text"
                                            maxlength="300"
                                            wire:model.live.debounce.900ms="dateRows.{{ $meal->id }}.note"
                                            @disabled(! $this->canEditMeal($meal))
                                            placeholder="opțional"
                                            style="border:1px solid #b9c8bf;border-radius:6px;font-size:13px;min-height:34px;padding:4px 7px;width:100%;"
                                        >
                                        @error("dateRows.{$meal->id}.note")
                                            <span style="color:#b91c1c;display:block;font-size:11px;margin-top:3px;">{{ $message }}</span>
                                        @enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @unless ($this->canEditAnyMeal())
                    <p style="color:#66756e;font-size:12px;margin:0;">Doar administratorul sau coordonatorul poate edita datele reale.</p>
                @endunless
            </section>

            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:16px;display:grid;gap:12px;">
                <header style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;border-bottom:1px solid #eef2f0;padding-bottom:10px;">
                    <div>
                        <h2 style="font-size:15px;font-weight:800;margin:0;">Mulțumire pentru congregațiile care gătesc</h2>
                        <span style="color:#66756e;font-size:12px;">Mesaj comun pentru congregațiile care gătesc în această săptămână.</span>
                    </div>
                    @if ($thankYou?->cooks_sent_at)
                        <span style="background:#d1fae5;border-radius:999px;color:#065f46;font-size:11px;font-weight:700;padding:4px 9px;">Trimis {{ $thankYou->cooks_sent_at->translatedFormat('d.m H:i') }}</span>
                    @else
                        <button type="button" wire:click="markSent('cooks')" style="background:#fff;border:1px solid #a7f3d0;border-radius:999px;cursor:pointer;color:#065f46;font-size:11px;font-weight:700;min-height:30px;padding:3px 9px;">Marchează trimis</button>
                    @endif
                </header>

                <div style="display:grid;gap:6px;">
                    <span style="color:#66756e;font-size:12px;font-weight:700;">Destinatari</span>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        @forelse ($this->cookRecipients as $recipient)
                            <span wire:key="cook-{{ $recipient->id }}" style="background:#f0f7f3;border:1px solid #d3e5da;border-radius:999px;color:#065f46;font-size:12px;font-weight:600;padding:4px 9px;">
                                {{ $recipient->name }}
                                @if ($recipient->assistant_phone)
                                    · <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $recipient->assistant_phone) }}?text={{ rawurlencode($cooksMessage) }}" target="_blank" rel="noopener" style="color:#047857;text-decoration:none;">WhatsApp</a>
                                @endif
                            </span>
                        @empty
                            <span style="color:#9aa69f;font-size:12px;">Fără destinatari pentru această săptămână.</span>
                        @endforelse
                    </div>
                </div>

                <div style="display:grid;gap:6px;">
                    <label style="color:#66756e;font-size:12px;font-weight:700;" for="thank-you-cooks">Mesaj editabil</label>
                    <textarea id="thank-you-cooks" x-ref="cooksMessageText" wire:model.blur="cooksMessage" rows="12" maxlength="12000" style="border:1px solid #b9c8bf;border-radius:6px;font-size:13px;line-height:1.5;padding:10px;resize:vertical;">{{ $cooksMessage }}</textarea>
                    @error('cooksMessage') <span style="color:#b91c1c;font-size:12px;">{{ $message }}</span> @enderror
                </div>

                @if ($pendingCooksOverwrite)
                    <div role="alert" style="background:#fef3c7;border:1px solid #f59e0b;border-radius:6px;color:#92400e;display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:12px;padding:9px 11px;">
                        <span>Textul a fost editat manual. Suprascrii cu mesajul regenerat?</span>
                        <button type="button" wire:click="confirmCooksOverwrite" style="background:#b45309;border:1px solid #b45309;border-radius:5px;color:#fff;cursor:pointer;font-size:12px;font-weight:700;padding:4px 9px;">Da, suprascrie</button>
                        <button type="button" wire:click="cancelCooksOverwrite" style="background:#fff;border:1px solid #d6a35c;border-radius:5px;color:#92400e;cursor:pointer;font-size:12px;font-weight:700;padding:4px 9px;">Păstrează textul</button>
                    </div>
                @endif

                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <button type="button" wire:click="generateCooksMessage" style="background:#fff;border:1px solid #a7f3d0;border-radius:6px;cursor:pointer;color:#065f46;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Generează mesajul</button>
                    <button type="button" x-data x-on:click="navigator.clipboard.writeText($refs.cooksMessageText.value); $wire.call('notifyMessageCopied')" style="background:#fff;border:1px solid #b9c8bf;border-radius:6px;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Copiază mesajul</button>
                    <button type="button" x-data x-on:click="window.open('https://wa.me/?text=' + encodeURIComponent($refs.cooksMessageText.value), '_blank')" style="background:#047857;border-radius:6px;border:0;color:#fff;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Trimite pe WhatsApp</button>
                </div>
            </section>

            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:16px;display:grid;gap:12px;">
                <header style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;border-bottom:1px solid #eef2f0;padding-bottom:10px;">
                    <div>
                        <h2 style="font-size:15px;font-weight:800;margin:0;">Mulțumire pentru congregațiile care aduc gustări</h2>
                        <span style="color:#66756e;font-size:12px;">Mesaj separat pentru fiecare congregație, fără totalurile altor congregații.</span>
                    </div>
                    @if ($thankYou?->snacks_sent_at)
                        <span style="background:#d1fae5;border-radius:999px;color:#065f46;font-size:11px;font-weight:700;padding:4px 9px;">Trimis {{ $thankYou->snacks_sent_at->translatedFormat('d.m H:i') }}</span>
                    @else
                        <button type="button" wire:click="markSent('snacks')" style="background:#fff;border:1px solid #a7f3d0;border-radius:999px;cursor:pointer;color:#065f46;font-size:11px;font-weight:700;min-height:30px;padding:3px 9px;">Marchează trimis</button>
                    @endif
                </header>

                @forelse ($this->snackRecipients as $recipient)
                    @php($recipientId = (int) $recipient->id)
                    @php($recipientPhone = preg_replace('/[^0-9]/', '', (string) $recipient->assistant_phone))
                    <div wire:key="snack-message-{{ $recipientId }}" style="border:1px solid #e2e8e4;border-radius:8px;display:grid;gap:10px;padding:12px;">
                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
                            <strong style="color:#065f46;font-size:13px;">{{ $recipient->name }}</strong>
                            @if ($recipientPhone !== '')
                                <span style="color:#66756e;font-size:12px;">{{ $recipient->assistant_phone }}</span>
                            @endif
                        </div>

                        <textarea
                            id="thank-you-snacks-{{ $recipientId }}"
                            x-ref="snackMessage{{ $recipientId }}"
                            wire:model.blur="snackMessages.{{ $recipientId }}"
                            rows="10"
                            maxlength="12000"
                            style="border:1px solid #b9c8bf;border-radius:6px;font-size:13px;line-height:1.5;padding:10px;resize:vertical;"
                        >{{ $snackMessages[$recipientId] ?? '' }}</textarea>
                        @error("snackMessages.{$recipientId}") <span style="color:#b91c1c;font-size:12px;">{{ $message }}</span> @enderror

                        @if ($pendingSnackOverwrite[$recipientId] ?? false)
                            <div role="alert" style="background:#fef3c7;border:1px solid #f59e0b;border-radius:6px;color:#92400e;display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:12px;padding:9px 11px;">
                                <span>Textul a fost editat manual. Suprascrii cu mesajul regenerat?</span>
                                <button type="button" wire:click="confirmSnackOverwrite({{ $recipientId }})" style="background:#b45309;border:1px solid #b45309;border-radius:5px;color:#fff;cursor:pointer;font-size:12px;font-weight:700;padding:4px 9px;">Da, suprascrie</button>
                                <button type="button" wire:click="cancelSnackOverwrite({{ $recipientId }})" style="background:#fff;border:1px solid #d6a35c;border-radius:5px;color:#92400e;cursor:pointer;font-size:12px;font-weight:700;padding:4px 9px;">Păstrează textul</button>
                            </div>
                        @endif

                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                            <button type="button" wire:click="generateSnackMessage({{ $recipientId }})" style="background:#fff;border:1px solid #a7f3d0;border-radius:6px;cursor:pointer;color:#065f46;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Generează mesajul</button>
                            <button type="button" x-data x-on:click="navigator.clipboard.writeText($refs.snackMessage{{ $recipientId }}.value); $wire.call('notifyMessageCopied')" style="background:#fff;border:1px solid #b9c8bf;border-radius:6px;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Copiază mesajul</button>
                            <button type="button" x-data x-on:click="window.open('https://wa.me/{{ $recipientPhone }}?text=' + encodeURIComponent($refs.snackMessage{{ $recipientId }}.value), '_blank')" style="background:#047857;border-radius:6px;border:0;color:#fff;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Trimite pe WhatsApp</button>
                        </div>
                    </div>
                @empty
                    <span style="color:#9aa69f;font-size:12px;">Fără destinatari pentru gustări în această săptămână.</span>
                @endforelse
            </section>
        @endif
    </div>

    @push('styles')
        <style>
            @media (max-width: 640px) {
                .oms-thank-you textarea { min-height: 220px; }
            }
        </style>
    @endpush
</x-filament-panels::page>
