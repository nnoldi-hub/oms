<?php

namespace Tests\Feature;

use App\Filament\Pages\PlanSprijin;
use App\Filament\Pages\SabloaneMesaje;
use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\SnackReminderGroup;
use App\Models\User;
use App\Services\DonationThankYouBuilder;
use App\Services\MessageTemplates;
use App\Services\SnackReminderMessageBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SabloaneMesajeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_the_templates_page(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($coordinator);
        $this->assertFalse(SabloaneMesaje::canAccess());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertTrue(SabloaneMesaje::canAccess());
    }

    public function test_admin_can_save_and_reset_the_snack_template(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $meal = DailyMeal::factory()->create(['meal_date' => '2026-12-20']);

        Livewire::actingAs($admin)->test(SabloaneMesaje::class)
            ->set('bodies.'.MessageTemplates::SNACK_GROUP, 'Textul meu propriu')
            ->call('saveTemplate', MessageTemplates::SNACK_GROUP);

        $this->assertSame('Textul meu propriu', app(SnackReminderMessageBuilder::class)->build($meal));

        Livewire::actingAs($admin)->test(SabloaneMesaje::class)
            ->call('resetTemplate', MessageTemplates::SNACK_GROUP);

        $this->assertStringStartsWith('Bună, dragi frați,', app(SnackReminderMessageBuilder::class)->build($meal));
    }

    public function test_money_thank_you_uses_the_saved_template_and_fills_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Noldi']);
        $this->actingAs($admin);

        MessageTemplates::save(MessageTemplates::DONATION_THANKS_MONEY, 'Mulțumim {nume} pentru {suma} ({data}). {expeditor}');

        $donation = Donation::factory()->create([
            'kind' => Donation::KIND_MONEY,
            'status' => Donation::STATUS_RECEIVED,
            'donor_name' => 'Ion Popescu',
            'amount_ron' => 250,
            'date' => '2026-12-01',
        ]);

        $this->assertSame('Mulțumim Ion Popescu pentru 250 RON (01.12.2026). Noldi', app(DonationThankYouBuilder::class)->build($donation));
    }

    public function test_goods_thank_you_and_whatsapp_number_are_normalized(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $donation = Donation::factory()->create([
            'kind' => Donation::KIND_FOOD,
            'status' => Donation::STATUS_RECEIVED,
            'donor_name' => 'Maria',
            'description' => 'Cartofi',
            'quantity' => 30,
            'unit' => 'kg',
            'donor_phone' => '0722 123 456',
        ]);

        $builder = app(DonationThankYouBuilder::class);
        $message = $builder->build($donation);

        $this->assertStringContainsString('Maria', $message);
        $this->assertStringContainsString('30 kg cartofi', $message);
        $this->assertStringStartsWith('https://wa.me/40722123456?text=', $builder->whatsappUrl($donation, $message));
    }

    public function test_current_template_can_be_applied_to_all_unsent_groups(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mealA = DailyMeal::factory()->create(['meal_date' => '2026-12-21']);
        $mealB = DailyMeal::factory()->create(['meal_date' => '2026-12-22']);
        $mealC = DailyMeal::factory()->create(['meal_date' => '2026-12-23']);

        $unsentA = SnackReminderGroup::create(['daily_meal_id' => $mealA->id, 'name' => 'A', 'message' => 'vechi A']);
        $unsentB = SnackReminderGroup::create(['daily_meal_id' => $mealB->id, 'name' => 'B', 'message' => 'vechi B']);
        $sent = SnackReminderGroup::create(['daily_meal_id' => $mealC->id, 'name' => 'C', 'message' => 'vechi C', 'sent_at' => now()]);

        MessageTemplates::save(MessageTemplates::SNACK_GROUP, 'Mesaj nou');

        Livewire::actingAs($admin)->test(PlanSprijin::class)->call('applyTemplateToUnsentGroups');

        $this->assertSame('Mesaj nou', $unsentA->fresh()->message);
        $this->assertSame('Mesaj nou', $unsentB->fresh()->message);
        $this->assertSame('vechi C', $sent->fresh()->message);
    }
}
