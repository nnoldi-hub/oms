<?php

namespace Tests\Feature;

use App\Filament\Pages\MeniuEchipa;
use App\Filament\Pages\SugestiiEchipa;
use App\Filament\Widgets\SugestiiInAsteptare;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\MenuSuggestion;
use App\Models\User;
use App\Models\Week;
use App\Services\SuggestionNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SugestiiRaspunsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_suggestion_notifies_the_responsible_coordinator_and_admins_only(): void
    {
        [$meal, $coordinator] = $this->mealWithCoordinator();
        $otherCoordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => Congregation::factory()->create()->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = $this->member();

        Livewire::actingAs($member)
            ->test(MeniuEchipa::class)
            ->set('weekFilter', (string) $meal->week_id)
            ->call('startSuggestion', $meal->id)
            ->set('suggestionText', 'Poate o garnitură la tocăniță?')
            ->call('submitSuggestion')
            ->assertHasNoErrors();

        $this->assertSame(1, $this->notificationsFor($coordinator));
        $this->assertSame(1, $this->notificationsFor($admin));
        $this->assertSame(0, $this->notificationsFor($otherCoordinator));
        $this->assertSame(0, $this->notificationsFor($member));
    }

    public function test_the_coordinator_sees_and_answers_only_suggestions_of_their_congregation(): void
    {
        [$meal, $coordinator] = $this->mealWithCoordinator();
        [$otherMeal] = $this->mealWithCoordinator('2026-12-15');
        $member = $this->member();
        $mine = MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'a mea']);
        $theirs = MenuSuggestion::create(['daily_meal_id' => $otherMeal->id, 'user_id' => $member->id, 'body' => 'a altora']);

        $this->actingAs($coordinator);
        $this->assertTrue(SugestiiEchipa::canAccess());

        $component = Livewire::actingAs($coordinator)->test(SugestiiEchipa::class);
        $this->assertSame([$mine->id], $component->instance()->suggestions->pluck('id')->all());

        $component->call('accept', $mine->id);
        $this->assertSame(MenuSuggestion::STATUS_ACCEPTED, $mine->fresh()->status);
        $this->assertSame($coordinator->id, $mine->fresh()->resolved_by);

        Livewire::actingAs($coordinator)->test(SugestiiEchipa::class)->call('reject', $theirs->id)->assertForbidden();
        $this->assertSame(MenuSuggestion::STATUS_PENDING, $theirs->fresh()->status);
    }

    public function test_answering_notifies_the_author(): void
    {
        [$meal] = $this->mealWithCoordinator();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = $this->member();
        $suggestion = MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'o idee']);

        Livewire::actingAs($admin)->test(SugestiiEchipa::class)->set('resolutionNote', 'Facem așa')->call('accept', $suggestion->id);

        $this->assertSame(1, $this->notificationsFor($member));
    }

    public function test_overdue_suggestions_are_reminded_once_a_day(): void
    {
        [$meal, $coordinator] = $this->mealWithCoordinator();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = $this->member();
        $old = MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'veche']);
        $old->forceFill(['created_at' => now()->subDays(2)])->save();
        MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'noua']);

        $notifier = app(SuggestionNotifier::class);

        $this->assertSame(1, $notifier->remindOverdue(24));
        $this->assertSame(1, $this->notificationsFor($coordinator));
        $this->assertSame(1, $this->notificationsFor($admin));
        $this->assertSame(0, $notifier->remindOverdue(24));
    }

    public function test_the_dashboard_widget_shows_only_when_there_is_something_pending_for_the_user(): void
    {
        [$meal, $coordinator] = $this->mealWithCoordinator();
        $otherCoordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => Congregation::factory()->create()->id]);
        $member = $this->member();

        $this->actingAs($coordinator);
        $this->assertFalse(SugestiiInAsteptare::canView());

        MenuSuggestion::create(['daily_meal_id' => $meal->id, 'user_id' => $member->id, 'body' => 'o idee']);

        $this->assertTrue(SugestiiInAsteptare::canView());

        $this->actingAs($otherCoordinator);
        $this->assertFalse(SugestiiInAsteptare::canView());

        $this->actingAs($member);
        $this->assertFalse(SugestiiInAsteptare::canView());
    }

    private function notificationsFor(User $user): int
    {
        return DB::table('notifications')->where('notifiable_id', $user->id)->count();
    }

    /** Rolul se seteaza doar in memorie: baza de test SQLite pastreaza lista veche de roluri. */
    private function member(): User
    {
        $user = User::factory()->create(['role' => 'support_assistant']);
        $user->role = 'team_member';

        return $user;
    }

    /** @return array{0: DailyMeal, 1: User} */
    private function mealWithCoordinator(string $date = '2026-12-14'): array
    {
        // meal_date este unica in tabela, deci fiecare zi are data ei.
        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['start_date' => $date]);
        $meal = DailyMeal::factory()->for($week)->for($congregation)->for(Menu::factory())->create([
            'meal_date' => $date,
            'congregation_id' => $congregation->id,
        ]);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'congregation_id' => $congregation->id]);

        return [$meal, $coordinator];
    }
}
