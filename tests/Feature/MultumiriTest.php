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
use App\Services\ThankYouMessageBuilder;
use App\Support\CongregationRole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultumiriTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_and_estimated_sources_are_shown_with_a_warning_when_a_day_is_estimated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $monday, 'menu' => $menu, 'cooks' => $cooks] = $this->weekWithRecipients();

        $monday->update(['estimated_people' => 40, 'confirmed_people' => 41]);

        $tuesday = DailyMeal::factory()->for($week)->for($cooks)->for($menu)->create([
            'meal_date' => '2026-12-15',
            'estimated_people' => 35,
            'confirmed_people' => null,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id)
            ->assertSee('real</span>', false)
            ->assertSee('estimat</span>', false)
            ->assertSee('Unele zile nu au numar real')
            ->assertSet("dateRows.{$monday->id}.actual", '41')
            ->assertSet("dateRows.{$tuesday->id}.actual", null);
    }

    public function test_the_message_uses_the_real_numbers_total_and_day_count(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $monday, 'menu' => $menu, 'cooks' => $cooks] = $this->weekWithRecipients();

        $tuesday = DailyMeal::factory()->for($week)->for($cooks)->for($menu)->create([
            'meal_date' => '2026-12-15',
            'estimated_people' => 30,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id);

        $component->set("dateRows.{$monday->id}.actual", '41');
        $component->set("dateRows.{$tuesday->id}.actual", '39');

        $message = $component->get('cooksMessage');

        $this->assertStringContainsString('• Luni – 41 persoane', $message);
        $this->assertStringContainsString('• Marți – 39 persoane', $message);
        $this->assertStringContainsString('Total: 80 persoane servite în 2 zile.', $message);
        $this->assertStringContainsString('cumpărături, pregătirea hranei și livrarea mesei la ora 12:00', $message);
        $this->assertStringNotContainsString('Eu sunt', $message);
    }

    public function test_the_cooks_message_follows_the_exact_template(): void
    {
        $cooks = Congregation::factory()->create(['type' => CongregationRole::COOKS]);
        $week = Week::factory()->for($cooks)->create([
            'week_number' => 48,
            'start_date' => '2026-11-30',
        ]);
        $menu = Menu::factory()->create();

        foreach ([6, 45, 40, 28, 30] as $index => $number) {
            DailyMeal::factory()->for($week)->for($cooks)->for($menu)->create([
                'meal_date' => CarbonImmutable::parse('2026-11-30')->addDays($index)->toDateString(),
                'estimated_people' => $number,
                'confirmed_people' => $number,
            ]);
        }

        $expected = <<<'TXT'
        Bună, frați dragi!

        Vă mulțumim din inimă pentru ajutorul din perioada 30 noiembrie – 4 decembrie. Timpul, energia și eforturile voastre pentru cumpărături, pregătirea hranei și livrarea mesei la ora 12:00 au contribuit la buna desfășurare a activității de pe șantier și au fost foarte apreciate de toți cei implicați.

        În această săptămână au fost servite:
        • Luni – 6 persoane
        • Marți – 45 persoane
        • Miercuri – 40 persoane
        • Joi – 28 persoane
        • Vineri – 30 persoane
        Total: 149 persoane servite în 5 zile.

        Dincolo de aceste cifre, fiecare masă pregătită a fost o expresie a iubirii, a generozității și a spiritului de colaborare creștină. Sprijinul vostru le-a permis fraților să se concentreze asupra lucrării de pe șantier, având siguranța că sunt susținuți și îngrijiți.

        Fiecare gest a contat și a fost prețuit.

        Cu multă apreciere,
        frații voștri dragi și bine hrăniți
        TXT;

        $message = app(ThankYouMessageBuilder::class)->cooksMessage(
            $week,
            $week->dailyMeals()->orderBy('meal_date')->get(),
            [],
        );

        $this->assertSame($expected, $message);
    }

    public function test_estimated_days_are_written_with_aproximativ(): void
    {
        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $meal->update([
            'estimated_people' => 35,
            'confirmed_people' => null,
        ]);

        $message = app(ThankYouMessageBuilder::class)->cooksMessage($week, collect([$meal]), []);

        $this->assertStringContainsString('• Luni – aproximativ 35 persoane', $message);
    }

    public function test_the_cooks_message_has_no_sender_or_adaptation_sentence(): void
    {
        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $meal->update(['estimated_people' => 40, 'confirmed_people' => 41]);

        $message = app(ThankYouMessageBuilder::class)->cooksMessage($week, collect([$meal]), []);

        $this->assertStringNotContainsString('Eu sunt', $message);
        $this->assertStringNotContainsString('Noldi', $message);
        $this->assertStringNotContainsString('București Est', $message);
        $this->assertStringNotContainsString('Vă mulțumim că v-ați adaptat', $message);
        $this->assertStringNotContainsString('Mulțumim pentru implicare', $message);
    }

    public function test_day_notes_are_included_only_when_the_checkbox_is_enabled(): void
    {
        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $meal->update([
            'estimated_people' => 40,
            'confirmed_people' => 40,
            'thanks_note' => 'Nota zilei de luni.',
        ]);

        $builder = app(ThankYouMessageBuilder::class);

        $withoutNotes = $builder->cooksMessage($week, collect([$meal]), []);
        $withNotes = $builder->cooksMessage($week, collect([$meal]), ['include_notes' => true]);

        $this->assertStringNotContainsString('Nota zilei de luni.', $withoutNotes);
        $this->assertStringNotContainsString('Note din zile:', $withNotes);
        $this->assertStringContainsString('Luni: Nota zilei de luni.', $withNotes);
        $this->assertStringContainsString('Dincolo de aceste cifre', $withNotes);
        $this->assertLessThan(
            strpos($withNotes, 'Fiecare gest a contat și a fost prețuit.'),
            strpos($withNotes, 'Luni: Nota zilei de luni.'),
        );
    }

    public function test_the_short_tone_keeps_only_the_opening_the_total_and_the_signature(): void
    {
        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $meal->update([
            'estimated_people' => 40,
            'confirmed_people' => 41,
        ]);

        $message = app(ThankYouMessageBuilder::class)->cooksMessage($week, collect([$meal]), [
            'tone' => ThankYouMessageBuilder::TONE_SHORT,
        ]);

        $expected = <<<'TXT'
        Bună, frați dragi!

        Vă mulțumim din inimă pentru ajutorul din perioada 14 decembrie – 18 decembrie. Timpul, energia și eforturile voastre pentru cumpărături, pregătirea hranei și livrarea mesei la ora 12:00 au contribuit la buna desfășurare a activității de pe șantier și au fost foarte apreciate de toți cei implicați.

        Total: 41 persoane servite în 1 zi.

        Cu multă apreciere,
        frații voștri dragi și bine hrăniți
        TXT;

        $this->assertSame($expected, $message);
        $this->assertStringNotContainsString('Dincolo de aceste cifre', $message);
        $this->assertStringNotContainsString('•', $message);
    }

    public function test_the_real_number_must_be_a_non_negative_integer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $component = Livewire::actingAs($admin)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id);

        $component
            ->set("dateRows.{$meal->id}.actual", '-2')
            ->assertHasErrors("dateRows.{$meal->id}.actual");

        $this->assertNull($meal->fresh()->confirmed_people);
    }

    public function test_only_an_admin_or_the_coordinator_of_the_day_can_edit_real_data(): void
    {
        ['week' => $week, 'meal' => $meal, 'cooks' => $cooks] = $this->weekWithRecipients();

        $meal->update(['estimated_people' => 40, 'confirmed_people' => null]);

        $admin = User::factory()->create(['role' => 'admin']);
        $coordinator = User::factory()->create([
            'role' => 'coordinator',
            'congregation_id' => $cooks->id,
        ]);
        $supportAssistant = User::factory()->create(['role' => 'support_assistant']);

        $adminComponent = Livewire::actingAs($admin)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id);
        $this->assertTrue($adminComponent->instance()->canEditMeal($meal));

        $coordinatorComponent = Livewire::actingAs($coordinator)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id);
        $this->assertTrue($coordinatorComponent->instance()->canEditMeal($meal));

        $supportComponent = Livewire::actingAs($supportAssistant)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id);
        $this->assertFalse($supportComponent->instance()->canEditMeal($meal));

        $supportComponent->set("dateRows.{$meal->id}.actual", '99');
        $this->assertNull($meal->fresh()->confirmed_people);

        $this->actingAs($coordinator);
        $coordinatorComponent->set("dateRows.{$meal->id}.actual", '42');
        $this->assertSame(42, $meal->fresh()->confirmed_people);
    }

    public function test_snack_messages_are_per_congregation_and_use_only_their_own_real_total(): void
    {
        $cooks = Congregation::factory()->create([
            'name' => 'Bucuresti Est',
            'type' => CongregationRole::COOKS,
        ]);
        $week = Week::factory()->for($cooks)->create([
            'week_number' => 12,
            'start_date' => '2026-12-14',
        ]);

        $monday = DailyMeal::factory()->for($week)->for($cooks)->create([
            'meal_date' => '2026-12-14',
            'estimated_people' => 50,
            'confirmed_people' => 50,
        ]);
        $tuesday = DailyMeal::factory()->for($week)->for($cooks)->create([
            'meal_date' => '2026-12-15',
            'estimated_people' => 30,
            'confirmed_people' => 30,
        ]);

        $snacker = Congregation::factory()->create([
            'name' => 'Gustari Sud',
            'type' => CongregationRole::CONTRIBUTES,
        ]);

        $message = app(ThankYouMessageBuilder::class)->snacksMessage($week, $snacker, collect([$monday]), []);

        $this->assertStringContainsString('50 persoane (număr real)', $message);
        $this->assertStringNotContainsString('30 persoane', $message);
        $this->assertStringNotContainsString('Bucuresti Est', $message);
    }

    public function test_snack_messages_do_not_show_a_total_without_a_real_number(): void
    {
        $cooks = Congregation::factory()->create([
            'name' => 'Bucuresti Est',
            'type' => CongregationRole::COOKS,
        ]);
        $week = Week::factory()->for($cooks)->create([
            'week_number' => 12,
            'start_date' => '2026-12-14',
        ]);
        $meal = DailyMeal::factory()->for($week)->for($cooks)->create([
            'meal_date' => '2026-12-14',
            'estimated_people' => 60,
            'confirmed_people' => null,
        ]);
        $snacker = Congregation::factory()->create([
            'name' => 'Gustari Sud',
            'type' => CongregationRole::CONTRIBUTES,
        ]);

        $message = app(ThankYouMessageBuilder::class)->snacksMessage($week, $snacker, collect([$meal]), []);

        $this->assertStringNotContainsString('s-au servit', $message);
    }

    public function test_weekly_thank_you_messages_are_generated_saved_and_sent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $meal, 'snacker' => $snacker] = $this->weekWithRecipients();

        $meal->update(['estimated_people' => 40, 'confirmed_people' => 40, 'thanks_note' => 'Nota zilei.']);

        $this->actingAs($admin);

        Livewire::test(Multumiri::class)
            ->set('weekFilter', (string) $week->id)
            ->assertSee('Bucuresti Est')
            ->assertSee('Congregatia Gustari')
            ->assertSee('• Luni – 40 persoane')
            ->set('cooksMessage', 'Mulțumiri gătitori editate')
            ->set("snackMessages.{$snacker->id}", 'Mulțumiri gustări editate')
            ->call('save')
            ->assertHasNoErrors()
            ->call('markSent', 'cooks')
            ->assertHasNoErrors()
            ->assertSee('Mulțumiri gătitori editate')
            ->assertSee('Trimis');

        $record = WeeklyThankYouMessage::query()->where('week_id', $week->id)->firstOrFail();

        $this->assertSame('Mulțumiri gătitori editate', $record->cooks_message);
        $this->assertSame('Mulțumiri gustări editate', $record->snack_messages[$snacker->id]);
        $this->assertSame($admin->id, $record->created_by);
        $this->assertNotNull($record->cooks_sent_at);
        $this->assertNull($record->snacks_sent_at);
    }

    public function test_the_support_assistant_can_open_the_page(): void
    {
        $this->weekWithRecipients();
        $url = Multumiri::getUrl(panel: 'admin');

        $this->actingAs(User::factory()->create(['role' => 'support_assistant']))->get($url)->assertOk();
    }

    public function test_a_coordinator_can_open_the_page(): void
    {
        ['cooks' => $cooks] = $this->weekWithRecipients();

        $this->actingAs(User::factory()->create([
            'role' => 'coordinator',
            'congregation_id' => $cooks->id,
        ]));

        $this->assertTrue(Multumiri::canAccess());
        $this->get(Multumiri::getUrl(panel: 'admin'))->assertOk();
    }

    public function test_manually_edited_text_requires_confirmation_before_regeneration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ['week' => $week, 'meal' => $meal] = $this->weekWithRecipients();

        $component = Livewire::actingAs($admin)
            ->test(Multumiri::class)
            ->set('weekFilter', (string) $week->id)
            ->set('cooksMessage', 'Text editat manual')
            ->call('generateCooksMessage')
            ->assertSet('pendingCooksOverwrite', true)
            ->assertSet('cooksMessage', 'Text editat manual');

        $component
            ->call('confirmCooksOverwrite')
            ->assertSet('pendingCooksOverwrite', false);

        $this->assertStringContainsString('• Luni –', (string) $component->get('cooksMessage'));
    }

    /**
     * @return array{week: Week, meal: DailyMeal, menu: Menu, cooks: Congregation, snacker: Congregation}
     */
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
            'estimated_people' => 40,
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
            'menu' => $menu,
            'cooks' => $cooks,
            'snacker' => $snacker,
        ];
    }
}
