@php
    $week = $report['week'];
    $summary = $report['summary'];
    $exec = $report['executive'] ?? [];
    $kpis = $exec['kpis'] ?? [];
    $chart = $exec['chart'] ?? ['points' => [], 'average' => null, 'max' => 1];
    $comparison = $exec['comparison'] ?? [];
    $savings = $exec['savings'] ?? [];
    $projections = $exec['projections'] ?? [];
    $insights = $exec['insights'] ?? [];
    $recommendations = $exec['recommendations'] ?? [];
    $money = fn ($value) => number_format((float) $value, 2, ',', '.');
    $ron = fn ($value) => $value === null ? '—' : $money($value).' RON';
    $ronPortion = fn ($value) => $value === null ? '—' : $money($value).' RON/porție';
    $toneStyles = [
        'good' => ['border' => '#198754', 'bg' => '#f3fbf7', 'badge' => 'success', 'text' => '#146c43'],
        'warn' => ['border' => '#f0ad4e', 'bg' => '#fffaf1', 'badge' => 'warning', 'text' => '#997404'],
        'bad' => ['border' => '#dc3545', 'bg' => '#fff6f6', 'badge' => 'danger', 'text' => '#b02a37'],
        'neutral' => ['border' => '#d9dee3', 'bg' => '#fbfcfd', 'badge' => 'secondary', 'text' => '#495057'],
    ];
    $maxChart = max(1, (float) ($chart['max'] ?? 1));
    $avgLine = $chart['average'] ?? null;
    $avgBottom = $avgLine !== null ? min(100, (($avgLine / $maxChart) * 100)) : null;
    $deficitOrSurplus = $projections['deficit_or_surplus'] ?? null;
    $progress = (float) ($projections['progress_percent'] ?? 0);
    $funding = (float) ($projections['funding_percent'] ?? 0);
@endphp

<div class="oms-exec">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* Fallback minimal (cazuri PDF/print sau când Bootstrap nu e încărcat) */
        .oms-exec .row{display:flex;flex-wrap:wrap;margin:-0.5rem;}
        .oms-exec .row > [class*='col-']{padding:0.5rem;box-sizing:border-box;width:100%;}
        .oms-exec .col-12{width:100%;}
        @media(min-width:768px){.oms-exec .col-md-6{width:50%;}}
        @media(min-width:1200px){.oms-exec .col-xl-4{width:33.3333%;}.oms-exec .col-xl-5{width:41.6667%;}.oms-exec .col-xl-7{width:58.3333%;}.oms-exec .col-xl-12{width:100%;}}
        .oms-exec .d-flex{display:flex;}.oms-exec .flex-wrap{flex-wrap:wrap;}.oms-exec .justify-content-between{justify-content:space-between;}.oms-exec .align-items-start{align-items:flex-start;}.oms-exec .gap-2{gap:.5rem;}.oms-exec .gap-3{gap:1rem;}
        .oms-exec .mb-1{margin-bottom:.25rem;}.oms-exec .mb-2{margin-bottom:.5rem;}.oms-exec .mb-3{margin-bottom:1rem;}.oms-exec .mb-4{margin-bottom:1.5rem;}.oms-exec .mt-2{margin-top:.5rem;}.oms-exec .mt-3{margin-top:1rem;}.oms-exec .mt-4{margin-top:1.5rem;}.oms-exec .ms-2{margin-left:.5rem;}.oms-exec .ms-3{margin-left:1rem;}.oms-exec .mx-2{margin-left:.5rem;margin-right:.5rem;}
        .oms-exec .text-end{text-align:right;}.oms-exec .text-muted,.oms-exec .mini-muted{color:#6b7280;}
        .oms-exec .badge{display:inline-block;padding:.35em .65em;border-radius:.375rem;font-size:.75em;}
        .oms-exec .text-bg-light{background:#f8f9fa;color:#212529;}.oms-exec .text-bg-success{background:#198754;color:#fff;}.oms-exec .text-bg-warning{background:#ffc107;color:#212529;}.oms-exec .text-bg-danger{background:#dc3545;color:#fff;}.oms-exec .text-bg-secondary{background:#6c757d;color:#fff;}
        .oms-exec .border{border:1px solid #dee2e6;}
        .oms-exec .progress{display:flex;overflow:hidden;}
        .oms-exec .progress-bar{display:flex;flex-direction:column;justify-content:center;}
        .oms-exec .bg-primary{background:#0d6efd;}.oms-exec .bg-success{background:#198754;}.oms-exec .bg-warning{background:#ffc107;}.oms-exec .bg-danger{background:#dc3545;}

        .oms-exec { font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; }
        .oms-exec .exec-shell { background: #f6f8fb; border: 1px solid #e7ebf0; border-radius: 18px; padding: 24px; }
        .oms-exec .exec-title { font-size: 28px; font-weight: 700; margin: 0; color: #172033; }
        .oms-exec .exec-sub { color: #6b7280; margin-top: 4px; font-size: 14px; }
        .oms-exec .exec-card { background: #fff; border: 1px solid #e8ecf2; border-radius: 16px; box-shadow: 0 1px 2px rgba(16,24,40,.04); height: 100%; }
        .oms-exec .exec-card .card-body { padding: 20px; }
        .oms-exec .kpi-label { font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #6b7280; margin-bottom: 10px; }
        .oms-exec .kpi-value { font-size: 30px; font-weight: 700; line-height: 1.1; color: #111827; }
        .oms-exec .kpi-note { margin-top: 10px; font-size: 12px; color: #6b7280; }
        .oms-exec .kpi-icon { width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; }
        .oms-exec .section-title { font-size: 16px; font-weight: 700; color: #172033; margin: 0; }
        .oms-exec .section-sub { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .oms-exec .chart-wrap { position: relative; height: 280px; padding: 10px 10px 0 10px; border-bottom: 1px solid #e9ecef; margin-top: 10px; }
        .oms-exec .chart-cols { display: flex; align-items: flex-end; gap: 18px; height: 100%; position: relative; z-index: 2; }
        .oms-exec .chart-col { flex: 1; min-width: 0; text-align: center; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; }
        .oms-exec .chart-bar { width: 100%; max-width: 72px; margin: 0 auto; border-radius: 10px 10px 4px 4px; min-height: 4px; position: relative; }
        .oms-exec .chart-bar.is-over { background: linear-gradient(180deg, #f59f85 0%, #dc3545 100%); }
        .oms-exec .chart-bar.is-ok { background: linear-gradient(180deg, #7dd3a8 0%, #198754 100%); }
        .oms-exec .chart-bar.is-empty { background: #e9ecef; }
        .oms-exec .chart-value { font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 8px; min-height: 18px; }
        .oms-exec .chart-label { font-size: 13px; color: #4b5563; margin-top: 10px; font-weight: 500; }
        .oms-exec .chart-avg { position: absolute; left: 0; right: 0; border-top: 2px dashed #f59e0b; z-index: 3; }
        .oms-exec .chart-avg span { position: absolute; right: 0; top: -22px; background: #fff8e6; color: #9a6700; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; border: 1px solid #ffe69c; }
        .oms-exec .legend-dot { width: 10px; height: 10px; border-radius: 999px; display: inline-block; margin-right: 6px; vertical-align: middle; }
        .oms-exec .compare-box { border: 1px solid #e9ecef; border-radius: 14px; padding: 18px; background: #fcfcfd; height: 100%; }
        .oms-exec .compare-name { font-size: 14px; font-weight: 700; color: #374151; margin-bottom: 14px; }
        .oms-exec .metric { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px dashed #edf0f3; font-size: 14px; }
        .oms-exec .metric:last-child { border-bottom: 0; }
        .oms-exec .metric .k { color: #6b7280; }
        .oms-exec .metric .v { font-weight: 600; color: #111827; text-align: right; }
        .oms-exec .saving-box { background: linear-gradient(135deg, #f2fbf6 0%, #ffffff 100%); border: 1px solid #cfead9; border-radius: 14px; padding: 18px; }
        .oms-exec .insight { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #eef1f4; align-items: flex-start; }
        .oms-exec .insight:last-child { border-bottom: 0; padding-bottom: 0; }
        .oms-exec .insight:first-of-type { padding-top: 0; }
        .oms-exec .insight-icon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; flex: 0 0 28px; }
        .oms-exec .insight.good .insight-icon { background: #eaf7f0; }
        .oms-exec .insight.warn .insight-icon { background: #fff7e6; }
        .oms-exec .insight.bad .insight-icon { background: #fdebec; }
        .oms-exec .insight p { margin: 0; font-size: 14px; line-height: 1.55; color: #374151; }
        .oms-exec .proj-stat { padding: 14px 0; border-bottom: 1px solid #eef1f4; }
        .oms-exec .proj-stat:last-child { border-bottom: 0; }
        .oms-exec .proj-label { font-size: 13px; color: #6b7280; margin-bottom: 4px; }
        .oms-exec .proj-value { font-size: 24px; font-weight: 700; color: #111827; }
        .oms-exec .progress { height: 12px; border-radius: 999px; background: #edf1f5; }
        .oms-exec .progress-bar { border-radius: 999px; }
        .oms-exec .rec-list { margin: 0; padding-left: 18px; }
        .oms-exec .rec-list li { margin-bottom: 10px; color: #374151; line-height: 1.55; font-size: 14px; }
        .oms-exec .rec-list li:last-child { margin-bottom: 0; }
        .oms-exec .mini-muted { font-size: 12px; color: #6b7280; }
        @media print {
            .oms-exec .exec-shell { background: #fff; padding: 0; border: 0; }
            .oms-exec .exec-card { box-shadow: none; break-inside: avoid; }
            .oms-exec .row > [class*="col-"] { break-inside: avoid; }
        }
    </style>

    <div class="exec-shell">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <p class="text-uppercase fw-semibold mb-2" style="font-size:12px; letter-spacing:.08em; color:#6b7280;">Raport executiv</p>
                <h1 class="exec-title">Analiza săptămânii</h1>
                <div class="exec-sub">
                    Săptămâna {{ $week->label ?: $week->week_number }} ({{ $week->date_range }})
                    <span class="mx-2">•</span>
                    Generat din date reale (costuri reale, porții servite, fond).
                </div>
            </div>
            <div class="text-end">
                <span class="badge text-bg-light border" style="font-size:12px; padding:8px 12px; color:#475467;">
                    {{ $summary['priced_days'] ?? 0 }} / {{ $summary['days'] ?? 0 }} zile cu cost real
                </span>
            </div>
        </div>

        {{-- 1. KPI CARDS --}}
        <div class="row g-3 mb-4">
            @foreach($kpis as $kpi)
                @php
                    $tone = $toneStyles[$kpi['tone'] ?? 'neutral'] ?? $toneStyles['neutral'];
                    $val = $kpi['value'] ?? null;
                    $display = '—';
                    if ($val !== null) {
                        $display = match ($kpi['format'] ?? 'ron') {
                            'ron' => $money((float) $val).' RON',
                            'ron_portion' => $money((float) $val).' RON',
                            'int' => number_format((int) $val, 0, ',', '.'),
                            default => (string) $val,
                        };
                    }
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="exec-card" style="border-top: 4px solid {{ $tone['border'] }}; background: {{ $tone['bg'] }};">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="kpi-label">{{ $kpi['label'] }}</div>
                                    <div class="kpi-value">{{ $display }}</div>
                                </div>
                                <div class="kpi-icon" style="background:#fff; border:1px solid #edf0f3; color:{{ $tone['text'] }};">
                                    <i class="bi {{ $kpi['icon'] ?? 'bi-info-circle' }}"></i>
                                </div>
                            </div>
                            <div class="kpi-note">
                                <span class="badge text-bg-{{ $tone['badge'] }}" style="font-weight:600;">{{ ($kpi['tone'] ?? 'neutral') === 'good' ? 'bun' : (($kpi['tone'] ?? 'neutral') === 'warn' ? 'atenție' : (($kpi['tone'] ?? 'neutral') === 'bad' ? 'acțiune' : 'info')) }}</span>
                                <span class="ms-2">{{ $kpi['note'] ?? '' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-4">
            {{-- 2. GRAFIC COST / PORȚIE --}}
            <div class="col-12 col-xl-7">
                <div class="exec-card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <h2 class="section-title">Cost / porție pe zile</h2>
                                <div class="section-sub">Doar zilele cu cost real. Linia punctată arată media săptămânii.</div>
                            </div>
                            <div class="mini-muted">
                                <span class="legend-dot" style="background:#198754;"></span>în parametri
                                <span class="ms-3"><span class="legend-dot" style="background:#dc3545;"></span>peste medie (+15%)</span>
                            </div>
                        </div>

                        <div class="chart-wrap">
                            @if($avgBottom !== null)
                                <div class="chart-avg" style="bottom: {{ $avgBottom }}%;">
                                    <span>Media: {{ $money((float) $avgLine) }} RON</span>
                                </div>
                            @endif
                            <div class="chart-cols">
                                @foreach(($chart['points'] ?? []) as $point)
                                    @php
                                        $v = $point['value'];
                                        $h = $v !== null ? max(4, ($v / $maxChart) * 100) : 4;
                                        $barClass = $v === null ? 'is-empty' : (!empty($point['over_average']) ? 'is-over' : 'is-ok');
                                    @endphp
                                    <div class="chart-col">
                                        <div class="chart-value">{{ $v !== null ? $money((float) $v) : '—' }}</div>
                                        <div class="chart-bar {{ $barClass }}" style="height: {{ $h }}%;" title="{{ $point['full_label'] ?? $point['label'] }}"></div>
                                        <div class="chart-label">{{ $point['label'] }}</div>
                                        <div class="mini-muted" style="margin-top:2px;">{{ $point['type'] ?? '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @if(empty($chart['points']))
                            <div class="text-muted mt-3">Nu există zile în săptămâna selectată.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 3. GĂTIT vs CATERING --}}
            <div class="col-12 col-xl-5">
                <div class="exec-card">
                    <div class="card-body">
                        <h2 class="section-title">Gătit vs. catering</h2>
                        <div class="section-sub mb-3">Comparație pe baza zilelor cu cost real introdus.</div>

                        <div class="row g-3">
                            @php
                                $gatit = $comparison['gatit'] ?? [];
                                $cat = $comparison['catering'] ?? [];
                            @endphp
                            <div class="col-12 col-md-6 col-xl-12">
                                <div class="compare-box">
                                    <div class="compare-name"><span class="legend-dot" style="background:#198754;"></span>Gătit intern</div>
                                    <div class="metric"><span class="k">Zile</span><span class="v">{{ (int) ($gatit['days'] ?? 0) }}</span></div>
                                    <div class="metric"><span class="k">Porții (zile cu cost real)</span><span class="v">{{ number_format((int) ($gatit['portions'] ?? 0), 0, ',', '.') }}</span></div>
                                    <div class="metric"><span class="k">Cost mediu / porție</span><span class="v">{{ $ronPortion($gatit['cost_per_portion'] ?? null) }}</span></div>
                                    <div class="metric"><span class="k">Cost real total</span><span class="v">{{ $ron($gatit['cost'] ?? 0) }}</span></div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-xl-12">
                                <div class="compare-box">
                                    <div class="compare-name"><span class="legend-dot" style="background:#0d6efd;"></span>Catering</div>
                                    <div class="metric"><span class="k">Zile</span><span class="v">{{ (int) ($cat['days'] ?? 0) }}</span></div>
                                    <div class="metric"><span class="k">Porții (zile cu cost real)</span><span class="v">{{ number_format((int) ($cat['portions'] ?? 0), 0, ',', '.') }}</span></div>
                                    <div class="metric"><span class="k">Cost mediu / porție</span><span class="v">{{ $ronPortion($cat['cost_per_portion'] ?? null) }}</span></div>
                                    <div class="metric"><span class="k">Cost real total</span><span class="v">{{ $ron($cat['cost'] ?? 0) }}</span></div>
                                </div>
                            </div>
                        </div>

                        <div class="saving-box mt-3">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="kpi-label mb-1" style="margin-bottom:4px;">Economisit prin gătit</div>
                                    <div style="font-size:28px; font-weight:700; color:{{ (($savings['amount'] ?? null) !== null && (float)$savings['amount'] < 0) ? '#b02a37' : '#146c43' }};">
                                        {{ ($savings['amount'] ?? null) === null ? '—' : $money((float)$savings['amount']).' RON' }}
                                    </div>
                                </div>
                                <div class="kpi-icon" style="background:#fff; border:1px solid #d9efe1; color:#198754;"><i class="bi bi-piggy-bank"></i></div>
                            </div>
                            <div class="mini-muted mt-2">
                                Formula: (porții gătite × cost mediu catering) − cost real gătit.
                                @if(($savings['basis'] ?? '') === 'medie_proiect')
                                    <br>Notă: nu există cost mediu catering; calculul folosește media proiectului.
                                @elseif(($savings['amount'] ?? null) === null)
                                    <br>Notă: sunt necesare date de catering cu cost real pentru calcul.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            {{-- 4. ANALIZĂ AUTOMATĂ --}}
            <div class="col-12 col-xl-7">
                <div class="exec-card">
                    <div class="card-body">
                        <h2 class="section-title">Analiză automată</h2>
                        <div class="section-sub mb-3">Concluzii generate din datele reale ale săptămânii și ale proiectului.</div>

                        @forelse($insights as $insight)
                            <div class="insight {{ $insight['type'] ?? 'warn' }}">
                                <div class="insight-icon">{{ $insight['icon'] ?? '•' }}</div>
                                <p>{{ $insight['text'] ?? '' }}</p>
                            </div>
                        @empty
                            <div class="text-muted">Nu sunt suficiente date pentru concluzii automate.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- 5. PROIECȚIE FINALĂ --}}
            <div class="col-12 col-xl-5">
                <div class="exec-card">
                    <div class="card-body">
                        <h2 class="section-title">Proiecție finală</h2>
                        <div class="section-sub mb-3">Estimare pe baza costului real/zi din proiect ({{ (int) ($projections['priced_days'] ?? 0) }} zile cu cost real).</div>

                        <div class="proj-stat">
                            <div class="proj-label">Cost actual (real, cumulat)</div>
                            <div class="proj-value">{{ $ron($projections['actual_cost'] ?? 0) }}</div>
                        </div>
                        <div class="proj-stat">
                            <div class="proj-label">Cost estimat final (proiecție {{ (int) ($projections['project_days'] ?? 80) }} zile)</div>
                            <div class="proj-value">{{ $ron($projections['projected_cost'] ?? null) }}</div>
                        </div>
                        <div class="proj-stat">
                            <div class="proj-label">Fond disponibil (încasări − cheltuieli)</div>
                            <div class="proj-value">{{ $ron($projections['available_fund'] ?? 0) }}</div>
                            <div class="mini-muted">Încasări: {{ $ron($projections['fund_income'] ?? 0) }} · Cheltuieli: {{ $ron($projections['fund_expense'] ?? 0) }}</div>
                        </div>
                        <div class="proj-stat">
                            <div class="proj-label">Deficit / Excedent estimat</div>
                            @php
                                $ds = $deficitOrSurplus;
                                $dsColor = $ds === null ? '#6b7280' : ($ds >= 0 ? '#146c43' : '#b02a37');
                                $dsLabel = $ds === null ? '—' : (($ds >= 0 ? 'Excedent ' : 'Deficit ').$money(abs((float) $ds)).' RON');
                            @endphp
                            <div class="proj-value" style="color: {{ $dsColor }};">{{ $dsLabel }}</div>
                            <div class="mini-muted">Calcul: fond disponibil − cost rămas până la finalul proiecției.</div>
                        </div>

                        <div class="mt-3">
                            <div class="d-flex justify-content-between mini-muted mb-1">
                                <span>Progres cost proiect</span>
                                <span>{{ $money($progress) }}%</span>
                            </div>
                            <div class="progress mb-3" role="progressbar" aria-label="Progres cost" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-primary" style="width: {{ min(100, max(0, $progress)) }}%"></div>
                            </div>

                            <div class="d-flex justify-content-between mini-muted mb-1">
                                <span>Acoperire fond față de proiecție</span>
                                <span>{{ $money($funding) }}%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Acoperire fond" aria-valuenow="{{ $funding }}" aria-valuemin="0" aria-valuemax="100">
                                @php $fundBar = $funding >= 100 ? 'bg-success' : ($funding >= 75 ? 'bg-warning' : 'bg-danger'); @endphp
                                <div class="progress-bar {{ $fundBar }}" style="width: {{ min(100, max(0, $funding)) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. RECOMANDĂRI --}}
        <div class="row g-3">
            <div class="col-12">
                <div class="exec-card">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h2 class="section-title">Recomandări</h2>
                                <div class="section-sub">Acțiuni concrete, prioritizate pentru decizie rapidă (maxim 5).</div>
                            </div>
                            <div class="kpi-icon" style="background:#f4f8ff; border:1px solid #e6eefc; color:#0d6efd;"><i class="bi bi-lightbulb"></i></div>
                        </div>
                        <ul class="rec-list">
                            @forelse($recommendations as $rec)
                                <li>{{ $rec }}</li>
                            @empty
                                <li>Nu există recomandări suplimentare.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="mini-muted mt-4">
            Notă: cifrele se bazează pe zilele ne-excluse. Cost/porție și comparațiile folosesc doar zilele cu cost real introdus. Proiecția folosește media zilelor cu cost real din tot proiectul.
        </div>
    </div>
</div>
