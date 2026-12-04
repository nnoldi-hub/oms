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

    /**
     * Sablonul exact pentru mesajul către congregațiile care gătesc.
     * Se înlocuiesc doar perioada, lista zilelor, totalul și numărul de zile.
     */
    private const OPENING = 'Bună, frați dragi!';

    private const THANKS = 'Vă mulțumim din inimă pentru ajutorul din perioada %s. Timpul, energia și eforturile voastre pentru cumpărături, pregătirea hranei și livrarea mesei la ora 12:00 au contribuit la buna desfășurare a activității de pe șantier și au fost foarte apreciate de toți cei implicați.';

    private const SERVED_HEADER = 'În această săptămână au fost servite:';

    private const BEYOND_NUMBERS = 'Dincolo de aceste cifre, fiecare masă pregătită a fost o expresie a iubirii, a generozității și a spiritului de colaborare creștină. Sprijinul vostru le-a permis fraților să se concentreze asupra lucrării de pe șantier, având siguranța că sunt susținuți și îngrijiți.';

    private const EVERY_GESTURE = 'Fiecare gest a contat și a fost prețuit.';

    private const SIGNATURE = "Cu multă apreciere,\nfrații voștri dragi și bine hrăniți";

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
            return $this->shortCooksMessage($week, $stats);
        }

        $dayLines = $meals->isEmpty()
            ? ['• —']
            : $meals->map(fn (DailyMeal $meal): string => $this->dayLine($meal))->all();

        $blocks = [
            self::OPENING."\n\n".sprintf(self::THANKS, $this->intervalLabel($week)),
            self::SERVED_HEADER."\n".implode("\n", $dayLines)."\n".$this->totalLine($stats),
            self::BEYOND_NUMBERS,
        ];

        array_push($blocks, ...$this->notesLines($meals, $values));
        $blocks[] = self::EVERY_GESTURE;
        $blocks[] = self::SIGNATURE;

        return implode("\n\n", $blocks);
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

    /** Perioada din sablon, cu lunile scrise complet: „30 noiembrie – 4 decembrie”. */
    public function intervalLabel(Week $week): string
    {
        $start = $week->start_date->copy()->locale('ro')->translatedFormat('j F');
        $end = $week->start_date->copy()->addDays(4)->locale('ro')->translatedFormat('j F');

        return $start.' – '.$end;
    }

    /** @param  array{total: int, days: int}  $stats */
    private function shortCooksMessage(Week $week, array $stats): string
    {
        return implode("\n\n", [
            self::OPENING."\n\n".sprintf(self::THANKS, $this->intervalLabel($week)),
            $this->totalLine($stats),
            self::SIGNATURE,
        ]);
    }

    /**
     * @param  Collection<int, DailyMeal>  $meals
     * @return array{total: int, days: int}
     */
    private function stats(Collection $meals): array
    {
        $total = 0;

        foreach ($meals as $meal) {
            $total += $meal->hasRealAttendees()
                ? (int) $meal->actualAttendees()
                : $meal->estimatedAttendees();
        }

        return [
            'total' => $total,
            'days' => $meals->count(),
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

        return '• '.$this->dayName($meal).' – '.$count.' persoane';
    }

    private function dayName(DailyMeal $meal): string
    {
        if ($meal->meal_date === null) {
            return 'Zi';
        }

        return ucfirst($meal->meal_date->copy()->locale('ro')->translatedFormat('l'));
    }

    /**
     * Notele personale se inserează ca paragrafe separate înainte de
     * „Fiecare gest a contat și a fost prețuit.”
     *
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
            ->map(fn (DailyMeal $meal): string => $this->dayName($meal).': '.trim((string) $meal->thanks_note))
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
