<?php

namespace Tests\Feature;

use App\Filament\Pages\CosturiBuget;
use App\Filament\Pages\MeniuEchipa;
use App\Filament\Pages\RaportCongregatii;
use App\Filament\Pages\SugestiiEchipa;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\MenuSuggestion;
use App\Models\User;
use App\Models\Week;
use App\Support\CongregationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembruEchipaTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_member_role_is_valid_and_can_enter_the_panel(): void
    {
        $member = $this->member();

        $this->assertContains('team_member', User::ROLES);
        $this->assertTrue($member->isTeamMember());
        $this->assertTrue($member->canAccessPanel(\Filament\Facades\Filament::getDefaultPanel()));
    }

    public function test_team_member_sees_the_menu_page_but_no_financial_or_admin_pages(): void
    {
        $this->actingAs($this->member());

        $this->assertTrue(MeniuEchipa::canAccess());
        $this->assertFalse(SugestiiEchipa::canAccess());
        $this->assertFalse(CosturiBuget::canAccess());
        $this->assertFalse(RaportCongregatii::canAccess());
    }

    public function test_team_member_can_submit_a_suggestion_that_stays_pending(): void
    {
        $meal = $this->meal();
        $member = $this->member();

        Livewire::actingAs($member)
            ->test(MeniuEchipa::class)
            ->set('weekFilter', (string) $meal->week_id)
            ->call('startSuggestion', $meal->id)
            ->set('suggestionText', 'Mai bine o ciorbă în loc de mâncare gătită.')
            ->call('submitSuggestion')
            ->assertHasNoErrors();

        $suggestion = MenuSuggestion::query()->firstOrFail();
        $this->assertSame($member->id, $suggestion->user_id);
        $this->assertSame(MenuSuggestion::STATUS_PENDING, $suggestion->status);
    }

    public function test_empty_suggestion_is_rejected_and_the_limit_of_pending_is_enforced(): void
    {
        $meal = $this->meal();
        $member = $this->member();

        Livewire::actingAs($member)
            ->test(MeniuEchipa::class)
            ->set('weekFilter', (string) $meal->week_id)
            ->call('startSuggestion', $meal->id)
            ->set('suggestionText', '')
            ->call('submitSuggestion')
            ->assertHasErrors('suggestionText');

        for ($i = 0; $i < 10; $i++) {
            MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'sugestie '.$i]);
        }

        Livewire::actingAs($member)
            ->test(MeniuEchipa::class)
            ->set('weekFilter', (string) $meal->week_id)
            ->call('startSuggestion', $meal->id)
            ->set('suggestionText', 'a unsprezecea sugestie')
            ->call('submitSuggestion');

        $this->assertSame(10, MenuSuggestion::query()->count());
    }

    public function test_only_admin_can_accept_or_reject_and_it_does_not_change_the_meal(): void
    {
        $meal = $this->meal();
        $member = $this->member();
        $suggestion = MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'o sugestie']);
        $menuId = $meal->menu_id;

        $this->actingAs($member);
        $this->assertFalse(SugestiiEchipa::canAccess());

        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(SugestiiEchipa::class)
            ->set('resolutionNote', 'Mulțumim')
            ->call('accept', $suggestion->id);

        $suggestion->refresh();
        $this->assertSame(MenuSuggestion::STATUS_ACCEPTED, $suggestion->status);
        $this->assertSame($admin->id, $suggestion->resolved_by);
        $this->assertSame($menuId, $meal->fresh()->menu_id);
    }

    /**
     * Baza de test (SQLite) pastreaza lista veche de roluri din migrarea initiala,
     * deci rolul se seteaza doar in memorie; pe MySQL il aplica migrarea cu ENUM.
     */
    private function member(): User
    {
        $user = User::factory()->create(['role' => 'support_assistant']);
        $user->role = 'team_member';

        return $user;
    }

    private function meal(): DailyMeal
    {
        $congregation = Congregation::factory()->create(['type' => CongregationRole::COOKS]);
        $week = Week::factory()->for($congregation)->create(['week_number' => 50, 'start_date' => '2026-12-14']);
        $menu = Menu::factory()->create(['type' => 'main', 'ingredients' => [], 'cost_per_portion' => null]);

        return DailyMeal::factory()->for($week)->for($menu)->create([
            'meal_date' => '2026-12-14',
            'congregation_id' => $congregation->id,
        ]);
    }
}
