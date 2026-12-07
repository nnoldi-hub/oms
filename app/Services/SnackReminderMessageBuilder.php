<?php

namespace App\Services;

use App\Models\DailyMeal;

/**
 * Construieste mesajul de reamintire pentru congregatiile care aduc gustari.
 * Lista este pastrata ca text pentru a putea fi editata liber din Plan sprijin.
 */
class SnackReminderMessageBuilder
{
    public const DEFAULT_LOCATION = 'sala de pe bld. 1 Decembrie 1918';

    public const DEFAULT_DELIVERY_TIME = '09:30';

    public const DEFAULT_SENDER_NAME = 'Noldi';

    public const DEFAULT_SENDER_CONGREGATION = 'București Est';

    /** @return array<string, string> */
    public function defaultValues(DailyMeal $meal): array
    {
        return [
            'name' => 'Grup gustări · '.$meal->meal_date->translatedFormat('D d.m.Y'),
            'volunteers_count' => (string) max(0, $meal->portions()),
            'delivery_time' => self::DEFAULT_DELIVERY_TIME,
            'location' => self::DEFAULT_LOCATION,
            'sender_name' => self::DEFAULT_SENDER_NAME,
            'sender_congregation' => self::DEFAULT_SENDER_CONGREGATION,
        ];
    }

    /**
     * Mesajul implicit trimis grupurilor care aduc gustari: clarifica ca lista
     * este orientativa si ca fiecare contribuie liber. Nu depinde de ziua aleasa.
     *
     * @param  array<string, mixed>  $values
     */
    public function build(DailyMeal $meal, array $values = []): string
    {
        return implode("\n", [
            'Bună, dragi frați.',
            '',
            'Pentru evitarea unei neînțelegeri, lista transmisă anterior era orientativă, nu o listă de cumpărături și nici o solicitare de a aduce anumite produse.',
            '',
            'Ideea este doar să existe câteva gustări simple pentru pauzele de cafea și ceai.',
            '',
            'Gândiți-vă la situația în care sunteți invitați la cineva și întrebați: „Ce să aduc?”. De multe ori răspunsul este: „Adu ce dorești”.',
            '',
            'Lista a fost oferită doar pentru a da câteva exemple de gustări care s-ar încadra în categoriile dulce, sărat sau fructe.',
            '',
            'Fiecare congregație, familie sau frate poate alege liber cu ce dorește să contribuie, după posibilități și după cum îi este la inimă.',
            '',
            'De asemenea, nu se dorește adoptarea unor rezoluții și nici folosirea fondurilor provenite din donațiile congregației pentru acest scop.',
            '',
            'Dacă cineva dorește și poate să contribuie cu ceva pentru gustări, acest lucru este foarte apreciat și de mare ajutor.',
            '',
            'Vă mulțumim pentru spiritul vostru de cooperare și pentru sprijinul acordat acestui proiect teocratic.',
        ]);
    }

    /**
     * Invitatia initiala, cu ziua, locul, ora si lista de exemple. Ramane disponibila
     * din Plan sprijin pentru zilele in care vrei sa trimiti detaliile.
     *
     * @param  array<string, mixed>  $values
     */
    public function buildInvitation(DailyMeal $meal, array $values = []): string
    {
        $volunteers = max(0, (int) ($values['volunteers_count'] ?? $meal->portions()));
        $time = trim((string) ($values['delivery_time'] ?? self::DEFAULT_DELIVERY_TIME)) ?: self::DEFAULT_DELIVERY_TIME;
        $location = trim((string) ($values['location'] ?? self::DEFAULT_LOCATION)) ?: self::DEFAULT_LOCATION;
        $senderName = trim((string) ($values['sender_name'] ?? self::DEFAULT_SENDER_NAME)) ?: self::DEFAULT_SENDER_NAME;
        $senderCongregation = trim((string) ($values['sender_congregation'] ?? self::DEFAULT_SENDER_CONGREGATION)) ?: self::DEFAULT_SENDER_CONGREGATION;

        $day = $meal->meal_date->translatedFormat('l, d.m.Y');
        $weekday = ucfirst($meal->meal_date->translatedFormat('l'));
        $congregationNames = trim((string) ($values['congregation_names'] ?? ''));

        $lines = [
            'Bună, frați dragi!',
            '',
            sprintf('Eu sunt %s de la %s.', $senderName, $senderCongregation),
            '',
            sprintf('Ați fost invitați să susțineți șantierul de la 1 Decembrie cu gustări în ziua de %s.', $day),
        ];

        if ($congregationNames !== '') {
            $lines[] = sprintf('Pentru această zi sunt programate congregațiile: %s.', $congregationNames);
        }

        $lines = array_merge($lines, [
            '',
            sprintf('%s vor fi aproximativ %d de voluntari pe șantier.', $weekday, $volunteers),
            '',
            'Fiecare congregație își organizează intern pregătirea și aduce una sau două feluri de gustare, după cum îi este mai ușor.',
            '',
            'Pentru gustări se pot aduce:',
            '',
            'Sărate:',
            'Covrigei (1 kg), săratele (1 kg), saleuri (1 kg), minipateuri (1,5 kg), alune (500 grame), migdale (500 grame), nuci (500 grame), cârnăciori Chorizo (minim 1 kg feliat) sau sticks semiuscați (minim 30-35 bucăți), cașcaval sau brânză maturată cuburi - minim 35-40 cuburi (se găsesc gata ambalate), baghetă sau chifle - minim 30-35 porții, respectiv 4-5 baghete sau 15 chifle.',
            '',
            'Dulci:',
            'Prăjituri de casă fără cremă - spre exemplu chec, pandișpan cu fructe, plăcinte, fursecuri, biscuiți, minim 30 de porții sau la fursecuri și biscuiți minim 1,5 kg.',
            'Ciocolată, napolitane, biscuiți din comerț ambalați.',
            '',
            'Fructe:',
            'Banane - minim 3 kg, mere - minim 3 kg, mandarine - minim 4 kg, struguri - aproximativ 2 kg, portocale - minim 4 kg.',
            '',
            'Lista este doar pentru a ști ce se consumă la gustări. Puteți aduce una sau 2 feluri de gustare, ce vă este mai ușor.',
            '',
            sprintf('Aceste gustări ar trebui să ajungă în ziua programată, la %s, până în ora %s.', $location, $time),
            '',
            'Vă mulțumim că susțineți și voi acest proiect teoctatic. Ne bucurăm să vedem cum familia mondială de frați se ajută reciproc.',
        ]);

        return implode("\n", $lines);
    }
}
