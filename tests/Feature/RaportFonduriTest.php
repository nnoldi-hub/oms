<?php

namespace Tests\Feature;

use App\Filament\Pages\RaportFonduri;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\FoodFundTransaction;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\FundUsageReportBuilder;
use App\Services\WeeklyAnalysisReportBuilder;
use App\Support\CongregationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RaportFonduriTest extends TestCase
{
    use RefreshDatabase;

    public function test_fund_report_sums_income_expenses_balance_and_meal_cost_gap(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['actual_cost' => 100]);
        $this->meal($week, '2026-12-15', ['actual_cost' => null]);

        FoodFundTransaction::create([
            'type' => 'income', 'transaction_date' => '2026-12-14', 'amount' => 300,
            'category' => 'donation', 'description' => 'Donatie',
        ]);
        FoodFundTransaction::create([
            'type' => 'expense', 'transaction_date' => '2026-12-14', 'amount' => 80,
            'category' => 'food', 'description' => 'Cumparaturi',
        ]);

        $report = app(FundUsageReportBuilder::class)->build();

        $this->assertSame(300.0, $report['income_total']);
        $this->assertSame(80.0, $report['expense_total']);
        $this->assertSame(220.0, $report['balance']);
        $this->assertSame(100.0, $report['meal_cost_total']);
        $this->assertSame(20.0, $report['meal_gap']);
        $this->assertTrue($report['projection']['available']);
        $this->assertSame(1, $report['projection']['remaining_days']);
        $this->assertSame(100.0, $report['projection']['remaining_cost']);
    }

    public function test_only_admin_can_open_the_fund_report(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'coordinator']));
        $this->assertFalse(RaportFonduri::canAccess());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertTrue(RaportFonduri::canAccess());

        Livewire::test(RaportFonduri::class)->assertOk();
    }

    public function test_weekly_report_contains_conclusions_and_cooking_congregation_burden(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['actual_cost' => 100, 'estimated_people' => 10, 'confirmed_people' => 10]);
        $this->meal($week, '2026-12-15', ['actual_cost' => 600, 'estimated_people' => 10, 'confirmed_people' => 10]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);
        $insights = $report['insights'];

        $this->assertNotEmpty($insights['done']);
        $this->assertTrue($insights['burden']['available']);
        $this->assertSame(1, $insights['burden']['rows'][0]['turns']);
        $this->assertStringContainsString('pe porție', implode(' ', $insights['improve']));
    }

    public function test_weekly_conclusions_do_not_estimate_burden_without_real_costs(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['actual_cost' => null]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertFalse($report['insights']['burden']['available']);
    }

    private function week(): Week
    {
        $congregation = Congregation::factory()->create(['type' => CongregationRole::COOKS]);

        return Week::factory()->for($congregation)->create([
            'week_number' => 50,
            'start_date' => '2026-12-14',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function meal(Week $week, string $date, array $attributes): DailyMeal
    {
        $menu = Menu::factory()->create(['type' => 'main', 'ingredients' => [], 'cost_per_portion' => null]);

        return DailyMeal::factory()->for($week)->for($menu)->create(array_merge([
            'meal_date' => $date,
            'estimated_people' => 20,
            'confirmed_people' => null,
        ], $attributes));
    }
}
