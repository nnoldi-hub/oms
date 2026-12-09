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

        @if ($this->recentMeals->isNotEmpty() || $this->upcomingMeals->isNotEmpty())
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:10px;">
                @if ($this->recentMeals->isNotEmpty())
                    <details open>
                        <summary style="cursor:pointer;font-weight:700;font-size:14px;">Ce s-a gătit înainte de această săptămână</summary>
                        <div style="display:grid;gap:4px;font-size:13px;margin-top:8px;">
                            @foreach ($this->recentMeals as $recent)
                                <div>
                                    <strong>{{ $recent->meal_date->translatedFormat('D d.m') }}</strong>
                                    · {{ ($recent->is_cooked && $recent->actualMenu) ? $recent->actualMenu->name : ($recent->menu?->name ?? '—') }}
                                    @if ($recent->soupMenu) · ciorbă: {{ $recent->soupMenu->name }} @endif
                                    @if ($recent->is_cooked) <span style="color:#047857;">✓ gătit</span> @endif
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
                @if ($this->upcomingMeals->isNotEmpty())
                    <details open>
                        <summary style="cursor:pointer;font-weight:700;font-size:14px;">Ce urmează după această săptămână</summary>
                        <div style="display:grid;gap:4px;font-size:13px;margin-top:8px;">
                            @foreach ($this->upcomingMeals as $upcoming)
                                <div>
                                    <strong>{{ $upcoming->meal_date->translatedFormat('D d.m') }}</strong>
                                    · {{ $upcoming->menu?->name ?? 'încă nealeasă' }}
                                    @if ($upcoming->soupMenu) · ciorbă: {{ $upcoming->soupMenu->name }} @endif
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            </section>
        @endif

        @forelse ($this->meals as $meal)
            <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:grid;gap:8px;">
                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <strong>{{ $meal->meal_date->translatedFormat('l, d.m.Y') }}
                        @if ($meal->is_free_day)
                        @elseif ($meal->is_cooked)
                            <span style="background:#d1fae5;border-radius:99px;color:#047857;font-size:11px;margin-left:6px;padding:2px 8px;">✓ Gătit</span>
                        @elseif ($meal->meal_date->isToday())
                            <span style="background:#fef3c7;border-radius:99px;color:#92400e;font-size:11px;margin-left:6px;padding:2px 8px;">Azi</span>
                        @elseif ($meal->meal_date->isPast())
                            <span style="background:#e5e7eb;border-radius:99px;color:#374151;font-size:11px;margin-left:6px;padding:2px 8px;">Trecut</span>
                        @else
                            <span style="background:#dbeafe;border-radius:99px;color:#1e40af;font-size:11px;margin-left:6px;padding:2px 8px;">Urmează</span>
                        @endif
                    </strong>
                    <span style="color:#66756e;font-size:13px;">Gătește: {{ $meal->cookingCongregation?->name ?? '—' }}</span>
                </div>

                @if ($meal->is_free_day)
                    <p style="color:#66756e;">Zi liberă, fără masă.</p>
                @else
                    @php
                        $shownMain = ($meal->is_cooked && $meal->actualMenu) ? $meal->actualMenu : $meal->menu;
                        $dishes = [
                            ['Fel principal', $shownMain?->name, $this->dishInfo($shownMain?->id, $meal)],
                            ['Ciorbă', $meal->soupMenu?->name, $this->dishInfo($meal->soup_menu_id, $meal)],
                            ['Desert / gustare', $meal->dessertMenu?->name, $this->dishInfo($meal->dessert_menu_id, $meal)],
                        ];
                        $dotColors = ['green' => '#10b981', 'yellow' => '#f59e0b', 'red' => '#ef4444'];
                    @endphp
                    <div style="display:grid;gap:6px;font-size:14px;">
                        @foreach ($dishes as [$dishLabel, $dishName, $info])
                            <div>
                                <span><strong>{{ $dishLabel }}:</strong> {{ $dishName ?? '—' }}</span>
                                @if ($info)
                                    <div style="color:#66756e;font-size:12px;">
                                        <span style="background:{{ $dotColors[$info['color']] ?? '#9ca3af' }};border-radius:99px;display:inline-block;height:8px;width:8px;"></span>
                                        {{ $info['label'] }}@if ($info['last']) ({{ $info['last'] }})@endif
                                        @if ($info['next']) · mai apare pe {{ $info['next'] }} @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                        @if ($meal->is_cooked && $meal->actualMenu && $meal->menu && $meal->actualMenu->id !== $meal->menu->id)
                            <div style="color:#92400e;font-size:12px;">Planificat inițial: {{ $meal->menu->name }}</div>
                        @endif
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
