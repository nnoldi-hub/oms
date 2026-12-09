<?php

namespace Tests\Feature;

use App\Filament\Pages\CalendarSaptamanal;
use App\Filament\Pages\RaportSaptamana;
use App\Filament\Resources\DailyMeals\Pages\EditDailyMeal;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\WeeklyAnalysisReportBuilder;
use App\Support\CongregationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RaportSaptamanaTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_compares_cooked_and_catering_days_and_shows_theoretical_saving(): void
    {
        $week = $this->week();

        $this->meal($week, '2026-12-14', [
            'is_cooked' => true,
            'estimated_people' => 20,
            'confirmed_people' => 20,
            'actual_cost' => 60,
        ]);
        $this->meal($week, '2026-12-15', [
            'is_cooked' => false,
            'estimated_people' => 30,
            'confirmed_people' => 30,
            'actual_cost' => 120,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertSame(1, $report['summary']['cooked_days']);
        $this->assertSame(1, $report['summary']['catering_days']);
        $this->assertSame(50, $report['summary']['total_portions']);
        $this->assertSame(180.0, $report['summary']['total_real_cost']);
        $this->assertSame(3.6, $report['summary']['cost_per_portion']);

        $this->assertSame(3.0, $report['types']['groups']['gatit']['cost_per_portion']);
        $this->assertSame(4.0, $report['types']['groups']['catering']['cost_per_portion']);
        $this->assertSame(1.0, $report['types']['cost_per_portion_difference']);
        $this->assertSame(30.0, $report['types']['theoretical_saving']);
    }

    public function test_it_calculates_deviations_and_highlights_amounts_over_the_configured_threshold(): void
    {
        config()->set('oms.cost_variance_threshold_percent', 15);

        $week = $this->week();
        $menu = Menu::factory()->create([
            'type' => 'main',
            'cost_per_portion' => 5,
            'packaging_cost' => 0,
            'ingredients' => [],
        ]);

        $meal = $this->meal($week, '2026-12-14', [
            'menu_id' => $menu->id,
            'is_cooked' => true,
            'estimated_people' => 20,
            'confirmed_people' => 20,
            'actual_cost' => 120,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);
        $day = collect($report['deviations'])->firstWhere('id', $meal->id);

        $this->assertNotNull($day);
        $this->assertSame(100.0, $day['estimated_cost']);
        $this->assertSame(20.0, $day['deviation_ron']);
        $this->assertSame(20.0, $day['deviation_percent']);
        $this->assertTrue($day['exceeds_threshold']);

        config()->set('oms.cost_variance_threshold_percent', 25);
        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);
        $day = collect($report['deviations'])->firstWhere('id', $meal->id);

        $this->assertFalse($day['exceeds_threshold']);
    }

    public function test_days_without_real_cost_are_reported_as_incomplete_and_excluded_from_deviations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $week = $this->week();

        $priced = $this->meal($week, '2026-12-14', [
            'is_cooked' => true,
            'estimated_people' => 20,
            'confirmed_people' => 20,
            'actual_cost' => 100,
        ]);
        $missing = $this->meal($week, '2026-12-15', [
            'is_cooked' => false,
            'estimated_people' => 30,
            'confirmed_people' => null,
            'actual_cost' => null,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertSame(1, $report['summary']['missing_real_cost_days']);
        $this->assertCount(1, $report['deviations']);
        $this->assertSame($priced->id, $report['deviations'][0]['id']);
        $this->assertSame(100.0, $report['summary']['total_real_cost']);
        $this->assertSame(30, $report['summary']['estimated_portions']);
        $this->assertSame('estimat', collect($report['days'])->firstWhere('id', $missing->id)['portions_source']);

        Livewire::actingAs($admin)
            ->test(RaportSaptamana::class)
            ->set('weekId', $week->id)
            ->assertSee('1 / 2 zile cu cost real')
            ->assertSee('fÄƒrÄƒ cost real introdus');
    }

    public function test_in_kind_donations_are_included_separately_from_money_and_fund_cost(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', [
            'is_cooked' => true,
            'estimated_people' => 20,
            'confirmed_people' => 20,
            'actual_cost' => 100,
        ]);

        Donation::factory()->received()->create([
            'kind' => Donation::KIND_MONEY,
            'date' => '2026-12-14',
            'amount_ron' => 50,
        ]);
        Donation::factory()->received()->create([
            'kind' => Donation::KIND_FOOD,
            'date' => '2026-12-15',
            'estimated_value' => 25,
        ]);
        Donation::factory()->create([
            'kind' => Donation::KIND_MONEY,
            'date' => '2026-12-14',
            'amount_ron' => 999,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertSame(50.0, $report['donations']['money']);
        $this->assertSame(25.0, $report['donations']['in_kind']);
        $this->assertSame(100.0, $report['donations']['fund_spent']);
        $this->assertSame(100.0, $report['donations']['cooked_cost_without_in_kind']);
        $this->assertSame(75.0, $report['donations']['cooked_cost_with_in_kind']);
    }

    public function test_excluded_days_do_not_affect_the_report(): void
    {
        $week = $this->week();

        $included = $this->meal($week, '2026-12-14', [
            'estimated_people' => 10,
            'confirmed_people' => 10,
            'actual_cost' => 50,
        ]);
        $this->meal($week, '2026-12-15', [
            'estimated_people' => 999,
            'confirmed_people' => 999,
            'actual_cost' => 9999,
            'exclude_from_reports' => true,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertCount(1, $report['days']);
        $this->assertSame($included->id, $report['days'][0]['id']);
        $this->assertSame(50.0, $report['summary']['total_real_cost']);
        $this->assertSame(10, $report['summary']['total_portions']);
    }

    public function test_an_administrator_can_exclude_a_day_from_the_calendar(): void
    {
        $week = $this->week();
        $meal = $this->meal($week, '2026-12-14', ['estimated_people' => 10, 'actual_cost' => 50]);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(CalendarSaptamanal::class)
            ->set('weekId', $week->id)
            ->set("excludeFromReports.{$meal->id}", true)
            ->call('saveReportExclusion', $meal->id)
            ->assertHasNoErrors();

        $this->assertTrue((bool) $meal->fresh()->exclude_from_reports);
    }

    public function test_cumulative_section_includes_a_marked_80_day_projection(): void
    {
        $week = $this->week();

        $this->meal($week, '2026-12-14', [
            'estimated_people' => 20,
            'confirmed_people' => 20,
            'actual_cost' => 100,
        ]);
        $this->meal($week, '2026-12-15', [
            'estimated_people' => 30,
            'confirmed_people' => 30,
            'actual_cost' => null,
        ]);

        $report = app(WeeklyAnalysisReportBuilder::class)->build($week);

        $this->assertSame(100.0, $report['cumulative']['total_cost']);
        // Doar ziua cu cost real intra la portii cumulate si la proiectie.
        $this->assertSame(20, $report['cumulative']['total_portions']);
        $this->assertSame(8000.0, $report['cumulative']['projected_cost']);
        $this->assertSame(1600, $report['cumulative']['projected_portions']);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(RaportSaptamana::class)
            ->set('weekId', $week->id)
            ->assertSee('ProiecÈ›ie finalÄƒ')
            ->assertSee('Necesar fond rÄƒmas');
    }

    public function test_the_day_and_calendar_forms_leave_real_cost_empty_until_it_is_entered(): void
    {
        $week = $this->week();
        $menu = Menu::factory()->create([
            'type' => 'main',
            'cost_per_portion' => 7,
            'ingredients' => [],
        ]);
        $meal = $this->meal($week, '2026-12-14', [
            'menu_id' => $menu->id,
            'estimated_people' => 20,
        ]);

        $this->assertNull($meal->fresh()->actual_cost);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(EditDailyMeal::class, ['record' => $meal->id])
            ->assertSet('data.actual_cost', null);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(CalendarSaptamanal::class)
            ->set('weekId', $week->id)
            ->assertSet("actualCosts.{$meal->id}", null);
    }

    public function test_only_an_administrator_can_open_the_report_and_its_pdf(): void
    {
        $week = $this->week();
        $url = RaportSaptamana::getUrl(panel: 'admin');
        $pdfUrl = route('weekly-analysis-reports.pdf', $week);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get($url)->assertOk();
        $this->get($pdfUrl)->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'coordinator']));
        $this->get($url)->assertForbidden();
        $this->get($pdfUrl)->assertForbidden();
    }

    public function test_an_unauthenticated_visitor_is_redirected_to_login(): void
    {
        $week = $this->week();

        $this->get(RaportSaptamana::getUrl(panel: 'admin'))->assertRedirect();
        $this->get(route('weekly-analysis-reports.pdf', $week))->assertRedirect();
    }

    public function test_the_admin_report_has_no_public_share_or_contact_controls(): void
    {
        $week = $this->week();
        $this->meal($week, '2026-12-14', ['estimated_people' => 10, 'actual_cost' => 20]);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(RaportSaptamana::class)
            ->set('weekId', $week->id)
            ->assertDontSee('Copiaza text')
            ->assertDontSee('WhatsApp')
            ->assertSee('Analiza săptămânii');
    }

    private function week(): Week
    {
        $congregation = Congregation::factory()->create([
            'type' => CongregationRole::COOKS,
        ]);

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
        $menu = Menu::factory()->create([
            'type' => 'main',
            'ingredients' => [],
            'cost_per_portion' => null,
        ]);

        return DailyMeal::factory()->for($week)->for($menu)->create(array_merge([
            'meal_date' => $date,
            'estimated_people' => 20,
            'confirmed_people' => null,
        ], $attributes));
    }
}
