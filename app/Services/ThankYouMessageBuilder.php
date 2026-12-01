<?php

namespace App\Services;

use App\Models\Week;
use Illuminate\Support\Collection;

/**
 * Construieste mesajele de multumire pentru o saptamana.
 * Textele raman editabile in pagina „Multumiri”.
 */
class ThankYouMessageBuilder
{
    /** @return array<string, string> */
    public function defaultValues(): array
    {
        return [
            'sender_name' => SnackReminderMessageBuilder::DEFAULT_SENDER_NAME,
            'sender_congregation' => SnackReminderMessageBuilder::DEFAULT_SENDER_CONGREGATION,
        ];
    }

    /**
     * @param  Collection<int, \App\Models\DailyMeal>  $meals
     * @param  array<string, mixed>  $values
     */
    public function cooksMessage(Week $week, Collection $meals, array $values = []): string
    {
        $sender = $this->senderLine($values);
        $lines = [
            'Bună, frați dragi!',
            '',
            $sender,
            '',
            sprintf('Vă mulțumim din suflet pentru sprijinul acordat în săptămâna %d (%s).', $week->week_number, $this->rangeLabel($week)),
            'Ați fost alături de șantier prin mâncarea pregătită pentru frații și surorile care muncesc.',
            '',
            'Zilele și meniurile voastre:',
        ];

        $meals = $meals->sortBy('meal_date');

        if ($meals->isEmpty()) {
            $lines[] = '—';
        }

        foreach ($meals as $meal) {
            $lines[] = sprintf(
                '· %s – %s – meniu: %s',
                $meal->meal_date->translatedFormat('D, d.m.Y'),
                $meal->cookingCongregation?->name ?? 'gătitor nealocat',
                $meal->menu?->name ?? 'meniu neales',
            );
        }

        $lines[] = '';
        $lines[] = 'Mulțumim pentru răbdare, grijă și rânduială. Ne bucurăm să vedem cum familia mondială de frați se ajută reciproc.';

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, \App\Models\Congregation>  $congregations
     * @param  array<string, mixed>  $values
     */
    public function snacksMessage(Week $week, Collection $congregations, array $values = []): string
    {
        $sender = $this->senderLine($values);
        $names = $congregations->pluck('name')->filter()->unique()->implode(', ');

        $lines = [
            'Bună, frați dragi!',
            '',
            $sender,
            '',
            sprintf('Vă mulțumim pentru gustările aduse în săptămâna %d (%s) la șantierul de la 1 Decembrie.', $week->week_number, $this->rangeLabel($week)),
        ];

        if ($names !== '') {
            $lines[] = sprintf('Congregațiile care au susținut gustările: %s.', $names);
        }

        $lines[] = 'Mulțumită voastră, frații și surorile de pe șantier au avut ce gusta între mese.';
        $lines[] = '';
        $lines[] = 'Vă mulțumim că susțineți și voi acest proiect teoctatic. Ne bucurăm să vedem cum familia mondială de frați se ajută reciproc.';

        return implode("\n", $lines);
    }

    public function rangeLabel(Week $week): string
    {
        return $week->start_date->translatedFormat('j M').' - '.$week->start_date->copy()->addDays(4)->translatedFormat('j M');
    }

    /** @param  array<string, mixed>  $values */
    private function senderLine(array $values): string
    {
        $defaults = $this->defaultValues();
        $name = trim((string) ($values['sender_name'] ?? $defaults['sender_name'])) ?: $defaults['sender_name'];
        $congregation = trim((string) ($values['sender_congregation'] ?? $defaults['sender_congregation'])) ?: $defaults['sender_congregation'];

        return sprintf('Eu sunt %s de la %s.', $name, $congregation);
    }
}
