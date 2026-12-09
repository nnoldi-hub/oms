<?php

namespace Tests\Feature;

use App\Filament\Pages\PlanificatorMeniuri;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\MealChangeLog;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanificatorEditareTest extends TestCase
{
    use RefreshDatabase;

    private function week(Congregation $congregation, int $number = 70): Week
    {
        return Week::factory()->for($congregation)->create([
            'week_number' => $number,
            'start_date' => CarbonImmutable::today()->startOfWeek()->addWeeks(1)->toDateString(),
        ]);
    }

    private function meal(Week $week, int $day, Congregation $congregation, array $attributes = []): DailyMeal
    {
        return DailyMeal::factory()->for($week)->create(array_merge([
            'meal_date' => $week->start_date->addDays($day)->toDateString(),
            'congregation_id' => $congregation->id,
            'menu_id' => null,
        ], $attributes));
    }

    public function test_admin_saves_dishes_and_notes_inline_without_a_change_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $meal = $this->meal($week, 0, $congregation);
        $main = Menu::factory()->create();
        $soup = Menu::factory()->create(['type' => 'soup']);
        $dessert = Menu::factory()->create(['type' => 'dessert']);

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->set("draft.{$meal->id}.menu_id", $main->id)
            ->set("draft.{$meal->id}.soup_menu_id", $soup->id)
            ->set("draft.{$meal->id}.dessert_menu_id", $dessert->id)
            ->set("draft.{$meal->id}.notes", '  Fără usturoi  ')
            ->call('saveWeek');

        $meal->refresh();
        $this->assertSame($main->id, $meal->menu_id);
        $this->assertSame($soup->id, $meal->soup_menu_id);
        $this->assertSame($dessert->id, $meal->dessert_menu_id);
        $this->assertSame('Fără usturoi', $meal->notes);
        $this->assertSame(0, MealChangeLog::query()->count());
    }

    public function test_a_coordinator_edits_only_the_days_of_their_own_congregation_and_the_change_is_logged(): void
    {
        $own = Congregation::factory()->create();
        $other = Congregation::factory()->create();
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $own->id]);
        User::factory()->create(['role' => 'admin']);

        $week = $this->week($own);
        $oldMain = Menu::factory()->create();
        $newMain = Menu::factory()->create();
        $ownDay = $this->meal($week, 0, $own, ['menu_id' => $oldMain->id]);
        $foreignDay = $this->meal($week, 1, $other, ['menu_id' => $oldMain->id]);

        Livewire::actingAs($coordinator)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->set("draft.{$ownDay->id}.menu_id", $newMain->id)
            ->set("draft.{$foreignDay->id}.menu_id", $newMain->id)
            ->call('saveWeek');

        $this->assertSame($newMain->id, $ownDay->fresh()->menu_id);
        $this->assertSame($oldMain->id, $foreignDay->fresh()->menu_id);
        $this->assertSame(1, MealChangeLog::query()->where('daily_meal_id', $ownDay->id)->count());
    }

    public function test_a_coordinator_cannot_edit_a_foreign_day_even_with_a_forged_draft(): void
    {
        $own = Congregation::factory()->create();
        $other = Congregation::factory()->create();
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $own->id]);

        $week = $this->week($other);
        $foreignDay = $this->meal($week, 0, $other);
        $main = Menu::factory()->create();

        $component = Livewire::actingAs($coordinator)->test(PlanificatorMeniuri::class)->call('toggleWeek', $week->id);
        $component->set("draft.{$foreignDay->id}.menu_id", $main->id)->call('saveWeek');

        $this->assertNull($foreignDay->fresh()->menu_id);
    }

    public function test_cooked_and_free_days_are_not_changed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $cooked = $this->meal($week, 0, $congregation, ['is_cooked' => true]);
        $free = $this->meal($week, 1, $congregation, ['is_free_day' => true]);
        $main = Menu::factory()->create();

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->set("draft.{$cooked->id}.menu_id", $main->id)
            ->set("draft.{$free->id}.menu_id", $main->id)
            ->call('saveWeek');

        $this->assertNull($cooked->fresh()->menu_id);
        $this->assertNull($free->fresh()->menu_id);
    }

    public function test_a_day_changed_by_someone_else_in_the_meantime_is_not_overwritten(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $meal = $this->meal($week, 0, $congregation);
        $main = Menu::factory()->create();

        $component = Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)->call('toggleWeek', $week->id);

        DailyMeal::query()->whereKey($meal->id)->update(['notes' => 'Scris de altcineva', 'updated_at' => now()->addMinutes(5)]);

        $component->set("draft.{$meal->id}.menu_id", $main->id)->call('saveWeek');

        $meal->refresh();
        $this->assertNull($meal->menu_id);
        $this->assertSame('Scris de altcineva', $meal->notes);
    }

    public function test_a_dish_of_the_wrong_type_is_rejected_without_a_crash(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $meal = $this->meal($week, 0, $congregation);
        $soup = Menu::factory()->create(['type' => 'soup']);

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->set("draft.{$meal->id}.menu_id", $soup->id)
            ->call('saveWeek')
            ->assertOk();

        $this->assertNull($meal->fresh()->menu_id);
    }

    public function test_editable_days_show_selects_with_the_least_recently_used_recipes_first(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $this->meal($week, 0, $congregation);
        $used = Menu::factory()->create(['name' => 'Aaa folosita']);
        $unused = Menu::factory()->create(['name' => 'Zzz nefolosita']);
        $pastWeek = Week::factory()->for($congregation)->create([
            'week_number' => 71,
            'start_date' => CarbonImmutable::today()->startOfWeek()->subWeek()->toDateString(),
        ]);
        $this->meal($pastWeek, 0, $congregation, [
            'meal_date' => CarbonImmutable::today()->subDays(3)->toDateString(),
            'menu_id' => $used->id,
        ]);

        $component = Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)->call('toggleWeek', $week->id);
        $labels = collect($component->instance()->menuCatalog['options']['main'])->pluck('label')->all();

        $this->assertStringStartsWith('Zzz nefolosita', $labels[0]);
        $this->assertStringContainsString('acum 3 zile', end($labels));
        $component->assertSee('Salvează săptămâna');
    }
    public function test_menu_can_be_confirmed_and_unconfirmed_from_the_planner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $main = Menu::factory()->create();
        $meal = $this->meal($week, 0, $congregation, ['menu_id' => $main->id]);

        $component = Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->call('toggleVerified', $meal->id);

        $meal->refresh();
        $this->assertNotNull($meal->menu_verified_at);
        $this->assertSame($admin->id, $meal->menu_verified_by);
        $component->assertSee('Meniu confirmat')->assertSee('Anulează confirmarea');

        $component->call('toggleVerified', $meal->id);
        $this->assertNull($meal->fresh()->menu_verified_at);
    }

    public function test_confirmation_is_dropped_when_a_dish_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $old = Menu::factory()->create();
        $new = Menu::factory()->create();
        $meal = $this->meal($week, 0, $congregation, ['menu_id' => $old->id]);

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->call('toggleVerified', $meal->id)
            ->set("draft.{$meal->id}.menu_id", $new->id)
            ->call('toggleVerified', $meal->id);

        $this->assertNotNull($meal->fresh()->menu_verified_at, 'cu modificari nesalvate, bifa nu se schimba');

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->set("draft.{$meal->id}.menu_id", $new->id)
            ->call('saveWeek');

        $meal->refresh();
        $this->assertSame($new->id, $meal->menu_id);
        $this->assertNull($meal->menu_verified_at);
    }

    public function test_cannot_confirm_without_main_dish_or_on_foreign_days(): void
    {
        $congregation = Congregation::factory()->create();
        $week = $this->week($congregation);
        $empty = $this->meal($week, 0, $congregation);
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->call('toggleVerified', $empty->id);

        $this->assertNull($empty->fresh()->menu_verified_at);

        $other = Congregation::factory()->create();
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $other->id]);
        $main = Menu::factory()->create();
        $foreign = $this->meal($week, 1, $congregation, ['menu_id' => $main->id]);

        Livewire::actingAs($coordinator)->test(PlanificatorMeniuri::class)
            ->call('toggleWeek', $week->id)
            ->call('toggleVerified', $foreign->id)
            ->assertForbidden();

        $this->assertNull($foreign->fresh()->menu_verified_at);
    }
}
