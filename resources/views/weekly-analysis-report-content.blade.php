@php
    $report = $report ?? [];
    $week = $report['week'] ?? null;
    $summary = $report['summary'] ?? [];
    $types = $report['types'] ?? ['groups' => []];
    $groups = $types['groups'] ?? [];
    $money = static fn (?float $value): string => number_format((float) $value, 2, '.', ' ');
    $percent = static fn (?float $value): string => number_format((float) $value, 2, '.', ' ').'%';
@endphp

<div class="oms-analysis">
    <header class="oms-analysis__header">
        <div>
            <h1>Analiza săptămânii</h1>
            @if ($week)
                <p>Săptămâna {{ $week->week_number }} · {{ $week->periodLabel() }}</p>
            @else
                <p>Nu este selectată nicio săptămână.</p>
            @endif
        </div>
        <span class="oms-analysis__meta">Generat la {{ now()->translatedFormat('d.m.Y H:i') }}</span>
    </header>

    @if (($summary['missing_real_cost_days'] ?? 0) > 0)
        <div class="oms-analysis__alert" role="alert">
            <strong>{{ $summary['missing_real_cost_days'] }} zile fara cost real</strong>
            <span>Zilele marcate „necompletat” sunt excluse din abateri și din costul total real.</span>
        </div>
    @endif

    <section class="oms-analysis__section">
        <h2>Sumar</h2>
        <div class="oms-analysis__cards">
            <div class="oms-analysis__card"><span>Zile gătite</span><strong>{{ $summary['cooked_days'] ?? 0 }}</strong></div>
            <div class="oms-analysis__card"><span>Zile catering</span><strong>{{ $summary['catering_days'] ?? 0 }}</strong></div>
            <div class="oms-analysis__card">
                <span>Porții totale</span>
                <strong>{{ $summary['total_portions'] ?? 0 }}</strong>
                @if (($summary['estimated_portions'] ?? 0) > 0)
                    <small>{{ $summary['estimated_portions'] }} din estimări</small>
                @endif
            </div>
            <div class="oms-analysis__card"><span>Cost total real</span><strong>{{ $money($summary['total_real_cost'] ?? 0) }} RON</strong></div>
            <div class="oms-analysis__card">
                <span>Cost mediu / porție</span>
                <strong>{{ ($summary['cost_per_portion'] ?? null) === null ? '—' : $money($summary['cost_per_portion']).' RON' }}</strong>
            </div>
        </div>
    </section>

    <section class="oms-analysis__section">
        <h2>Gătit vs catering</h2>
        <table class="oms-analysis__table">
            <thead>
                <tr><th>Tip</th><th>Zile</th><th>Cost total real</th><th>Porții cu cost real</th><th>Cost / porție</th><th>Fără cost real</th></tr>
            </thead>
            <tbody>
                @foreach (['gatit' => 'Gătit', 'catering' => 'Catering'] as $key => $label)
                    @php
                        $group = $groups[$key] ?? [];
                    @endphp
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $group['days'] ?? 0 }}</td>
                        <td>{{ $money($group['cost'] ?? 0) }} RON</td>
                        <td>{{ $group['portions'] ?? 0 }}</td>
                        <td>{{ ($group['cost_per_portion'] ?? null) === null ? '—' : $money($group['cost_per_portion']).' RON' }}</td>
                        <td>{{ $group['missing_real_cost_days'] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>
            Diferență cost / porție (catering − gătit):
            <strong>{{ ($types['cost_per_portion_difference'] ?? null) === null ? '—' : $money($types['cost_per_portion_difference']).' RON' }}</strong><br>
            Economie teoretică dacă zilele de catering aveau costul mediu al zilelor gătite:
            <strong>{{ ($types['theoretical_saving'] ?? null) === null ? '—' : $money($types['theoretical_saving']).' RON' }}</strong>
        </p>
    </section>

    <section class="oms-analysis__section">
        <h2>Estimat vs real pe zi</h2>
        <p>Prag de evidențiere: {{ $percent($report['threshold'] ?? 15) }}.</p>
        <table class="oms-analysis__table">
            <thead>
                <tr><th>Ziua</th><th>Tip</th><th>Porții</th><th>Estimat</th><th>Real</th><th>Abatere RON</th><th>Abatere %</th><th>Observații</th></tr>
            </thead>
            <tbody>
                @forelse ($report['days'] ?? [] as $day)
                    <tr @class(['oms-analysis__over' => $day['exceeds_threshold']])>
                        <td>{{ $day['label'] }}</td>
                        <td>{{ $day['type_label'] }}</td>
                        <td>{{ $day['portions'] }} <small>({{ $day['portions_source'] }})</small></td>
                        <td>{{ $money($day['estimated_cost']) }} RON @if ($day['estimated_is_partial'])*@endif</td>
                        <td>{{ $day['has_real_cost'] ? $money($day['real_cost']).' RON' : 'necompletat' }}</td>
                        <td>{{ $day['has_real_cost'] && $day['deviation_ron'] !== null ? $money($day['deviation_ron']).' RON' : '—' }}</td>
                        <td>{{ $day['has_real_cost'] && $day['deviation_percent'] !== null ? $percent($day['deviation_percent']) : '—' }}</td>
                        <td>
                            @if (! $day['has_real_cost'])
                                exclus din abateri
                            @elseif ($day['estimated_is_partial'])
                                estimat incomplet
                            @elseif ($day['exceeds_threshold'])
                                peste prag
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Nu există zile incluse în raport.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="oms-analysis__note">* cost estimat parțial, cu prețuri incomplete.</p>
    </section>

    <section class="oms-analysis__section">
        <h2>Contribuții</h2>
        <table class="oms-analysis__table">
            <tbody>
                <tr><th>Cheltuit din fond (cost real)</th><td>{{ $money($report['donations']['fund_spent'] ?? 0) }} RON</td></tr>
                <tr><th>Donații în bani primite</th><td>{{ $money($report['donations']['money'] ?? 0) }} RON</td></tr>
                <tr><th>Donații în natură (valoare RON)</th><td>{{ $money($report['donations']['in_kind'] ?? 0) }} RON</td></tr>
                <tr><th>Costul gătitului fără donațiile în natură</th><td>{{ $money($report['donations']['cooked_cost_without_in_kind'] ?? 0) }} RON</td></tr>
                <tr><th>Costul gătitului cu donațiile în natură</th><td>{{ $money($report['donations']['cooked_cost_with_in_kind'] ?? 0) }} RON</td></tr>
            </tbody>
        </table>
        <p class="oms-analysis__note">Donațiile sunt prezentate separat de costul plătit din fond. Nu apar nume de donatori.</p>
    </section>

    <section class="oms-analysis__section">
        <h2>Roluri neacoperite</h2>
        <p>Zile cu roluri neacoperite: <strong>{{ count($report['uncoveredRoles'] ?? []) }}</strong></p>
        @if (($report['uncoveredRoles'] ?? []) !== [])
            <ul>
                @foreach ($report['uncoveredRoles'] as $item)
                    <li>{{ $item['label'] }}: {{ implode(', ', $item['roles']) }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="oms-analysis__section">
        <h2>Cumulat de la începutul proiectului</h2>
        <table class="oms-analysis__table">
            <tbody>
                <tr><th>Zile cu cost real</th><td>{{ $report['cumulative']['priced_days'] ?? 0 }} din {{ $report['cumulative']['days'] ?? 0 }}</td></tr>
                <tr><th>Cost total real</th><td>{{ $money($report['cumulative']['total_cost'] ?? 0) }} RON</td></tr>
                <tr><th>Porții (zile cu cost real)</th><td>{{ $report['cumulative']['total_portions'] ?? 0 }}</td></tr>
                <tr><th>Cost / porție</th><td>{{ ($report['cumulative']['cost_per_portion'] ?? null) === null ? '—' : $money($report['cumulative']['cost_per_portion']).' RON' }}</td></tr>
                <tr><th>Proiecție 80 zile (estimare)</th><td>{{ ($report['cumulative']['projected_cost'] ?? null) === null ? '—' : $money($report['cumulative']['projected_cost']).' RON' }} · {{ $report['cumulative']['projected_portions'] ?? 0 }} porții</td></tr>
            </tbody>
        </table>
    </section>

    @php
        $insights = $report['insights'] ?? null;
        $suppliers = $report['catering_suppliers'] ?? [];
    @endphp
    @if (count($suppliers) > 0)
        <section class="oms-analysis__section">
            <h2>Catering pe furnizor</h2>
            <table class="oms-analysis__table">
                <thead><tr><th>Furnizor</th><th>Zile</th><th>Porții</th><th>Cost real</th><th>Cost / porție</th></tr></thead>
                <tbody>
                    @foreach ($suppliers as $row)
                        <tr>
                            <td>{{ $row['supplier'] ?? 'necompletat' }}</td>
                            <td>{{ $row['days'] }}</td>
                            <td>{{ $row['portions'] }}</td>
                            <td>{{ $money($row['cost']) }} RON</td>
                            <td>{{ $row['cost_per_portion'] === null ? '—' : $money($row['cost_per_portion']).' RON' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
    @if ($insights !== null)
        <section class="oms-analysis__section">
            <h2>Concluzii și ce putem îmbunătăți</h2>
            @if (! empty($insights['done']))
                <h3 class="oms-analysis__sub">Ce s-a făcut</h3>
                <ul class="oms-analysis__list">
                    @foreach ($insights['done'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($insights['improve']))
                <h3 class="oms-analysis__sub">Ce putem îmbunătăți</h3>
                <ul class="oms-analysis__list">
                    @foreach ($insights['improve'] as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @endif
            @if (($insights['burden']['available'] ?? false) && ! empty($insights['burden']['rows']))
                <h3 class="oms-analysis__sub">Povara financiară pe congregațiile care gătesc</h3>
                <table class="oms-analysis__table">
                    <thead>
                        <tr><th>Congregația</th><th>Ture</th><th>Cost estimat al turelor</th><th>Din care, dacă fondul nu acoperă</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($insights['burden']['rows'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['turns'] }}</td>
                                <td>{{ $money($row['estimated_cost']) }} RON</td>
                                <td>{{ $money($row['uncovered_share']) }} RON</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="oms-analysis__note">Estimare la costul mediu pe zi de până acum ({{ $money($insights['burden']['avg_week_cost']) }} RON pe săptămână). „Dacă fondul nu acoperă” împarte lipsa din fond în mod egal pe toate săptămânile proiectului.</p>
            @endif
        </section>
    @endif
</div>

<style>
    .oms-analysis__sub { font-size: 12px; margin: 10px 0 4px; }
    .oms-analysis__list { margin: 0 0 8px 18px; padding: 0; }
    .oms-analysis__list li { margin-bottom: 4px; }
    .oms-analysis { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 12px; line-height: 1.45; }
    .oms-analysis h1 { font-size: 20px; margin: 0; }
    .oms-analysis h2 { border-bottom: 1px solid #d8e0dc; font-size: 14px; margin: 0 0 10px; padding-bottom: 6px; }
    .oms-analysis__header { align-items: flex-end; display: flex; gap: 16px; justify-content: space-between; margin-bottom: 16px; }
    .oms-analysis__header p { color: #66756e; margin: 4px 0 0; }
    .oms-analysis__meta { color: #66756e; font-size: 10px; }
    .oms-analysis__alert { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; color: #92400e; display: grid; gap: 2px; margin-bottom: 16px; padding: 10px 12px; }
    .oms-analysis__section { margin-bottom: 20px; }
    .oms-analysis__cards { display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
    .oms-analysis__card { background: #f8faf9; border: 1px solid #e2e8e4; border-radius: 6px; display: grid; gap: 3px; padding: 10px; }
    .oms-analysis__card span { color: #66756e; font-size: 10px; text-transform: uppercase; }
    .oms-analysis__card strong { font-size: 16px; }
    .oms-analysis__card small { color: #b45309; font-size: 10px; }
    .oms-analysis__table { border-collapse: collapse; width: 100%; }
    .oms-analysis__table th, .oms-analysis__table td { border: 1px solid #e2e8e4; padding: 6px 8px; text-align: left; vertical-align: top; }
    .oms-analysis__table th { background: #f8faf9; font-weight: 700; }
    .oms-analysis__over { background: #fff1f2; color: #9f1239; font-weight: 700; }
    .oms-analysis__note { color: #66756e; font-size: 10px; }
</style>
