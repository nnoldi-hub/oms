<?php

namespace Tests\Feature;

use App\Filament\Pages\PlanificatorMeniuri;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\MenuPlanningIndex;
use App\Services\PlannerWeekStatus;
use App\Services\RepetitionDetector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanificatorMeniuriTest extends TestCase
{
    use RefreshDatabase;

    private function weekAt(int $offsetWeeks, int $number, ?Congregation $congregation = null): Week
    {
        $monday = CarbonImmutable::today()->startOfWeek()->addWeeks($offsetWeeks);

        return Week::factory()->for($congregation ?? Congregation::factory()->create())->create([
            'week_number' => $number,
            'start_date' => $monday->toDateString(),
        ]);
    }

    private function meal(Week $week, int $dayOffset, array $attributes = []): DailyMeal
    {
        return DailyMeal::factory()->for($week)->create(array_merge([
            'meal_date' => $week->start_date->addDays($dayOffset)->toDateString(),
            'congregation_id' => $week->congregation_id,
            'menu_id' => null,
        ], $attributes));
    }

    private function fullWeek(Week $week): void
    {
        foreach (range(0, 4) as $day) {
            $attributes = ['menu_id' => Menu::factory()->create()->id];

            if (in_array($day, [1, 3], true)) {
                $attributes['soup_menu_id'] = Menu::factory()->create(['type' => 'soup'])->id;
            }

            $this->meal($week, $day, $attributes);
        }
    }

    public function test_only_admin_and_coordinator_can_open_the_planner(): void
    {
        foreach (['admin' => true, 'coordinator' => true, 'construction' => false, 'kitchen' => false] as $role => $allowed) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->assertSame($allowed, PlanificatorMeniuri::canAccess(), $role);
        }
    }

    public function test_window_shows_eight_weeks_from_the_current_one_and_navigates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->weekAt(-1, 1);

        foreach (range(0, 9) as $i) {
            $this->weekAt($i, 10 + $i);
        }

        $component = Livewire::actingAs($admin)->test(PlanificatorMeniuri::class);

        $this->assertCount(8, $component->instance()->cards);
        $this->assertSame(10, $component->instance()->cards[0]['week_number']);
        $this->assertTrue($component->instance()->canGoBack);
        $this->assertTrue($component->instance()->canGoForward);

        $component->call('nextWindow');
        $this->assertCount(2, $component->instance()->cards);
        $this->assertFalse($component->instance()->canGoForward);

        $component->call('previousWindow')->call('previousWindow');
        $this->assertSame(1, $component->instance()->cards[0]['week_number']);
        $this->assertFalse($component->instance()->canGoBack);
    }

    public function test_week_status_complete_partial_and_empty(): void
    {
        $complete = $this->weekAt(0, 20);
        $this->fullWeek($complete);

        $partial = $this->weekAt(1, 21);
        $this->meal($partial, 0, ['menu_id' => Menu::factory()->create()->id]);
        $this->meal($partial, 1);

        $empty = $this->weekAt(2, 22);
        $this->meal($empty, 0);

        $service = app(PlannerWeekStatus::class);

        $completeSummary = $service->summarize($complete->load('dailyMeals'));
        $this->assertSame(PlannerWeekStatus::COMPLETE, $completeSummary['status']);
        $this->assertSame(100, $completeSummary['percent']);
        $this->assertSame(0, $completeSummary['unplanned_days']);

        $partialSummary = $service->summarize($partial->load('dailyMeals'));
        $this->assertSame(PlannerWeekStatus::PARTIAL, $partialSummary['status']);
        $this->assertSame(1, $partialSummary['planned_days']);
        $this->assertSame(1, $partialSummary['unplanned_days']);

        $this->assertSame(PlannerWeekStatus::EMPTY, $service->summarize($empty->load('dailyMeals'))['status']);
    }

    public function test_free_days_are_not_counted_and_cooked_weeks_are_finished(): void
    {
        $week = $this->weekAt(0, 30);
        $this->meal($week, 0, ['menu_id' => Menu::factory()->create()->id, 'is_cooked' => true]);
        $this->meal($week, 1, ['is_free_day' => true]);

        $summary = app(PlannerWeekStatus::class)->summarize($week->load('dailyMeals'));

        $this->assertSame(1, $summary['working_days']);
        $this->assertSame(PlannerWeekStatus::FINISHED, $summary['status']);
    }

    public function test_index_gives_last_served_color_score_and_future_count(): void
    {
        $menu = Menu::factory()->create();
        $week = $this->weekAt(0, 40);
        $earlier = $this->meal($week, 0, ['menu_id' => $menu->id, 'meal_date' => CarbonImmutable::today()->subDays(10)->toDateString()]);
        $target = $this->meal($week, 1, ['menu_id' => $menu->id, 'meal_date' => CarbonImmutable::today()->addDays(1)->toDateString()]);
        $this->meal($week, 2, ['menu_id' => $menu->id, 'meal_date' => CarbonImmutable::today()->addDays(20)->toDateString()]);

        $index = new MenuPlanningIndex;
        $stats = $index->stats($menu->id, $target->meal_date->toDateString(), $target->id);

        $this->assertSame(11, $stats['days_ago']);
        $this->assertSame('red', $stats['color']);
        $this->assertSame(1, $stats['future']);
        $this->assertSame(2, $stats['total']);
        $this->assertSame(MenuPlanningIndex::scoreFor(11, 1), $stats['score']);

        $never = $index->stats(Menu::factory()->create()->id, CarbonImmutable::today()->toDateString());
        $this->assertSame('green', $never['color']);
        $this->assertSame(100, $never['score']);
        $this->assertNotNull($earlier);
    }

    public function test_color_thresholds_follow_30_and_14_days(): void
    {
        $this->assertSame('green', MenuPlanningIndex::colorFor(null));
        $this->assertSame('green', MenuPlanningIndex::colorFor(31));
        $this->assertSame('yellow', MenuPlanningIndex::colorFor(30));
        $this->assertSame('yellow', MenuPlanningIndex::colorFor(14));
        $this->assertSame('red', MenuPlanningIndex::colorFor(13));
    }

    public function test_cooked_day_counts_the_actual_dish_not_the_planned_one(): void
    {
        $planned = Menu::factory()->create();
        $actual = Menu::factory()->create();
        $week = $this->weekAt(-2, 41);
        $this->meal($week, 0, ['menu_id' => $planned->id, 'is_cooked' => true, 'actual_menu_id' => $actual->id]);

        $index = new MenuPlanningIndex;

        $this->assertCount(0, $index->usagesOf($planned->id));
        $this->assertCount(1, $index->usagesOf($actual->id));
    }

    public function test_repetition_is_detected_between_weeks_within_ten_days(): void
    {
        $menu = Menu::factory()->create(['name' => 'Tocanita de cartofi']);
        $first = $this->weekAt(0, 50);
        $second = $this->weekAt(1, 51);
        $this->meal($first, 4, ['menu_id' => $menu->id]);
        $this->meal($second, 1, ['menu_id' => $menu->id]);

        $weeks = Week::query()->with(['dailyMeals.menu', 'dailyMeals.soupMenu'])->orderBy('start_date')->get();
        $result = app(RepetitionDetector::class)->detect($weeks);

        $messages = collect($result['all'])->pluck('message')->implode(' | ');
        $this->assertStringContainsString('Tocanita de cartofi apare și pe', $messages);
        $this->assertStringContainsString('(săpt. 51)', $messages);
    }

    public function test_same_soup_twice_in_a_week_is_flagged(): void
    {
        $soup = Menu::factory()->create(['name' => 'Ciorba de perisoare', 'type' => 'soup']);
        $week = $this->weekAt(0, 52);
        $this->meal($week, 1, ['soup_menu_id' => $soup->id]);
        $this->meal($week, 3, ['soup_menu_id' => $soup->id]);

        $weeks = Week::query()->with(['dailyMeals.menu', 'dailyMeals.soupMenu'])->get();
        $messages = collect(app(RepetitionDetector::class)->detect($weeks)['all'])->pluck('message')->implode(' | ');

        $this->assertStringContainsString('Ciorba de perisoare este programată de 2 ori în aceeași săptămână', $messages);
    }

    public function test_expanding_a_card_shows_the_days_inline_and_a_coordinator_can_view(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $menu = Menu::factory()->create(['name' => 'Musaca de vinete']);
        $week = $this->weekAt(0, 33);
        $this->meal($week, 0, ['menu_id' => $menu->id]);

        $component = Livewire::actingAs($coordinator)->test(PlanificatorMeniuri::class)
            ->assertDontSee('nefolosită până acum')
            ->call('toggleWeek', $week->id)
            ->assertSee('Musaca de vinete')
            ->assertSee('nefolosită până acum');

        $component->call('toggleWeek', $week->id)->assertDontSee('nefolosită până acum');
    }

    public function test_summary_counts_weeks_unplanned_days_and_frequent_recipes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->fullWeek($this->weekAt(0, 60));
        $this->meal($this->weekAt(1, 61), 0);

        $summary = Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)->instance()->summary;

        $this->assertSame(2, $summary['weeks']);
        $this->assertSame(1, $summary['complete']);
        $this->assertSame(1, $summary['empty']);
        $this->assertSame(1, $summary['unplanned_days']);
        $this->assertGreaterThan(0, $summary['recipes_used']);
        $this->assertNotNull($summary['diversity']);
    }
    public function test_soups_may_be_placed_on_any_days(): void
    {
        $week = $this->weekAt(1, 80);

        foreach (range(0, 4) as $day) {
            $attributes = ['menu_id' => Menu::factory()->create()->id];

            if (in_array($day, [2, 4], true)) {
                $attributes['soup_menu_id'] = Menu::factory()->create(['type' => 'soup'])->id;
            }

            $this->meal($week, $day, $attributes);
        }

        $summary = app(PlannerWeekStatus::class)->summarize($week->fresh('dailyMeals'));

        $this->assertSame(PlannerWeekStatus::COMPLETE, $summary['status']);
        $this->assertSame(5, $summary['planned_days']);
        $this->assertSame(100, $summary['percent']);
    }

    public function test_missing_soup_is_requested_on_a_default_day_without_soup(): void
    {
        $week = $this->weekAt(1, 81);
        $meals = [];

        foreach (range(0, 4) as $day) {
            $attributes = ['menu_id' => Menu::factory()->create()->id];

            if ($day === 1) {
                $attributes['soup_menu_id'] = Menu::factory()->create(['type' => 'soup'])->id;
            }

            $meals[$day] = $this->meal($week, $day, $attributes);
        }

        $summary = app(PlannerWeekStatus::class)->summarize($week->fresh('dailyMeals'));

        $this->assertSame(PlannerWeekStatus::PARTIAL, $summary['status']);
        $this->assertSame(4, $summary['planned_days']);
        $this->assertTrue($summary['days'][$meals[3]->id]['needs_soup']);
        $this->assertFalse($summary['days'][$meals[0]->id]['needs_soup']);
        $this->assertFalse($summary['days'][$meals[1]->id]['needs_soup']);
    }
}
