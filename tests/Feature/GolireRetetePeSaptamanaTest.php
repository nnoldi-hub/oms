<?php

namespace Tests\Feature;

use App\Filament\Pages\CalendarSaptamanal;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\EmptyWeekReminder;
use App\Services\MenuUsageInsight;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class GolireRetetePeSaptamanaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_clears_recipes_of_the_week_but_keeps_cooked_days(): void
    {
        [$week, $first, $second] = $this->weekWithTwoDays();
        $second->update(['is_cooked' => true]);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(CalendarSaptamanal::class)
            ->set('weekId', $week->id)
            ->call('clearWeekMenus');

        $first->refresh();
        $this->assertNull($first->menu_id);
        $this->assertNull($first->soup_menu_id);
        $this->assertNull($first->dessert_menu_id);
        $this->assertNotNull($second->fresh()->menu_id);
    }

    public function test_a_coordinator_cannot_clear_the_week(): void
    {
        [$week, $first] = $this->weekWithTwoDays();
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $week->congregation_id]);

        Livewire::actingAs($coordinator)
            ->test(CalendarSaptamanal::class)
            ->set('weekId', $week->id)
            ->call('clearWeekMenus')
            ->assertForbidden();

        $this->assertNotNull($first->fresh()->menu_id);
    }

    public function test_recipes_are_listed_never_cooked_first_then_oldest(): void
    {
        $never = Menu::factory()->create(['type' => 'main', 'name' => 'Zeta nefacuta', 'is_active' => true]);
        $old = Menu::factory()->create(['type' => 'main', 'name' => 'Veche', 'is_active' => true]);
        $recent = Menu::factory()->create(['type' => 'main', 'name' => 'Recenta', 'is_active' => true]);

        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['start_date' => '2026-10-05']);
        $today = CarbonImmutable::today();
        DailyMeal::factory()->for($week)->for($congregation)->create(['meal_date' => $today->subDays(40)->toDateString(), 'menu_id' => $old->id]);
        DailyMeal::factory()->for($week)->for($congregation)->create(['meal_date' => $today->subDays(3)->toDateString(), 'menu_id' => $recent->id]);

        $dates = app(MenuUsageInsight::class)->lastUsedDates();

        $this->assertArrayNotHasKey($never->id, $dates);
        $this->assertSame($today->subDays(40)->toDateString(), $dates[$old->id]);

        $admin = User::factory()->create(['role' => 'admin']);
        $options = Livewire::actingAs($admin)->test(CalendarSaptamanal::class)->instance()->menuOptions['main'];

        $this->assertSame(
            [$never->id, $old->id, $recent->id],
            $options->pluck('id')->take(3)->all(),
        );
    }

    public function test_reminder_goes_to_the_coordinator_of_the_cooking_congregation(): void
    {
        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['start_date' => CarbonImmutable::today()->toDateString()]);
        DailyMeal::factory()->for($week)->for($congregation)->create([
            'meal_date' => CarbonImmutable::today()->addDay()->toDateString(),
            'menu_id' => null, 'soup_menu_id' => null, 'dessert_menu_id' => null,
        ]);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $congregation->id]);
        $other = User::factory()->create(['role' => 'coordinator', 'congregation_id' => Congregation::factory()->create()->id]);

        $result = app(EmptyWeekReminder::class)->remind($week);

        $this->assertSame(1, $result['missing']);
        $this->assertFalse($result['fallback_to_admins']);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $coordinator->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $other->id)->count());
        $this->assertNotNull($week->fresh()->recipes_reminded_at);
    }

    public function test_reminder_falls_back_to_admins_and_is_not_repeated_too_soon(): void
    {
        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['start_date' => CarbonImmutable::today()->toDateString()]);
        DailyMeal::factory()->for($week)->for($congregation)->create([
            'meal_date' => CarbonImmutable::today()->addDay()->toDateString(),
            'menu_id' => null, 'soup_menu_id' => null, 'dessert_menu_id' => null,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $reminder = app(EmptyWeekReminder::class);

        $this->assertTrue($reminder->remind($week)['fallback_to_admins']);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $admin->id)->count());

        $this->assertSame(0, $reminder->remindDue(10, 2));
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $admin->id)->count());
    }

    /** @return array{0: Week, 1: DailyMeal, 2: DailyMeal} */
    private function weekWithTwoDays(): array
    {
        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['week_number' => 50, 'start_date' => '2026-12-14']);
        $menu = Menu::factory()->create(['type' => 'main', 'is_active' => true]);
        $soup = Menu::factory()->create(['type' => 'soup', 'is_active' => true]);

        $first = DailyMeal::factory()->for($week)->for($congregation)->create([
            'meal_date' => '2026-12-14', 'menu_id' => $menu->id, 'soup_menu_id' => $soup->id,
        ]);
        $second = DailyMeal::factory()->for($week)->for($congregation)->create([
            'meal_date' => '2026-12-15', 'menu_id' => $menu->id,
        ]);

        return [$week, $first, $second];
    }
}
