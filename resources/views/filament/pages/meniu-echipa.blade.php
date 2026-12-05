<x-filament-panels::page>
    @php
        $statusLabels = ['pending' => 'în așteptare', 'accepted' => 'acceptată', 'rejected' => 'respinsă'];
        $statusColors = ['pending' => '#92400e', 'accepted' => '#047857', 'rejected' => '#9f1239'];
    @endphp

    <div style="display:grid;gap:14px;">
        <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;">
            <label style="display:grid;gap:4px;color:#66756e;font-size:12px;font-weight:700;text-transform:uppercase;max-width:420px;">
                Săptămâna
                <select wire:model.live="weekFilter" style="border:1px solid #b9c8bf;border-radius:6px;min-height:42px;padding:8px 10px;background:#fff;">
                    @foreach ($this->weekOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <p style="color:#66756e;font-size:12px;margin-top:8px;">Poți propune o schimbare la fiecare zi. Sugestia ajunge la administrator, care o acceptă sau o respinge; nu se modifică nimic automat.</p>
        </section>

        @forelse ($this->meals as $meal)
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:8px;">
                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <strong>{{ $meal->meal_date->translatedFormat('l, d.m.Y') }}</strong>
                    <span style="color:#66756e;font-size:13px;">Gătește: {{ $meal->cookingCongregation?->name ?? '—' }}</span>
                </div>

                @if ($meal->is_free_day)
                    <p style="color:#66756e;">Zi liberă, fără masă.</p>
                @else
                    <div style="display:grid;gap:2px;font-size:14px;">
                        <span><strong>Fel principal:</strong> {{ $meal->menu?->name ?? '—' }}</span>
                        <span><strong>Ciorbă:</strong> {{ $meal->soupMenu?->name ?? '—' }}</span>
                        <span><strong>Desert / gustare:</strong> {{ $meal->dessertMenu?->name ?? '—' }}</span>
                    </div>
                @endif

                @foreach ($this->mySuggestions[$meal->id] ?? [] as $suggestion)
                    <div style="border-left:3px solid {{ $statusColors[$suggestion->status] ?? '#66756e' }};background:#f8faf9;padding:6px 10px;font-size:13px;">
                        <div>{{ $suggestion->body }}</div>
                        <div style="color:{{ $statusColors[$suggestion->status] ?? '#66756e' }};font-size:12px;">
                            Sugestia ta: {{ $statusLabels[$suggestion->status] ?? $suggestion->status }}
                            @if ($suggestion->resolution_note) · {{ $suggestion->resolution_note }} @endif
                        </div>
                    </div>
                @endforeach

                @if ($suggestingMealId === $meal->id)
                    <div style="display:grid;gap:6px;">
                        <textarea wire:model="suggestionText" rows="3" maxlength="1000" placeholder="Ce ai schimba la această zi și de ce?" style="border:1px solid #b9c8bf;border-radius:6px;padding:8px;"></textarea>
                        @error('suggestionText')
                            <p style="color:#9f1239;font-size:12px;">{{ $message }}</p>
                        @enderror
                        <div style="display:flex;gap:8px;">
                            <button type="button" wire:click="submitSuggestion" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;padding:8px 14px;">Trimite</button>
                            <button type="button" wire:click="cancelSuggestion" style="border:1px solid #b9c8bf;border-radius:6px;font-size:12px;padding:8px 14px;">Anulează</button>
                        </div>
                    </div>
                @else
                    <div>
                        <button type="button" wire:click="startSuggestion({{ $meal->id }})" style="border:1px solid #b9c8bf;border-radius:6px;font-size:12px;font-weight:700;padding:8px 14px;">Sugerează o schimbare</button>
                    </div>
                @endif
            </section>
        @empty
            <div style="background:#fff;border:1px dashed #aebcb5;border-radius:8px;color:#66756e;padding:24px;text-align:center;">Nu există zile în această săptămână.</div>
        @endforelse
    </div>
</x-filament-panels::page>
