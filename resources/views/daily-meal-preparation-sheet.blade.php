@php
    $showCosts = request()->boolean('costs') && auth()->check();
    $people = $dailyMeal->portions();
    $cooked = $dailyMeal->bufferedPortions();
    $reserve = max(0, $cooked - $people);
@endphp
<!doctype html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fișă pregătire {{ $dailyMeal->meal_date->format('d.m.Y') }}</title>
    <style>
        :root { color: #183c32; background: #f6f6f3; font-family: Arial, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        main { margin: 0 auto; max-width: 880px; padding: 36px 24px 60px; }
        header { border-bottom: 4px solid #059669; padding-bottom: 20px; }
        .kicker { color: #047857; font-size: .78rem; font-weight: 700; letter-spacing: .08em; margin: 0 0 10px; text-transform: uppercase; }
        h1, h2 { font-family: Georgia, serif; }
        h1 { font-size: 2.2rem; margin: 0; }
        h2 { font-size: 1.45rem; margin: 30px 0 12px; }
        .meta { line-height: 1.55; margin: 12px 0 0; }
        .recipe { background: #e4efe8; border-left: 4px solid #059669; padding: 14px 16px; }
        .recipe--soup { background: #fff5df; border-color: #d97706; }
        .recipe p { margin: 7px 0 0; }
        table { background: white; border-collapse: collapse; width: 100%; }
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        th { background: #e4efe8; color: #14532d; text-align: left; }
        th, td { border: 1px solid #d6dfd9; padding: 11px 12px; vertical-align: top; }
        .number { text-align: right; white-space: nowrap; }
        .check { text-align: center; white-space: nowrap; width: 34px; }
        .check input { height: 16px; width: 16px; }
        .notice { background: #fef3c7; border-left: 4px solid #d97706; padding: 12px 14px; }
        .budget { background: #e4efe8; border-left: 4px solid #047857; line-height: 1.55; padding: 14px 16px; }
        .budget p { margin: 4px 0; }
        .safety { background: #fff1f2; border: 1px solid #fecdd3; border-left: 4px solid #e11d48; padding: 16px; }
        .safety h3 { color: #9f1239; font-size: 1rem; margin: 0 0 8px; }
        .safety p { line-height: 1.45; }
        .crew { background: white; border-left: 4px solid #059669; line-height: 1.55; padding: 14px 16px; }
        .crew p { margin: 4px 0; }
        .crew__role { color: #047857; font-weight: 700; }
        .crew__phone { color: #4b5563; }
        .crew__missing { color: #be123c; font-weight: 700; }
        .delivery { background: #eef2ff; border-left: 4px solid #4338ca; line-height: 1.55; margin-top: 10px; padding: 14px 16px; }
        .print { background: #047857; border: 0; color: white; cursor: pointer; font-weight: 700; margin-top: 18px; padding: 10px 16px; }
        .toggle { color: #047857; display: inline-block; font-weight: 700; margin: 18px 0 0 14px; }
        @media print { .print, .toggle { display: none; } main { max-width: none; padding: 0; } .table-wrap { overflow: visible; } }
        @media screen and (max-width: 640px) {
            .ingredient-table thead { display: none; }
            .ingredient-table, .ingredient-table tbody, .ingredient-table tr, .ingredient-table td { display: block; width: 100%; }
            .ingredient-table tr { background: #fff; border: 1px solid #d6dfd9; padding: 10px 12px; }
            .ingredient-table tr + tr { margin-top: 8px; }
            .ingredient-table td { border: 0; padding: 2px 0; }
            .ingredient-table td.number { text-align: left; white-space: normal; }
            .ingredient-table td[data-label]::before { content: attr(data-label) ': '; color: #4b5563; font-weight: 700; }
        }
    </style>
</head>
<body>
    <main>
                <header>
            <p class="kicker">Organizare masa pentru ?antier - fi?a de pregatire</p>
            <h1>{{ $dailyMeal->meal_date->translatedFormat(''l, j F Y'') }}</h1>
            <p class="meta">
                <strong>Congrega?ii:</strong> {{ $dailyMeal->contributingCongregationNames() ?: ''Nealocata'' }}<br>
                <strong>Por?ii de pregatit:</strong> {{ $cooked }}@if ($reserve > 0) ({{ $people }} persoane + {{ $reserve }} rezerva)@endif<br>
                <strong>Ora de livrare pe ?antier:</strong> {{ filled($dailyMeal->delivery_time) ? $dailyMeal->delivery_time : ''de stabilit'' }}
            </p>
            <form method="get" style="margin-top:14px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                @if ($showCosts)
                    <input type="hidden" name="costs" value="1">
                @endif
                <label for="people" style="font-size:.9rem; font-weight:700;">Verifica cantita?ile pentru nr. persoane:</label>
                <input id="people" name="people" type="number" min="1" max="5000" value="{{ $selectedPeople ?? $people }}" style="width:110px; padding:8px; border:1px solid #b9c8bf; border-radius:6px;">
                <button class="print" type="submit" style="margin-top:0;">Calculeaza</button>
                @if ($selectedPeople)
                    <a class="toggle" href="{{ request()->fullUrlWithoutQuery([''people'']) }}" style="margin:0;">Revino la plan</a>
                @endif
            </form>
            @if ($selectedPeople)
                <p class="notice" style="margin-top:12px;">Lista este recalculata temporar pentru <strong>{{ $selectedPeople }}</strong> persoane (nu modifica planul salvat).</p>
            @endif
            <button class="print" type="button" onclick="window.print()">Printeaza fi?a zilei</button>
            @auth
                <a class="toggle" href="{{ request()->fullUrlWithQuery([''costs'' => $showCosts ? null : 1]) }}">{{ $showCosts ? ''Ascunde costurile'' : ''Arata costurile'' }}</a>
            @endauth
        </header>

        <section>
            <h2>Echipe pe roluri și livrare</h2>
            <div class="crew">
                @forelse ($roles as $role)
                    <p>
                        <span class="crew__role">{{ $role['label'] }}:</span>
                        @foreach ($role['people'] as $person)
                            {{ $person['name'] }}@if ($person['phone']) <span class="crew__phone">({{ $person['phone'] }})</span>@endif{{ $loop->last ? '' : ', ' }}
                        @endforeach
                    </p>
                @empty
                    <p>Nu sunt persoane alocate pe roluri pentru această zi.</p>
                @endforelse
                @if ($uncoveredRoles !== [])
                    <p class="crew__missing">Roluri neacoperite: {{ implode(', ', $uncoveredRoles) }}</p>
                @endif
            </div>
            <div class="delivery">
                <strong>Ora de livrare pe șantier:</strong> {{ filled($dailyMeal->delivery_time) ? $dailyMeal->delivery_time : 'de stabilit' }}
            </div>
        </section>

        @foreach (['main' => ['label' => 'Fel principal', 'class' => ''], 'soup' => ['label' => 'Ciorbă', 'class' => 'recipe--soup'], 'dessert' => ['label' => 'Desert / gustare', 'class' => 'recipe--soup']] as $componentKey => $meta)
            @php
                $section = $components[$componentKey];
            @endphp
            @if ($section['menu'] && $section['requirements'])
                @php
                    $allergenText = $section['menu']->allergensLabel();
                    $packaging = $section['requirements']['packaging'];
                    $hasPackaging = $componentKey !== 'soup' && (float) $packaging['total_cost'] > 0;
                @endphp
                <section>
                    <h2>{{ $meta['label'] }}</h2>
                    <div class="recipe {{ $meta['class'] }}">
                        <strong>{{ $section['menu']->name }}</strong>
                        <p><strong>Instrucțiuni:</strong> {{ $section['menu']->instructions ?: 'De stabilit de echipa de bucătărie.' }}</p>
                        <p><strong>Alergeni:</strong> {{ $allergenText }}</p>
                    </div>
                    <div class="table-wrap">
                        <table class="ingredient-table">
                            <thead><tr><th class="check"></th><th>Ingredient</th><th class="number">Cantitate pentru {{ $cooked }} porții</th>@if ($showCosts)<th class="number">Cost estimat</th>@endif</tr></thead>
                            <tbody>
                                @foreach ($section['requirements']['ingredients'] as $ingredient)
                                    <tr>
                                        <td class="check"><input type="checkbox" aria-label="Pregătit {{ $ingredient['name'] }}"></td>
                                        <td data-label="Ingredient">{{ $ingredient['name'] }}</td>
                                        <td class="number" data-label="Cantitate">{{ $ingredient['needs_configuration'] ? 'De configurat' : rtrim(rtrim(number_format($ingredient['quantity'], 3, '.', ''), '0'), '.') . ' ' . $ingredient['unit'] }}</td>
                                        @if ($showCosts)
                                            <td class="number" data-label="Cost estimat">{{ $ingredient['has_missing_price'] ? 'De configurat' : number_format($ingredient['estimated_cost'], 2, '.', ' ') . ' RON' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($showCosts)
                        @foreach ($section['requirements']['fixed_costs'] as $fixedCost)
                            <p><strong>{{ $fixedCost['label'] }}:</strong> {{ $fixedCost['has_missing_price'] ? 'De configurat' : number_format($fixedCost['estimated_cost'], 2, '.', ' ') . ' RON' }}</p>
                        @endforeach
                    @endif
                    <p>
                        @if ($hasPackaging)
                            <strong>Ambalaje:</strong> {{ $packaging['count'] }} caserole.@if ($showCosts) <strong>Cost ambalaje:</strong> {{ number_format($packaging['total_cost'], 2, '.', ' ') }} RON.@endif
                        @elseif ($componentKey === 'soup')
                            <strong>Ambalaje:</strong> fără ambalaj (ambalaj comun cu felul principal).
                        @else
                            <strong>Ambalaje:</strong> fără ambalaj.
                        @endif
                    </p>
                    @if ($showCosts && $section['requirements']['totals']['has_missing_prices'])<p class="notice">Unele ingrediente nu au preț estimat; totalul este parțial.</p>@endif
                </section>
            @endif
        @endforeach

        <section>
            <h2>{{ $showCosts ? 'Totaluri și de cumpărat' : 'De cumpărat' }}</h2>
            @if ($showCosts)
                <div class="budget">
                    <p>
                        <strong>Total ingrediente:</strong> {{ number_format($shoppingList['totals']['ingredients_cost'], 2, '.', ' ') }} RON.
                        <strong>Total ambalaje:</strong> {{ number_format($shoppingList['totals']['packaging_cost'], 2, '.', ' ') }} RON.
                        <strong>Total estimat:</strong> {{ number_format($shoppingList['totals']['total_cost'], 2, '.', ' ') }} RON.
                    </p>
                    @foreach ($shoppingList['fixed_costs'] as $fixedCost)
                        <p><strong>{{ $fixedCost['label'] }}:</strong> {{ $fixedCost['has_missing_price'] ? 'De configurat' : number_format($fixedCost['estimated_cost'], 2, '.', ' ') . ' RON' }}</p>
                    @endforeach
                    @if ($shoppingList['cost_per_portion'] !== null)
                        <p><strong>Cost pe porție:</strong> {{ number_format($shoppingList['cost_per_portion'], 2, '.', ' ') }} RON / porție.</p>
                    @else
                        <p class="notice">Costul pe porție este parțial: unele ingrediente nu au preț configurat.</p>
                    @endif
                </div>
            @endif
            <div class="table-wrap">
                <table class="ingredient-table">
                    <thead><tr><th class="check"></th><th>Ingredient</th><th class="number">Necesar</th><th class="number">De cumpărat</th><th class="number">Rămâne</th>@if ($showCosts)<th class="number">Preț estimat</th><th class="number">Cost estimat</th>@endif</tr></thead>
                    <tbody>
                        @forelse ($shoppingList['ingredients'] as $ingredient)
                            @php
                                $leftover = $ingredient['needs_configuration'] ? null : round($ingredient['to_buy_quantity'] - $ingredient['quantity'], 3);
                            @endphp
                            <tr>
                                <td class="check"><input type="checkbox" aria-label="Cumpărat {{ $ingredient['name'] }}"></td>
                                <td data-label="Ingredient">{{ $ingredient['name'] }}</td>
                                <td class="number" data-label="Necesar">{{ $ingredient['needs_configuration'] ? 'De configurat' : rtrim(rtrim(number_format($ingredient['quantity'], 3, '.', ''), '0'), '.') . ' ' . $ingredient['unit'] }}</td>
                                <td class="number" data-label="De cumpărat">{{ $ingredient['needs_configuration'] ? 'De configurat' : \App\Support\PracticalQuantity::format($ingredient['to_buy_quantity'], $ingredient['unit']) }}</td>
                                <td class="number" data-label="Rămâne">{{ $leftover === null ? '—' : ($leftover > 0.0005 ? \App\Support\PracticalQuantity::format($leftover, $ingredient['unit']) : '—') }}</td>
                                @if ($showCosts)
                                    <td class="number" data-label="Preț estimat">{{ $ingredient['has_missing_price'] ? 'De configurat' : number_format($ingredient['estimated_unit_cost'], 2, '.', ' ') . ' RON/' . $ingredient['unit'] }}</td>
                                    <td class="number" data-label="Cost estimat">{{ $ingredient['has_missing_price'] ? '—' : number_format($ingredient['estimated_cost'], 2, '.', ' ') . ' RON' }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showCosts ? 7 : 5 }}">Nu există meniuri complete pentru această zi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p>Cantitățile de cumpărat sunt rotunjite la pachetele din magazin. Ce rămâne după gătit rămâne la cel care a cumpărat.</p>
            @if ($showCosts && $shoppingList['totals']['has_missing_prices'])
                <p class="notice">Unele ingrediente nu au preț estimat. Totalul afișat este parțial până la completarea prețurilor din meniuri.</p>
            @endif
        </section>

        @if ($showCosts && ($dailyMeal->maximum_budget !== null || $dailyMeal->contributor_count !== null || $shoppingList['donations']['items'] > 0))
            <section>
                <h2>Buget și contribuție</h2>
                <div class="budget">
                    @if ($dailyCost['has_missing_prices'])
                        <p>Completează prețurile ingredientelor pentru a calcula bugetul și contribuția.</p>
                    @else
                        @if ($dailyMeal->portions() > 0)
                            <p><strong>Cost estimat total:</strong> {{ number_format($dailyCost['total_cost'], 2, '.', ' ') }} RON, {{ number_format($dailyCost['total_cost'] / $dailyMeal->portions(), 2, '.', ' ') }} RON/persoană.</p>
                        @else
                            <p><strong>Cost estimat total:</strong> {{ number_format($dailyCost['total_cost'], 2, '.', ' ') }} RON.</p>
                        @endif
                        @if ($dailyMeal->maximum_budget !== null && $dailyMeal->portions() > 0 && $dailyCost['total_cost'] > 0)
                            <p><strong>Buget maxim:</strong> {{ number_format($dailyMeal->maximum_budget, 2, '.', ' ') }} RON. <strong>Porții posibile:</strong> {{ (int) floor((float) $dailyMeal->maximum_budget / ($dailyCost['total_cost'] / $dailyMeal->portions())) }}. <strong>Diferența:</strong> {{ number_format((float) $dailyMeal->maximum_budget - $dailyCost['total_cost'], 2, '.', ' ') }} RON.</p>
                        @endif
                        @if ($dailyMeal->contributor_count)
                            <p><strong>Contribuție recomandată:</strong> {{ number_format($dailyCost['total_cost'] / $dailyMeal->contributor_count, 2, '.', ' ') }} RON pentru fiecare dintre cele {{ $dailyMeal->contributor_count }} persoane.</p>
                        @endif
                        @if ($shoppingList['donations']['items'] > 0)
                            <p><strong>Donații primite:</strong> {{ number_format($shoppingList['donations']['received'], 2, '.', ' ') }} RON ·
                                <strong>Donații promise:</strong> {{ number_format($shoppingList['donations']['promised'], 2, '.', ' ') }} RON ·
                                <strong>Acoverire cost estimat:</strong> {{ number_format($shoppingList['donations']['coverage_percent'], 1, '.', ' ') }}%</p>
                        @endif
                    @endif
                </div>
            </section>
        @endif

        <section class="safety">
            <h3>Siguranță alimentară</h3>
            <p><strong>Verificați alergenii înainte de pregătire și servire.</strong> Folosiți ustensile separate pentru carne crudă, legume și preparate gata de servire; spălați mâinile și păstrați preparatele calde până la livrare.</p>
        </section>
    </main>
</body>
</html>