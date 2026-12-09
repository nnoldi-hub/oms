<?php

namespace App\Services;

use App\Models\FoodFundTransaction;

/**
 * Calcule executive pentru dashboard-ul "Analiza săptămânii".
 *
 * Primește raportul deja construit de WeeklyAnalysisReportBuilder (fără a modifica
 * sursele de date) și produce KPI-uri, comparații, proiecții, concluzii și recomandări.
 * Toate valorile sunt derivate din date reale; când lipsesc datele, se returnează null
 * și UI-ul afișează "date insuficiente" în loc să inventeze cifre.
 */
class WeeklyReportAnalyticsService
{
    /** Ținta internă orientativă (RON/porție) pentru concluzii; poate fi ajustată ușor. */
    public const TARGET_COST_PER_PORTION = 18.0;

    /** Prag peste medie pentru evidențiere zi (procent). */
    public const DAY_OVER_AVERAGE_PERCENT = 15.0;

    /** Zile proiect (estimare de planificare). */
    public const PROJECT_DAYS = 80;

    public function __construct(private ?DonationFundService $donationFundService = null)
    {
        $this->donationFundService = $donationFundService ?? app(DonationFundService::class);
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    public function build(array $report): array
    {
        $savings = $this->calculateSavings($report);
        $projections = $this->calculateProjections($report, $savings);
        $insights = $this->generateInsights($report, $savings, $projections);
        $recommendations = $this->generateRecommendations($report, $savings, $projections);

        return [
            'kpis' => $this->kpis($report, $savings, $projections),
            'chart' => $this->chart($report),
            'comparison' => $this->comparison($report, $savings),
            'savings' => $savings,
            'projections' => $projections,
            'insights' => $insights,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Economii realizate prin gătit vs. catering.
     *
     * Formula (conform cerinței):
     *   (număr porții gătite × cost mediu catering) - cost real gătit
     * Folosește doar zilele cu cost real (portions/cost deja filtrate în builder).
     *
     * @param array<string, mixed> $report
     * @return array{amount: float|null, cooked_portions: int, catering_avg: float|null, cooked_cost: float, basis: string}
     */
    public function calculateSavings(array $report): array
    {
        $groups = $report['types']['groups'] ?? [];
        $cooked = $groups['gatit'] ?? [];
        $catering = $groups['catering'] ?? [];

        $cookedPortions = (int) ($cooked['portions'] ?? 0);
        $cookedCost = round((float) ($cooked['cost'] ?? 0), 2);
        $cateringAvg = isset($catering['cost_per_portion']) ? (float) $catering['cost_per_portion'] : null;

        $amount = null;
        $basis = 'insuficient';

        if ($cateringAvg !== null && $cookedPortions > 0) {
            $amount = round(($cookedPortions * $cateringAvg) - $cookedCost, 2);
            $basis = 'real';
        } elseif (($cooked['days'] ?? 0) > 0 && $cateringAvg === null) {
            // Fallback transparent: comparăm cu media proiectului dacă nu există catering.
            $projectAvg = $report['cumulative']['cost_per_portion'] ?? null;
            if ($projectAvg !== null && $cookedPortions > 0) {
                $amount = round(($cookedPortions * (float) $projectAvg) - $cookedCost, 2);
                $basis = 'medie_proiect';
            }
        }

        return [
            'amount' => $amount,
            'cooked_portions' => $cookedPortions,
            'catering_avg' => $cateringAvg,
            'cooked_cost' => $cookedCost,
            'basis' => $basis,
        ];
    }

    /**
     * Proiecție finală proiect și necesar de fonduri.
     *
     * @param array<string, mixed> $report
     * @param array<string, mixed> $savings
     * @return array<string, mixed>
     */
    public function calculateProjections(array $report, array $savings = []): array
    {
        $cumulative = $report['cumulative'] ?? [];
        $pricedDays = (int) ($cumulative['priced_days'] ?? 0);
        $totalCost = round((float) ($cumulative['total_cost'] ?? 0), 2);
        $totalPortions = (int) ($cumulative['total_portions'] ?? 0);
        $costPerPortion = isset($cumulative['cost_per_portion']) ? (float) $cumulative['cost_per_portion'] : null;

        $projectedCost = isset($cumulative['projected_cost']) ? (float) $cumulative['projected_cost'] : null;
        $projectedPortions = (int) ($cumulative['projected_portions'] ?? 0);

        // Fond disponibil = sold real din registrul fondului (încasări - cheltuieli).
        $fund = $this->fundBalance();
        $availableFund = $fund['balance'];
        $fundIncome = $fund['income'];
        $fundExpense = $fund['expense'];

        $remainingNeed = null;
        $deficitOrSurplus = null;
        if ($projectedCost !== null) {
            $remainingNeed = round(max(0, $projectedCost - $fundIncome), 2);
            $deficitOrSurplus = round($availableFund - max(0, $projectedCost - $totalCost), 2);
        }

        $progressPercent = $projectedCost > 0 ? min(100, round(($totalCost / $projectedCost) * 100, 1)) : 0.0;
        $fundingPercent = $projectedCost > 0 ? min(100, round(($fundIncome / $projectedCost) * 100, 1)) : 0.0;

        return [
            'actual_cost' => $totalCost,
            'projected_cost' => $projectedCost,
            'projected_portions' => $projectedPortions,
            'actual_portions' => $totalPortions,
            'priced_days' => $pricedDays,
            'cost_per_portion' => $costPerPortion,
            'available_fund' => $availableFund,
            'fund_income' => $fundIncome,
            'fund_expense' => $fundExpense,
            'remaining_need' => $remainingNeed,
            'deficit_or_surplus' => $deficitOrSurplus,
            'progress_percent' => $progressPercent,
            'funding_percent' => $fundingPercent,
            'project_days' => self::PROJECT_DAYS,
        ];
    }

    /**
     * Concluzii automate generate din date reale.
     *
     * @param array<string, mixed> $report
     * @param array<string, mixed> $savings
     * @param array<string, mixed> $projections
     * @return list<array{type: string, icon: string, text: string}>
     */
    public function generateInsights(array $report, array $savings = [], array $projections = []): array
    {
        $insights = [];
        $summary = $report['summary'] ?? [];
        $avg = $summary['cost_per_portion'] ?? null;
        $target = self::TARGET_COST_PER_PORTION;

        if ($avg !== null) {
            $delta = round((($target - (float) $avg) / $target) * 100, 1);
            if ($delta >= 0) {
                $insights[] = $this->insight('good', '✅', sprintf(
                    'Costul mediu pe porție este %s RON, cu %s%% sub ținta de %s RON.',
                    $this->money((float) $avg),
                    $this->money($delta),
                    $this->money($target)
                ));
            } else {
                $insights[] = $this->insight('warn', '⚠️', sprintf(
                    'Costul mediu pe porție este %s RON, cu %s%% peste ținta de %s RON.',
                    $this->money((float) $avg),
                    $this->money(abs($delta)),
                    $this->money($target)
                ));
            }
        }

        if (($savings['amount'] ?? null) !== null) {
            $amount = (float) $savings['amount'];
            if ($amount >= 0) {
                $insights[] = $this->insight('good', '✅', sprintf(
                    'Gătitul intern a economisit aproximativ %s RON față de costul mediu de catering (%s RON/porție).',
                    $this->money($amount),
                    $this->money((float) $savings['catering_avg'])
                ));
            } else {
                $insights[] = $this->insight('warn', '⚠️', sprintf(
                    'Gătitul intern a costat cu %s RON mai mult decât ar fi costat la media de catering. Verificați meniurile sau pierderile.',
                    $this->money(abs($amount))
                ));
            }
        }

        foreach ($this->overAverageDays($report) as $day) {
            $insights[] = $this->insight('warn', '⚠️', sprintf(
                '%s: costul pe porție (%s RON) a depășit media săptămânii (%s RON) cu %s%%.',
                $day['label'],
                $this->money($day['cost_per_portion']),
                $this->money($day['average']),
                $this->money($day['over_percent'])
            ));
        }

        $projected = $projections['projected_cost'] ?? null;
        $income = $projections['fund_income'] ?? null;
        if ($projected !== null && $income !== null) {
            $gap = round((float) $projected - (float) $income, 2);
            if ($gap > 0) {
                $insights[] = $this->insight('bad', '🔴', sprintf(
                    'Dacă tendința continuă, la finalul proiectului lipsesc aproximativ %s RON față de fondurile strânse.',
                    $this->money($gap)
                ));
            } else {
                $insights[] = $this->insight('good', '✅', sprintf(
                    'Fondurile strânse acoperă proiecția actuală, cu un excedent estimat de %s RON.',
                    $this->money(abs($gap))
                ));
            }
        }

        $missing = (int) ($report['summary']['missing_real_cost_days'] ?? 0);
        if ($missing > 0) {
            $insights[] = $this->insight('warn', '⚠️', sprintf(
                '%d %s fără cost real introdus; concluziile sunt calculate doar pe zilele complete.',
                $missing,
                $missing === 1 ? 'zi este' : 'zile sunt'
            ));
        }

        return array_slice($insights, 0, 6);
    }

    /**
     * Recomandări automate (max 5), bazate pe datele reale.
     *
     * @param array<string, mixed> $report
     * @param array<string, mixed> $savings
     * @param array<string, mixed> $projections
     * @return list<string>
     */
    public function generateRecommendations(array $report, array $savings = [], array $projections = []): array
    {
        $recs = [];
        $summary = $report['summary'] ?? [];
        $avg = $summary['cost_per_portion'] ?? null;
        $groups = $report['types']['groups'] ?? [];
        $catering = $groups['catering'] ?? [];
        $cooked = $groups['gatit'] ?? [];

        $cateringAvg = $catering['cost_per_portion'] ?? null;
        $cookedAvg = $cooked['cost_per_portion'] ?? null;
        if ($cateringAvg !== null && $cookedAvg !== null && $cateringAvg > $cookedAvg) {
            $recs[] = 'Înlocuiți cateringul cu gătit intern în zilele în care există echipă disponibilă; gătitul este mai ieftin cu '.$this->money((float) $cateringAvg - (float) $cookedAvg).' RON/porție.';
        }

        $smallCatering = collect($report['days'] ?? [])
            ->filter(fn (array $d) => ($d['type'] ?? null) === 'catering' && ($d['portions'] ?? 0) > 0 && ($d['portions'] ?? 0) < 35)
            ->count();
        if ($smallCatering > 0) {
            $recs[] = 'Evaluați înlocuirea cateringului în zilele cu sub 35 porții; pentru volume mici costul pe porție crește de obicei.';
        }

        $suppliers = collect($report['catering_suppliers'] ?? [])->filter(fn ($r) => !empty($r['supplier']) && ($r['cost_per_portion'] ?? null) !== null);
        if ($suppliers->count() > 1) {
            $best = $suppliers->sortBy('cost_per_portion')->first();
            $worst = $suppliers->sortByDesc('cost_per_portion')->first();
            if ($best && $worst && $best['supplier'] !== $worst['supplier']) {
                $recs[] = sprintf('Negociați cu %s sau mutați volume spre %s (diferență %s RON/porție între furnizori).', $worst['supplier'], $best['supplier'], $this->money((float) $worst['cost_per_portion'] - (float) $best['cost_per_portion']));
            }
        }

        if ($avg !== null && (float) $avg > self::TARGET_COST_PER_PORTION) {
            $recs[] = 'Planificați meniuri cu cost sub '.$this->money(self::TARGET_COST_PER_PORTION).' RON/porție (media actuală: '.$this->money((float) $avg).' RON).';
        }

        $missing = (int) ($summary['missing_real_cost_days'] ?? 0);
        if ($missing > 0) {
            $recs[] = 'Completați costul real pentru cele '.$missing.' zile necompletate, ca deciziile să se bazeze pe date complete.';
        }

        $gap = ($projections['projected_cost'] ?? null) !== null && ($projections['fund_income'] ?? null) !== null
            ? (float) $projections['projected_cost'] - (float) $projections['fund_income']
            : null;
        if ($gap !== null && $gap > 0) {
            $recs[] = 'Planificați strângerea a încă '.$this->money($gap).' RON sau reduceți costul/porție pentru a acoperi proiecția până la final.';
        }

        if (empty($recs)) {
            $recs[] = 'Mențineți ritmul actual: costurile și acoperirea fondului sunt în parametri.';
        }

        return array_slice(array_values(array_unique($recs)), 0, 5);
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    private function kpis(array $report, array $savings, array $projections): array
    {
        $summary = $report['summary'] ?? [];
        $avg = $summary['cost_per_portion'] ?? null;
        $target = self::TARGET_COST_PER_PORTION;
        $gap = null;
        if (($projections['projected_cost'] ?? null) !== null && ($projections['fund_income'] ?? null) !== null) {
            $gap = round((float) $projections['fund_income'] - (float) $projections['projected_cost'], 2); // + excedent, - deficit
        }

        return [
            [
                'key' => 'total_cost',
                'label' => 'Cost total săptămână',
                'value' => (float) ($summary['total_real_cost'] ?? 0),
                'format' => 'ron',
                'tone' => ($summary['missing_real_cost_days'] ?? 0) > 0 ? 'warn' : 'neutral',
                'icon' => 'bi-cash-stack',
                'note' => (($summary['missing_real_cost_days'] ?? 0) > 0) ? ($summary['missing_real_cost_days'].' zile fără cost real') : 'doar zile cu cost real',
            ],
            [
                'key' => 'avg_cost',
                'label' => 'Cost mediu / porție',
                'value' => $avg,
                'format' => 'ron_portion',
                'tone' => $avg === null ? 'neutral' : (((float) $avg <= $target) ? 'good' : (((float) $avg <= $target * 1.15) ? 'warn' : 'bad')),
                'icon' => 'bi-graph-down-arrow',
                'note' => $avg === null ? 'date insuficiente' : 'țintă: '.$this->money($target).' RON',
            ],
            [
                'key' => 'portions',
                'label' => 'Porții servite',
                'value' => (int) ($summary['total_portions'] ?? 0),
                'format' => 'int',
                'tone' => 'neutral',
                'icon' => 'bi-people-fill',
                'note' => (($summary['estimated_portions'] ?? 0) > 0) ? ($summary['estimated_portions'].' estimate') : 'confirmate',
            ],
            [
                'key' => 'savings',
                'label' => 'Economii prin gătit',
                'value' => $savings['amount'] ?? null,
                'format' => 'ron',
                'tone' => ($savings['amount'] ?? null) === null ? 'neutral' : (((float) $savings['amount'] >= 0) ? 'good' : 'bad'),
                'icon' => 'bi-piggy-bank-fill',
                'note' => ($savings['basis'] ?? '') === 'medie_proiect' ? 'față de media proiectului' : ((($savings['amount'] ?? null) === null) ? 'necesită date catering' : 'față de catering'),
            ],
            [
                'key' => 'projected_final',
                'label' => 'Proiecție cost final',
                'value' => $projections['projected_cost'] ?? null,
                'format' => 'ron',
                'tone' => ($projections['projected_cost'] ?? null) === null ? 'neutral' : ((($projections['fund_income'] ?? 0) >= ($projections['projected_cost'] ?? 0)) ? 'good' : 'warn'),
                'icon' => 'bi-flag-fill',
                'note' => 'estimare 80 zile',
            ],
            [
                'key' => 'remaining_fund',
                'label' => 'Necesar fond rămas',
                'value' => $projections['remaining_need'] ?? null,
                'format' => 'ron',
                'tone' => $gap === null ? 'neutral' : ($gap >= 0 ? 'good' : 'bad'),
                'icon' => 'bi-wallet2',
                'note' => $gap === null ? 'date insuficiente' : ($gap >= 0 ? 'acoperit (excedent '.$this->money($gap).' RON)' : 'deficit '.$this->money(abs($gap)).' RON'),
            ],
        ];
    }

    /**
     * Date pentru graficul cost/porție pe zilele săptămânii.
     *
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    private function chart(array $report): array
    {
        $days = collect($report['days'] ?? []);
        $priced = $days->filter(fn (array $d) => !empty($d['has_real_cost']) && ($d['portions'] ?? 0) > 0);
        $average = $priced->count() > 0
            ? round($priced->sum(fn (array $d) => (float) $d['real_cost'] / max(1, (int) $d['portions'])) / $priced->count(), 2)
            : null;
        // average ponderată pe porții e mai corectă pentru linia de referință
        $totalPortions = (int) $priced->sum('portions');
        $totalCost = (float) $priced->sum(fn (array $d) => (float) $d['real_cost']);
        $average = $totalPortions > 0 ? round($totalCost / $totalPortions, 2) : null;

        $points = $days->map(function (array $day) use ($average): array {
            $costPerPortion = (!empty($day['has_real_cost']) && ($day['portions'] ?? 0) > 0)
                ? round((float) $day['real_cost'] / (int) $day['portions'], 2)
                : null;
            $over = $average !== null && $costPerPortion !== null && $costPerPortion > $average * (1 + self::DAY_OVER_AVERAGE_PERCENT / 100);
            return [
                'label' => $this->shortDayLabel($day['label'] ?? ''),
                'full_label' => $day['label'] ?? '',
                'value' => $costPerPortion,
                'over_average' => $over,
                'has_real_cost' => (bool) ($day['has_real_cost'] ?? false),
                'type' => $day['type_label'] ?? '',
            ];
        })->values()->all();

        $max = max(1.0, (float) collect($points)->max('value') ?: 1.0, (float) ($average ?: 0));

        return [
            'points' => $points,
            'average' => $average,
            'max' => $max,
        ];
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    private function comparison(array $report, array $savings): array
    {
        $groups = $report['types']['groups'] ?? [];
        return [
            'gatit' => $groups['gatit'] ?? [],
            'catering' => $groups['catering'] ?? [],
            'savings' => $savings,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function overAverageDays(array $report): array
    {
        $summary = $report['summary'] ?? [];
        $avg = $summary['cost_per_portion'] ?? null;
        if ($avg === null || (float) $avg <= 0) {
            return [];
        }
        $avg = (float) $avg;
        $result = [];
        foreach (($report['days'] ?? []) as $day) {
            if (empty($day['has_real_cost']) || ($day['portions'] ?? 0) <= 0) {
                continue;
            }
            $cpp = round((float) $day['real_cost'] / (int) $day['portions'], 2);
            if ($cpp > $avg * (1 + self::DAY_OVER_AVERAGE_PERCENT / 100)) {
                $result[] = [
                    'label' => $day['label'] ?? 'Zi',
                    'cost_per_portion' => $cpp,
                    'average' => $avg,
                    'over_percent' => round((($cpp - $avg) / $avg) * 100, 1),
                ];
            }
        }
        return $result;
    }

    /** @return array{balance: float, income: float, expense: float} */
    private function fundBalance(): array
    {
        try {
            $statement = $this->donationFundService->statement();
            return [
                'balance' => round((float) ($statement['balance'] ?? 0), 2),
                'income' => round((float) ($statement['income'] ?? 0), 2),
                'expense' => round((float) ($statement['expense'] ?? 0), 2),
            ];
        } catch (\Throwable $e) {
            // Fallback: calcul direct, fără a bloca raportul.
            $income = (float) FoodFundTransaction::query()->where('type', 'income')->sum('amount');
            $expense = (float) FoodFundTransaction::query()->where('type', 'expense')->sum('amount');
            return ['balance' => round($income - $expense, 2), 'income' => round($income, 2), 'expense' => round($expense, 2)];
        }
    }

    /** @return array{type: string, icon: string, text: string} */
    private function insight(string $type, string $icon, string $text): array
    {
        return ['type' => $type, 'icon' => $icon, 'text' => $text];
    }

    private function money(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private function shortDayLabel(string $label): string
    {
        // "Lun, 01.12.2026" -> "Luni"
        $map = ['Lun' => 'Luni', 'Mar' => 'Marți', 'Mie' => 'Miercuri', 'Joi' => 'Joi', 'Vin' => 'Vineri', 'Sâm' => 'Sâmbătă', 'Dum' => 'Duminică'];
        $short = trim(substr($label, 0, 3));
        foreach ($map as $k => $v) {
            if (str_starts_with($label, $k)) {
                return $v;
            }
        }
        return $label ?: 'Zi';
    }
}
