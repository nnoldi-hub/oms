<x-filament-panels::page>
    <style>
        .plan8 { --p-line: rgb(148 163 184 / .25); --p-muted: rgb(100 116 139); }
        .plan8-box { background: rgb(100 116 139 / .06); border: 1px solid var(--p-line); border-radius: 14px; padding: 16px 18px; }
        .plan8-head { align-items: center; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; }
        .plan8-nav { display: flex; gap: 8px; }
        .plan8-btn { background: white; border: 1px solid var(--p-line); border-radius: 10px; cursor: pointer; font-size: .8rem; font-weight: 700; min-height: 40px; padding: 0 14px; }
        .plan8-btn[disabled] { cursor: not-allowed; opacity: .4; }
        .plan8-stats { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
        .plan8-stat b { display: block; font-size: 1.5rem; letter-spacing: -.03em; }
        .plan8-stat span { color: var(--p-muted); font-size: .72rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .plan8-bar { background: rgb(100 116 139 / .18); border-radius: 999px; height: 16px; overflow: hidden; }
        .plan8-bar > div { background: rgb(5 150 105); height: 100%; }
        .plan8-timeline { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); }
        .plan8-card { background: white; border: 2px solid var(--p-line); border-radius: 14px; cursor: pointer; display: grid; gap: 4px; padding: 12px; text-align: left; }
        .plan8-card--selected { box-shadow: 0 0 0 3px rgb(5 150 105 / .25); }
        .plan8-card--complete { border-color: rgb(16 185 129); }
        .plan8-card--partial { border-color: rgb(245 158 11); }
        .plan8-card--empty { border-color: rgb(244 63 94); }
        .plan8-card--finished { border-color: rgb(59 130 246); }
        .plan8-card h3 { font-size: .95rem; font-weight: 800; }
        .plan8-small { color: var(--p-muted); font-size: .75rem; }
        .plan8-day { background: white; border: 1px solid var(--p-line); border-radius: 12px; display: grid; gap: 8px; padding: 12px 14px; }
        .plan8-days { display: grid; gap: 10px; }
        .plan8-cells { display: grid; gap: 10px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
        .plan8-label { color: var(--p-muted); font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .plan8-dot { border-radius: 999px; display: inline-block; height: 10px; margin-right: 6px; width: 10px; }
        .plan8-dot--green { background: rgb(16 185 129); } .plan8-dot--yellow { background: rgb(245 158 11); } .plan8-dot--red { background: rgb(244 63 94); }
        .plan8-warn { background: rgb(245 158 11 / .12); border-radius: 8px; color: rgb(146 64 14); font-size: .8rem; padding: 6px 10px; }
        .plan8-select { background: white; border: 1px solid var(--p-line); border-radius: 8px; font-size: .85rem; margin-top: 4px; padding: 6px 8px; width: 100%; }
        .plan8-save { background: rgb(5 150 105); border: 0; border-radius: 10px; color: white; cursor: pointer; font-size: .85rem; font-weight: 700; min-height: 42px; padding: 0 18px; }
        .plan8-lists { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        .plan8-lists ol { margin: 6px 0 0; padding-left: 18px; font-size: .85rem; }
    </style>

    @php
        $summary = $this->summary;
        $statusMeta = [
            'finished' => ['🔵', 'Finalizată', 'finished'],
            'complete' => ['🟢', 'Complet planificată', 'complete'],
            'partial' => ['🟡', 'Parțial planificată', 'partial'],
            'empty' => ['🔴', 'Neplanificată', 'empty'],
        ];
    @endphp

    <div class="plan8" style="display:grid;gap:18px;">
        <section class="plan8-box" style="display:grid;gap:14px;">
            <div class="plan8-head">
                <div>
                    <h2 style="font-size:1.1rem;font-weight:800;">Planificator meniuri</h2>
                    <p class="plan8-small">Vedere pe 8 săptămâni. Deschide o săptămână ca să alegi felurile și observațiile direct aici.</p>
                </div>
                <div class="plan8-nav">
                    <button type="button" class="plan8-btn" wire:click="previousWindow" @disabled(! $this->canGoBack)>◀ 8 săptămâni anterioare</button>
                    <button type="button" class="plan8-btn" wire:click="nextWindow" @disabled(! $this->canGoForward)>8 săptămâni următoare ▶</button>
                </div>
            </div>

            <div class="plan8-stats">
                <div class="plan8-stat"><b>{{ $summary['complete'] }} / {{ $summary['weeks'] }}</b><span>Complet planificate</span></div>
                <div class="plan8-stat"><b>{{ $summary['partial'] }}</b><span>Parțial planificate</span></div>
                <div class="plan8-stat"><b>{{ $summary['empty'] }}</b><span>Neplanificate</span></div>
                <div class="plan8-stat"><b>{{ $summary['percent'] }}%</b><span>Progres general</span></div>
            </div>
            <div class="plan8-bar" role="progressbar" aria-valuenow="{{ $summary['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div style="width:{{ $summary['percent'] }}%;"></div></div>

            <div class="plan8-stats">
                <div class="plan8-stat"><b>{{ $summary['recipes_used'] }}</b><span>Rețete folosite în total</span></div>
                <div class="plan8-stat"><b>{{ $summary['diversity'] === null ? '—' : $summary['diversity'].'/100' }}</b><span>Diversitate generală</span></div>
                <div class="plan8-stat"><b>{{ $summary['weeks_ahead'] }}</b><span>Săptămâni complete în avans</span></div>
                <div class="plan8-stat"><b>{{ $summary['unplanned_days'] }}</b><span>Zile neplanificate</span></div>
            </div>

            <div class="plan8-lists">
                <div>
                    <span class="plan8-label">Cele mai frecvente 5</span>
                    <ol>@forelse ($summary['top_frequent'] as $row)<li>{{ $row['name'] }} · {{ $row['total'] }}×</li>@empty<li>—</li>@endforelse</ol>
                </div>
                <div>
                    <span class="plan8-label">Cele mai rare 5 (dintre cele folosite)</span>
                    <ol>@forelse ($summary['top_rare'] as $row)<li>{{ $row['name'] }} · {{ $row['total'] }}×</li>@empty<li>—</li>@endforelse</ol>
                </div>
            </div>
        </section>

        @if ($this->cards === [])
            <section class="plan8-box"><p class="plan8-small">Nu există săptămâni programate.</p></section>
        @else
            <section class="plan8-timeline">
                @foreach ($this->cards as $card)
                    @php [$icon, $label, $class] = $statusMeta[$card['status']]; @endphp
                    <button type="button" wire:click="toggleWeek({{ $card['id'] }})" wire:key="plan8-card-{{ $card['id'] }}" class="plan8-card plan8-card--{{ $class }} {{ $expandedWeekId === $card['id'] ? 'plan8-card--selected' : '' }}">
                        <h3>S{{ $card['position'] }} · săpt. {{ $card['week_number'] }}</h3>
                        <span class="plan8-small">{{ $card['period'] }}</span>
                        <span style="font-size:.8rem;font-weight:700;">{{ $card['congregation'] }}</span>
                        <span class="plan8-small">{{ $card['planned_days'] }} / {{ $card['working_days'] }} zile complete @if ($card['unplanned_days'] > 0)· {{ $card['unplanned_days'] }} de completat @endif</span>
                        <span style="font-size:.8rem;font-weight:700;">{{ $icon }} {{ $label }} · {{ $card['percent'] }}%</span>
                        @if ($card['warnings'] > 0)<span class="plan8-small" style="color:rgb(146 64 14);">⚠ {{ $card['warnings'] }} repetiții</span>@endif
                    </button>
                @endforeach
            </section>
        @endif

        @if ($this->expandedWeek)
            <section class="plan8-box" style="display:grid;gap:12px;" wire:key="plan8-expanded-{{ $expandedWeekId }}">
                <h3 style="font-size:1rem;font-weight:800;">Săptămâna {{ $this->expandedWeek->week_number }} · {{ $this->expandedWeek->cookingCongregation?->name ?? 'Nealocată' }}</h3>
                <div class="plan8-days">
                    @foreach ($this->expandedDays as $day)
                        <div class="plan8-day" wire:key="plan8-day-{{ $day['id'] }}">
                            <strong>{{ ucfirst($day['date']) }} @if ($day['is_cooked'])<span class="plan8-small">· gătit</span>@endif</strong>
                            @if ($day['is_free_day'])
                                <span class="plan8-small">Zi liberă</span>
                            @else
                                <div class="plan8-cells">
                                    @foreach (['main' => ['Fel principal', 'menu_id'], 'soup' => ['Ciorbă', 'soup_menu_id'], 'dessert' => ['Desert', 'dessert_menu_id']] as $key => [$title, $column])
                                    <div>
                                        <span class="plan8-label">{{ $title }}</span>
                                        @if ($day['editable'])
                                            <select wire:model.live="draft.{{ $day['id'] }}.{{ $column }}" class="plan8-select" aria-label="{{ $title }} · {{ $day['date'] }}">
                                                <option value="">— nealeasă</option>
                                                @foreach ($this->menuCatalog['options'][$key] as $option)
                                                    <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        @if ($day[$key])
                                            @unless ($day['editable'])
                                                <div>{{ $day[$key]['name'] }}</div>
                                            @endunless
                                            <div class="plan8-small">
                                                <span class="plan8-dot plan8-dot--{{ $day[$key]['color'] }}"></span>{{ $day[$key]['label'] }} · scor {{ $day[$key]['score'] }}/100
                                                @if ($day[$key]['future'] > 0)
                                                    · mai apare de {{ $day[$key]['future'] }}× după aceasta
                                                @endif
                                            </div>
                                        @elseif (! $day['editable'])
                                            <div class="plan8-small">{{ ($key === 'soup' && ! $day['needs_soup']) ? '— (fără ciorbă în această zi)' : '— nealeasă' }}</div>
                                        @elseif ($key === 'soup' && ! $day['needs_soup'])
                                            <div class="plan8-small">Ciorba nu mai e cerută aici: săptămâna are deja ciorbele necesare. O poți pune oricând, în orice zi.</div>
                                        @elseif ($key === 'soup')
                                            <div class="plan8-small">Săptămâna mai are nevoie de o ciorbă; o poți pune în această zi sau în oricare alta.</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if ($day['editable'])
                                <label class="plan8-label" style="display:grid;gap:4px;">Observații
                                    <textarea wire:model="draft.{{ $day['id'] }}.notes" rows="2" class="plan8-select" maxlength="2000"></textarea>
                                </label>
                            @elseif (filled($day['notes']))
                                <div class="plan8-small">Observații: {{ $day['notes'] }}</div>
                            @endif
                            @if (! $day['is_free_day'])
                                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                                    @if ($day['verified_at'])
                                        <span class="plan8-small" style="color:rgb(5 150 105);font-weight:700;">✅ Meniu confirmat · {{ $day['verified_at'] }}{{ $day['verified_by'] ? ' · '.$day['verified_by'] : '' }}</span>
                                    @else
                                        <span class="plan8-small">Meniu neconfirmat</span>
                                    @endif
                                    @if ($day['can_verify'])
                                        <button type="button" class="plan8-save" style="min-height:34px;padding:0 12px;{{ $day['verified_at'] ? 'background:#6b7280;' : '' }}" wire:click="toggleVerified({{ $day['id'] }})" wire:loading.attr="disabled" wire:target="toggleVerified({{ $day['id'] }})">{{ $day['verified_at'] ? 'Anulează confirmarea' : 'Confirmă meniul' }}</button>
                                    @endif
                                </div>
                            @endif
                                @foreach ($day['warnings'] as $warning)<div class="plan8-warn">⚠ {{ $warning }}</div>@endforeach
                            @endif
                        </div>
                    @endforeach
                </div>
                @if (collect($this->expandedDays)->contains('editable', true))
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <button type="button" class="plan8-save" wire:click="saveWeek" wire:loading.attr="disabled" wire:target="saveWeek">Salvează săptămâna</button>
                        <span class="plan8-small" wire:loading wire:target="saveWeek">Se salvează…</span>
                        <span class="plan8-small">Se salvează doar zilele modificate. Zilele gătite sau libere nu se pot edita aici.</span>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-filament-panels::page>
