<?php

namespace App\Services;

use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Week;
use Illuminate\Support\Collection;

/**
 * Construieste mesajele de multumire pentru o saptamana.
 * Textele raman editabile in pagina „Multumiri”.
 */
class ThankYouMessageBuilder
{
    public const TONE_WARM = 'cald';

    public const TONE_SHORT = 'scurt';

    public const ESTIMATED_WORD = 'aproximativ';

    public const ADAPTATION_SENTENCE = 'Vă mulțumim că v-ați adaptat atunci când numărul real a diferit de cel estimat dimineața.';

    /** @return array<string, string> */
    public function defaultValues(): array
    {
        return [
            'sender_name' => SnackReminderMessageBuilder::DEFAULT_SENDER_NAME,
            'sender_congregation' => SnackReminderMessageBuilder::DEFAULT_SENDER_CONGREGATION,
        ];
    }

    /**
     * @param  Collection<int, DailyMeal>  $meals
     * @param  array<string, mixed>  $values
     */
    public function cooksMessage(Week $week, Collection $meals, array $values = []): string
    {
        $meals = $meals->sortBy(fn (DailyMeal $meal): int => $meal->meal_date?->getTimestamp() ?? 0)->values();
        $stats = $this->stats($meals);

        if ($this->tone($values) === self::TONE_SHORT) {
            return $this->shortCooksMessage($week, $stats, $values);
        }

        $lines = [
            'Bună, frați dragi!',
            '',
            $this->senderLine($values),
            '',
            sprintf('Vă mulțumim din suflet pentru sprijinul acordat în săptămâna %d (%s).', $week->week_number, $this->rangeLabel($week)),
            'Vă mulțumim pentru efortul depus: cumpărături, gătit și livrarea mesei la ora 12.',
            '',
            'Numărul de persoane servite pe zile:',
        ];

        if ($meals->isEmpty()) {
            $lines[] = '· —';
        }

        foreach ($meals as $meal) {
            $lines[] = '· '.$this->dayLine($meal);
        }

        $lines[] = '';
        $lines[] = $this->totalLine($stats);

        if ($stats['adaptation']) {
            $lines[] = '';
            $lines[] = self::ADAPTATION_SENTENCE;
        }

        $notes = $this->notesLines($meals, $values);

        if ($notes !== []) {
            $lines[] = '';
            $lines[] = 'Note din zile:';
            array_push($lines, ...$notes);
        }

        $lines[] = '';
        $lines[] = 'Mulțumim pentru implicare și pentru că ați fost alături de șantier.';

        return implode("\n", $lines);
    }

    /**
     * Mesaj separat pentru o singura congregatie care aduce gustari.
     * Nu include numerele altor congregatii; totalul se arata doar din zilele cu numar real.
     *
     * @param  Collection<int, DailyMeal>  $meals  zilele relevante pentru aceasta congregatie
     * @param  array<string, mixed>  $values
     */
    public function snacksMessage(Week $week, Congregation $congregation, Collection $meals, array $values = []): string
    {
        $meals = $meals->sortBy(fn (DailyMeal $meal): int => $meal->meal_date?->getTimestamp() ?? 0)->values();
        $realTotal = (int) $meals
            ->filter(fn (DailyMeal $meal): bool => $meal->hasRealAttendees())
            ->sum(fn (DailyMeal $meal): int => (int) $meal->actualAttendees());

        if ($this->tone($values) === self::TONE_SHORT) {
            $lines = [
                'Bună, frați dragi!',
                '',
                $this->senderLine($values),
                '',
                sprintf('Vă mulțumim pentru gustările aduse în săptămâna %d.', $week->week_number),
            ];

            if ($realTotal > 0) {
                $lines[] = sprintf('Total: %d persoane servite în zilele voastre.', $realTotal);
            }

            $lines[] = '';
            $lines[] = 'Mulțumim!';

            return implode("\n", $lines);
        }

        $lines = [
            'Bună, frați dragi!',
            '',
            $this->senderLine($values),
            '',
            sprintf('Vă mulțumim pentru gustările aduse în săptămâna %d (%s) la șantierul de la 1 Decembrie.', $week->week_number, $this->rangeLabel($week)),
        ];

        if ($realTotal > 0) {
            $lines[] = sprintf('În zilele în care ați adus gustări s-au servit %d persoane (număr real).', $realTotal);
        }

        $lines[] = 'Mulțumită voastră, frații și surorile de pe șantier au avut ce gusta între mese.';
        $lines[] = '';
        $lines[] = 'Vă mulțumim că susțineți și voi acest proiect. Ne bucurăm să vedem cum familia mondială de frați se ajută reciproc.';

        return implode("\n", $lines);
    }

    public function rangeLabel(Week $week): string
    {
        return $week->start_date->translatedFormat('j M').' - '.$week->start_date->copy()->addDays(4)->translatedFormat('j M');
    }

    /**
     * @param  array<string, mixed>  $stats
     * @param  array<string, mixed>  $values
     */
    private function shortCooksMessage(Week $week, array $stats, array $values): string
    {
        $lines = [
            'Bună, frați dragi!',
            '',
            $this->senderLine($values),
            '',
            sprintf('Săptămâna %d (%s): total %d persoane servite.', $week->week_number, $this->rangeLabel($week), $stats['total']),
            '',
            'Mulțumim!',
        ];

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, DailyMeal>  $meals
     * @return array{total: int, days: int, estimated_days: int, real_days: int, adaptation: bool}
     */
    private function stats(Collection $meals): array
    {
        $total = 0;
        $estimatedDays = 0;
        $realDays = 0;

        foreach ($meals as $meal) {
            if ($meal->hasRealAttendees()) {
                $total += (int) $meal->actualAttendees();
                $realDays++;
            } else {
                $total += $meal->estimatedAttendees();
                $estimatedDays++;
            }
        }

        $adaptation = $meals->contains(
            fn (DailyMeal $meal): bool => $meal->hasRealAttendees()
                && $meal->actualAttendees() !== $meal->estimatedAttendees(),
        );

        return [
            'total' => $total,
            'days' => $meals->count(),
            'estimated_days' => $estimatedDays,
            'real_days' => $realDays,
            'adaptation' => $adaptation,
        ];
    }

    /**
     * @param  array{total: int, days: int}  $stats
     */
    private function totalLine(array $stats): string
    {
        return sprintf(
            'Total: %d persoane servite în %d %s.',
            $stats['total'],
            $stats['days'],
            $stats['days'] === 1 ? 'zi' : 'zile',
        );
    }

    private function dayLine(DailyMeal $meal): string
    {
        $count = $meal->hasRealAttendees()
            ? (string) $meal->actualAttendees()
            : self::ESTIMATED_WORD.' '.$meal->estimatedAttendees();

        return $this->dayName($meal).' – '.$count;
    }

    private function dayName(DailyMeal $meal): string
    {
        if ($meal->meal_date === null) {
            return 'zi';
        }

        return $meal->meal_date->copy()->locale('ro')->translatedFormat('l');
    }

    /**
     * @param  Collection<int, DailyMeal>  $meals
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    private function notesLines(Collection $meals, array $values): array
    {
        if (! $this->includeNotes($values)) {
            return [];
        }

        return $meals
            ->filter(fn (DailyMeal $meal): bool => filled($meal->thanks_note))
            ->map(fn (DailyMeal $meal): string => '· '.$this->dayName($meal).': '.trim((string) $meal->thanks_note))
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $values */
    private function tone(array $values): string
    {
        return ($values['tone'] ?? self::TONE_WARM) === self::TONE_SHORT
            ? self::TONE_SHORT
            : self::TONE_WARM;
    }

    /** @param  array<string, mixed>  $values */
    private function includeNotes(array $values): bool
    {
        return (bool) ($values['include_notes'] ?? $values['include_day_notes'] ?? false);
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
