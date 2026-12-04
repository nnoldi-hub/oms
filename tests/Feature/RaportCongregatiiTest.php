<?php

namespace Tests\Feature;

use App\Filament\Pages\RaportCongregatii;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\CongregationReportBuilder;
use App\Services\WeeklyAnalysisReportBuilder;
use App\Support\CongregationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RaportCongregatiiTest extends TestCase
{
    use RefreshDatabase;

    public function test_congregation_report_groups_cost_by_cooking_congregation(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['is_cooked' => true, 'actual_cost' => 100, 'confirmed_people' => 20]);
        $this->meal($week, '2026-12-15', ['is_cooked' => false, 'actual_cost' => 300, 'confirmed_people' => 20]);

        $report = app(CongregationReportBuilder::class)->build();
        $row = $report['rows'][0];

        $this->assertSame($week->congregation_id, $row['congregation_id']);
        $this->assertSame(400.0, $row['cost']);
        $this->assertSame(1, $row['cooked_days']);
        $this->assertSame(1, $row['catering_days']);
        $this->assertSame(5.0, $row['cooked_cost_per_portion']);
        $this->assertSame(15.0, $row['catering_cost_per_portion']);
    }

    public function test_only_admin_can_open_the_congregation_report(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'coordinator']));
        $this->assertFalse(RaportCongregatii::canAccess());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertTrue(RaportCongregatii::canAccess());

        Livewire::test(RaportCongregatii::class)->assertOk();
    }

    public function test_catering_days_are_grouped_by_supplier_and_cooked_days_have_none(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['is_cooked' => false, 'catering_supplier' => 'Furnizor A', 'actual_cost' => 200, 'confirmed_people' => 10]);
        $this->meal($week, '2026-12-15', ['is_cooked' => false, 'catering_supplier' => 'Furnizor B', 'actual_cost' => 100, 'confirmed_people' => 10]);
        $this->meal($week, '2026-12-16', ['is_cooked' => true, 'catering_supplier' => 'Ramas din greseala', 'actual_cost' => 50, 'confirmed_people' => 10]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);
        $suppliers = collect($report['catering_suppliers']);

        $this->assertCount(2, $suppliers);
        $this->assertSame('Furnizor B', $suppliers->first()['supplier']);
        $this->assertSame(10.0, $suppliers->first()['cost_per_portion']);
        $this->assertNull(collect($report['days'])->firstWhere('type', 'gatit')['catering_supplier']);
    }

    private function week(): Week
    {
        $congregation = Congregation::factory()->create(['type' => CongregationRole::COOKS]);

        return Week::factory()->for($congregation)->create(['week_number' => 50, 'start_date' => '2026-12-14']);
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
            'congregation_id' => $week->congregation_id,
        ], $attributes));
    }
}
