<?php

namespace Tests\Feature;

use App\Filament\Pages\CalendarSaptamanal;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\User;
use App\Models\Week;
use App\Services\SnackReminderMessageBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarSaptamanaInCursTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_calendar_opens_on_the_current_week_and_hides_past_weeks(): void
    {
        $congregation = Congregation::factory()->create();
        $monday = CarbonImmutable::today()->startOfWeek();
        $past = Week::factory()->for($congregation)->create(['week_number' => 1, 'start_date' => $monday->subWeeks(3)->toDateString()]);
        $current = Week::factory()->for($congregation)->create(['week_number' => 2, 'start_date' => $monday->toDateString()]);
        $future = Week::factory()->for($congregation)->create(['week_number' => 3, 'start_date' => $monday->addWeek()->toDateString()]);
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)->test(CalendarSaptamanal::class);

        $this->assertSame($current->id, $component->get('weekId'));
        $this->assertSame([$current->id, $future->id], $component->instance()->visibleWeeks->pluck('id')->all());

        $component->set('showPastWeeks', true);
        $this->assertSame([$past->id, $current->id, $future->id], $component->instance()->visibleWeeks->pluck('id')->all());
    }

    public function test_the_default_snack_message_is_the_clarification_and_the_invitation_stays_available(): void
    {
        $congregation = Congregation::factory()->create();
        $week = Week::factory()->for($congregation)->create(['start_date' => '2026-12-14']);
        $meal = DailyMeal::factory()->for($week)->for($congregation)->for(Menu::factory())->create(['meal_date' => '2026-12-14']);
        $builder = app(SnackReminderMessageBuilder::class);

        $message = $builder->build($meal);

        $this->assertStringStartsWith('Bună, dragi frați.', $message);
        $this->assertStringContainsString('lista transmisă anterior era orientativă', $message);
        $this->assertStringContainsString('Adu ce dorești', $message);
        $this->assertStringNotContainsString('Sărate:', $message);

        $this->assertStringContainsString('Sărate:', $builder->buildInvitation($meal));
    }
}
