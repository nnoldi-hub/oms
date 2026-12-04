<x-filament-panels::page>
    @php
        $report = $this->report;
        $money = static fn (?float $value): string => number_format((float) $value, 2, '.', ' ');
    @endphp

    <div style="display:grid;gap:16px;">
        <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <span style="color:#66756e;font-size:13px;">Doar pentru administrator. Situația întregului proiect, până astăzi.</span>
            <button type="button" onclick="window.print()" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;min-height:38px;padding:9px 14px;">Tipărește</button>
        </section>

        <div class="oms-analysis">
            <section class="oms-analysis__section">
                <h2>Congregațiile care gătesc</h2>
                <table class="oms-analysis__table">
                    <thead>
                        <tr>
                            <th>Congregația</th><th>Săpt.</th><th>Zile gătite</th><th>Zile catering</th><th>Porții</th>
                            <th>Cost real</th><th>Cost / porție (gătit)</th><th>Față de medie</th><th>Cost mediu / săpt.</th>
                            <th>Decontat din fond</th><th>Diferență</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['rows'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['weeks'] }}</td>
                                <td>{{ $row['cooked_days'] }}</td>
                                <td>{{ $row['catering_days'] }}</td>
                                <td>{{ $row['portions'] }}</td>
                                <td>{{ $money($row['cost']) }} RON</td>
                                <td>{{ $row['cooked_cost_per_portion'] === null ? '—' : $money($row['cooked_cost_per_portion']).' RON' }}</td>
                                <td>{{ $row['vs_project'] === null ? '—' : ($row['vs_project'] > 0 ? '+' : '').$row['vs_project'].'%' }}</td>
                                <td>{{ $row['avg_cost_per_week'] === null ? '—' : $money($row['avg_cost_per_week']).' RON' }}</td>
                                <td>{{ $money($row['fund_expense']) }} RON</td>
                                <td>{{ $money($row['gap']) }} RON</td>
                            </tr>
                        @empty
                            <tr><td colspan="11">Nu există date.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="oms-analysis__note">
                    Media proiectului la gătit: {{ $report['project_cooked_per_portion'] === null ? '—' : $money($report['project_cooked_per_portion']).' RON pe porție' }}.
                    „Diferență" = cost real − sume decontate din fond pe congregația respectivă. Dacă e pozitivă, diferența a fost plătită de congregație sau nu a fost înregistrată în „Fonduri alimente".
                    Se numără doar zilele cu cost real introdus.
                </p>
            </section>

            <section class="oms-analysis__section">
                <h2>Congregațiile care sprijină</h2>
                <table class="oms-analysis__table">
                    <thead><tr><th>Congregația</th><th>Donații</th><th>În bani</th><th>În natură (valoare)</th></tr></thead>
                    <tbody>
                        @forelse ($report['supporters'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['count'] }}</td>
                                <td>{{ $money($row['money']) }} RON</td>
                                <td>{{ $money($row['in_kind']) }} RON</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Nu există donații legate de o congregație.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="oms-analysis__note">Apar doar donațiile primite sau folosite, la care ai ales congregația donatoare.</p>
            </section>
        </div>
    </div>

    <style>
        .oms-analysis { color: #1f2937; font-size: 13px; line-height: 1.45; }
        .oms-analysis h2 { border-bottom: 1px solid #d8e0dc; font-size: 15px; margin: 0 0 10px; padding-bottom: 6px; }
        .oms-analysis__section { background: #fff; border: 1px solid #d8e0dc; border-radius: 8px; margin-bottom: 14px; padding: 14px; overflow-x: auto; }
        .oms-analysis__table { border-collapse: collapse; width: 100%; }
        .oms-analysis__table th, .oms-analysis__table td { border: 1px solid #e2e8e4; padding: 6px 8px; text-align: left; vertical-align: top; }
        .oms-analysis__table th { background: #f8faf9; font-weight: 700; }
        .oms-analysis__note { color: #66756e; font-size: 11px; margin-top: 6px; }
        @media print { button { display: none; } }
    </style>
</x-filament-panels::page>
