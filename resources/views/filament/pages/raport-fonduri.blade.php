<x-filament-panels::page>
    @php
        $report = $this->report;
        $money = static fn (?float $value): string => number_format((float) $value, 2, '.', ' ');
        $projection = $report['projection'];
    @endphp

    <div style="display:grid;gap:16px;">
        <section style="background:#fff;border:1px solid #d8e0dc;border-radius:8px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <span style="color:#66756e;font-size:13px;">Situația întregului proiect, până astăzi. Fără nume de donatori.</span>
            <button type="button" onclick="window.print()" style="background:#047857;border-radius:6px;color:#fff;font-size:12px;font-weight:700;min-height:38px;padding:9px 14px;">Tipărește</button>
        </section>

        <div class="oms-analysis">
            <section class="oms-analysis__section">
                <h2>Sumar</h2>
                <div class="oms-analysis__cards">
                    <div class="oms-analysis__card"><span>Bani primiți</span><strong>{{ $money($report['income_total']) }} RON</strong></div>
                    <div class="oms-analysis__card"><span>Bani cheltuiți din fond</span><strong>{{ $money($report['expense_total']) }} RON</strong></div>
                    <div class="oms-analysis__card"><span>Sold disponibil</span><strong>{{ $money($report['balance']) }} RON</strong></div>
                    <div class="oms-analysis__card"><span>Produse primite (valoare)</span><strong>{{ $money($report['in_kind_value']) }} RON</strong></div>
                </div>
            </section>

            <section class="oms-analysis__section">
                <h2>De unde au venit banii</h2>
                <table class="oms-analysis__table">
                    <thead><tr><th>Categorie</th><th>Operațiuni</th><th>Suma</th></tr></thead>
                    <tbody>
                        @forelse ($report['income_by_category'] as $row)
                            <tr><td>{{ $row['label'] }}</td><td>{{ $row['count'] }}</td><td>{{ $money($row['amount']) }} RON</td></tr>
                        @empty
                            <tr><td colspan="3">Nu există încasări înregistrate.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="oms-analysis__section">
                <h2>Pe ce s-au cheltuit</h2>
                <table class="oms-analysis__table">
                    <thead><tr><th>Categorie</th><th>Operațiuni</th><th>Suma</th></tr></thead>
                    <tbody>
                        @forelse ($report['expense_by_category'] as $row)
                            <tr><td>{{ $row['label'] }}</td><td>{{ $row['count'] }}</td><td>{{ $money($row['amount']) }} RON</td></tr>
                        @empty
                            <tr><td colspan="3">Nu există cheltuieli înregistrate în fond.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="oms-analysis__section">
                <h2>Pe săptămâni</h2>
                <table class="oms-analysis__table">
                    <thead><tr><th>Săptămâna</th><th>Primit</th><th>Cheltuit în fond</th><th>Cost real mese</th><th>Diferență</th><th>Sold</th></tr></thead>
                    <tbody>
                        @forelse ($report['weeks'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td>{{ $money($row['income']) }} RON</td>
                                <td>{{ $money($row['expense']) }} RON</td>
                                <td>{{ $money($row['meal_cost']) }} RON</td>
                                <td>{{ $money($row['gap']) }} RON</td>
                                <td>{{ $money($row['balance']) }} RON</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Nu există date.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="oms-analysis__note">Diferență = cost real al meselor − cheltuieli înregistrate în fond. Dacă e pozitivă, o parte din costul meselor nu apare ca cheltuială în fond (a fost plătită din altă parte sau nu a fost înregistrată). Dacă e negativă, în fond sunt cheltuieli mai mari decât costul meselor.</p>
            </section>

            <section class="oms-analysis__section">
                <h2>Ce urmează</h2>
                @if ($projection['available'])
                    <table class="oms-analysis__table">
                        <tbody>
                            <tr><th>Cost mediu pe zi (zilele cu cost real: {{ $report['priced_days'] }})</th><td>{{ $money($projection['avg_day_cost']) }} RON</td></tr>
                            <tr><th>Zile rămase fără cost real</th><td>{{ $projection['remaining_days'] }}</td></tr>
                            <tr><th>Cost estimat pentru zilele rămase</th><td>{{ $money($projection['remaining_cost']) }} RON</td></tr>
                            <tr><th>Sold după ele (estimare)</th><td>{{ $money($projection['balance_after']) }} RON</td></tr>
                            <tr><th>Zile acoperite de soldul actual</th><td>{{ $projection['days_covered_by_balance'] ?? '—' }}</td></tr>
                        </tbody>
                    </table>
                    <p class="oms-analysis__note">Estimare la costul mediu de până acum; costul real poate diferi.</p>
                @else
                    <p class="oms-analysis__note">Nu există încă zile cu cost real, deci nu se poate face o estimare.</p>
                @endif
            </section>
        </div>
    </div>

    <style>
        .oms-analysis { color: #1f2937; font-size: 13px; line-height: 1.45; }
        .oms-analysis h2 { border-bottom: 1px solid #d8e0dc; font-size: 15px; margin: 0 0 10px; padding-bottom: 6px; }
        .oms-analysis__section { background: #fff; border: 1px solid #d8e0dc; border-radius: 8px; margin-bottom: 14px; padding: 14px; }
        .oms-analysis__cards { display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }
        .oms-analysis__card { background: #f8faf9; border: 1px solid #e2e8e4; border-radius: 6px; display: grid; gap: 3px; padding: 10px; }
        .oms-analysis__card span { color: #66756e; font-size: 11px; text-transform: uppercase; }
        .oms-analysis__card strong { font-size: 17px; }
        .oms-analysis__table { border-collapse: collapse; width: 100%; }
        .oms-analysis__table th, .oms-analysis__table td { border: 1px solid #e2e8e4; padding: 6px 8px; text-align: left; vertical-align: top; }
        .oms-analysis__table th { background: #f8faf9; font-weight: 700; }
        .oms-analysis__note { color: #66756e; font-size: 11px; margin-top: 6px; }
        @media print { button { display: none; } }
    </style>
</x-filament-panels::page>
