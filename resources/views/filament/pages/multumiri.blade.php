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
                    <strong>{{ count($this->snackRecipients) }}</strong> congregați pentru gustări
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
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;">
                    Numele tău
                    <input type="text" wire:model="senderName" maxlength="120" style="border:1px solid #b9c8bf;border-radius:6px;min-height:38px;padding:6px 8px;font-size:13px;">
                </label>
                <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;">
                    Congregația ta
                    <input type="text" wire:model="senderCongregation" maxlength="120" style="border:1px solid #b9c8bf;border-radius:6px;min-height:38px;padding:6px 8px;font-size:13px;">
                </label>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:end;">
                    <button type="button" wire:click="save" style="background:#047857;border:1px solid #047857;border-radius:6px;cursor:pointer;color:#fff;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Salvează mulțumirile</button>
                    <span style="color:#66756e;font-size:12px;">{{ $thankYou ? 'Salvat pentru săptămâna aleasă.' : 'Nu este încă salvat.' }}</span>
                </div>
            </section>

            @foreach ([
                'cooks' => [
                    'title' => 'Mulțumire pentru congregațiile care gătesc',
                    'hint' => 'Congregațiile care gătesc în zilele acestei săptămâni.',
                    'recipients' => $this->cookRecipients,
                    'message' => $cooksMessage,
                    'field' => 'cooksMessage',
                    'generate' => 'generateCooksMessage',
                    'sentAt' => $thankYou?->cooks_sent_at,
                ],
                'snacks' => [
                    'title' => 'Mulțumire pentru congregațiile care aduc gustări',
                    'hint' => 'Congregațiile din grupurile salvate sau contribuitoarele zilelor.',
                    'recipients' => $this->snackRecipients,
                    'message' => $snacksMessage,
                    'field' => 'snacksMessage',
                    'generate' => 'generateSnacksMessage',
                    'sentAt' => $thankYou?->snacks_sent_at,
                ],
            ] as $type => $card)
                <section wire:key="thank-you-{{ $type }}" style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:16px;display:grid;gap:12px;">
                    <header style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;border-bottom:1px solid #eef2f0;padding-bottom:10px;">
                        <div>
                            <h2 style="font-size:15px;font-weight:800;margin:0;">{{ $card['title'] }}</h2>
                            <span style="color:#66756e;font-size:12px;">{{ $card['hint'] }}</span>
                        </div>
                        @if ($card['sentAt'])
                            <span style="background:#d1fae5;border-radius:999px;color:#065f46;font-size:11px;font-weight:700;padding:4px 9px;">Trimis {{ $card['sentAt']->translatedFormat('d.m H:i') }}</span>
                        @else
                            <button type="button" wire:click="markSent('{{ $type }}')" style="background:#fff;border:1px solid #a7f3d0;border-radius:999px;cursor:pointer;color:#065f46;font-size:11px;font-weight:700;min-height:30px;padding:3px 9px;">Marchează trimis</button>
                        @endif
                    </header>

                    <div style="display:grid;gap:6px;">
                        <span style="color:#66756e;font-size:12px;font-weight:700;">Destinatari</span>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            @forelse ($card['recipients'] as $recipient)
                                <span wire:key="thank-you-{{ $type }}-{{ $recipient->id }}" style="background:#f0f7f3;border:1px solid #d3e5da;border-radius:999px;color:#065f46;font-size:12px;font-weight:600;padding:4px 9px;">
                                    {{ $recipient->name }}
                                    @if ($recipient->assistant_phone)
                                        · <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $recipient->assistant_phone) }}?text={{ rawurlencode($card['message']) }}" target="_blank" rel="noopener" style="color:#047857;text-decoration:none;">WhatsApp</a>
                                    @endif
                                </span>
                            @empty
                                <span style="color:#9aa69f;font-size:12px;">Fără destinatari pentru această săptămână.</span>
                            @endforelse
                        </div>
                    </div>

                    <div style="display:grid;gap:6px;">
                        <label style="color:#66756e;font-size:12px;font-weight:700;" for="thank-you-{{ $type }}">Mesaj editabil</label>
                        <textarea id="thank-you-{{ $type }}" wire:model="{{ $card['field'] }}" rows="12" maxlength="12000" style="border:1px solid #b9c8bf;border-radius:6px;font-size:13px;line-height:1.5;padding:10px;resize:vertical;">{{ $card['message'] }}</textarea>
                        @error($card['field']) <span style="color:#b91c1c;font-size:12px;">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <button type="button" wire:click="{{ $card['generate'] }}" style="background:#fff;border:1px solid #a7f3d0;border-radius:6px;cursor:pointer;color:#065f46;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Generează mesajul</button>
                        <button type="button" x-data x-on:click="navigator.clipboard.writeText(@js($card['message'])); $wire.call('notifyMessageCopied')" style="background:#fff;border:1px solid #b9c8bf;border-radius:6px;cursor:pointer;font-size:12px;font-weight:700;min-height:38px;padding:6px 14px;">Copiază mesajul</button>
                        <a href="https://wa.me/?text={{ rawurlencode($card['message']) }}" target="_blank" rel="noopener" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;display:inline-flex;align-items:center;min-height:38px;padding:6px 14px;text-decoration:none;">Trimite pe WhatsApp</a>
                    </div>
                </section>
            @endforeach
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
