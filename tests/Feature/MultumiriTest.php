<?php

namespace Tests\Feature;

use App\Filament\Pages\Multumiri;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\SnackReminderGroup;
use App\Models\User;
use App\Models\Week;
use App\Models\WeeklyThankYouMessage;
use App\Support\CongregationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultumiriTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_thank_you_messages_are_generated_saved_and_sent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $meal, 'cooks' => $cooks, 'snacker' => $snacker] = $this->weekWithRecipients();

        $this->actingAs($admin);

        Livewire::test(Multumiri::class)
            ->set('weekFilter', (string) $week->id)
            ->assertSee('Bucuresti Est')
            ->assertSee('Congregatia Gustari')
            ->assertSee('meniu: Pilaf')
            ->assertSee('Congregațiile care au susținut gustările: Congregatia Gustari.')
            ->assertSee('https://wa.me/0712000002?text=', false)
            ->set('cooksMessage', 'Mulțumiri gătitori editate')
            ->set('snacksMessage', 'Mulțumiri gustări editate')
            ->call('save')
            ->assertHasNoErrors()
            ->call('markSent', 'cooks')
            ->assertHasNoErrors()
            ->assertSee('Mulțumiri gătitori editate')
            ->assertSee('Trimis');

        $record = WeeklyThankYouMessage::query()->where('week_id', $week->id)->firstOrFail();

        $this->assertSame('Mulțumiri gătitori editate', $record->cooks_message);
        $this->assertSame('Mulțumiri gustări editate', $record->snacks_message);
        $this->assertSame($admin->id, $record->created_by);
        $this->assertNotNull($record->cooks_sent_at);
        $this->assertNull($record->snacks_sent_at);
    }

    public function test_support_assistant_can_open_the_page_but_coordinator_cannot(): void
    {
        ['week' => $week, 'cooks' => $cooks] = $this->weekWithRecipients();
        $url = Multumiri::getUrl(panel: 'admin');

        $this->actingAs(User::factory()->create(['role' => 'support_assistant']))->get($url)->assertOk();

        $this->actingAs(User::factory()->create([
            'role' => 'coordinator',
            'congregation_id' => $cooks->id,
        ]));

        $this->assertFalse(Multumiri::canAccess());
        $this->get($url)->assertForbidden();
    }

    /** @return array{week: Week, meal: DailyMeal, cooks: Congregation, snacker: Congregation} */
    private function weekWithRecipients(): array
    {
        $cooks = Congregation::factory()->create([
            'name' => 'Bucuresti Est',
            'type' => CongregationRole::COOKS,
            'assistant_phone' => '0712000001',
        ]);
        $week = Week::factory()->for($cooks)->create([
            'week_number' => 12,
            'start_date' => '2026-12-14',
        ]);
        $menu = Menu::factory()->create(['name' => 'Pilaf']);
        $meal = DailyMeal::factory()->for($week)->for($cooks)->for($menu)->create([
            'meal_date' => '2026-12-14',
        ]);
        $snacker = Congregation::factory()->create([
            'name' => 'Congregatia Gustari',
            'type' => CongregationRole::CONTRIBUTES,
            'assistant_phone' => '0712000002',
        ]);
        $meal->syncContributingCongregations([(int) $snacker->id]);

        $group = SnackReminderGroup::query()->create([
            'daily_meal_id' => $meal->id,
            'name' => 'Grup gustări',
            'message' => 'Mesaj gustări',
            'created_by' => User::factory()->create(['role' => 'admin'])->id,
        ]);
        $group->syncCongregations([(int) $snacker->id]);

        return [
            'week' => $week,
            'meal' => $meal,
            'cooks' => $cooks,
            'snacker' => $snacker,
        ];
    }
}
