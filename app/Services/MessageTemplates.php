<?php

namespace App\Services;

use App\Models\MessageTemplate;

/**
 * Sabloane de mesaje editabile. Textul salvat are prioritate; daca nu exista,
 * se foloseste textul implicit din aplicatie. Nu se pierde nimic la resetare.
 */
class MessageTemplates
{
    public const SNACK_GROUP = 'snack_group';

    public const DONATION_THANKS_MONEY = 'donation_thanks_money';

    public const DONATION_THANKS_GOODS = 'donation_thanks_goods';

    /** @return array<string, array{label: string, help: string, placeholders: array<string, string>, default: string}> */
    public static function definitions(): array
    {
        return [
            self::SNACK_GROUP => [
                'label' => 'Mesaj pentru grupurile cu gustări',
                'help' => 'Mesajul implicit din Plan sprijin. Poate fi modificat și separat pentru fiecare grup.',
                'placeholders' => [],
                'default' => implode("\n", [
                    'Bună, dragi frați,',
                    '',
                    'În legătură cu organizarea pauzelor de cafea și ceai și, dacă cineva dorește, chiar și a mesei de prânz, dorim să subliniem că nu există cerințe sau așteptări privind anumite produse ori anumite cantități.',
                    '',
                    'Fiecare congregație, familie sau frate poate contribui după posibilități și după cum îi este la inimă. Unii poate vor dori să aducă fructe, gustări dulci sau sărate, alții poate vor pregăti prăjituri de casă, iar alții ar putea contribui în alte moduri. Orice ajutor este binevenit și apreciat.',
                    '',
                    'Important este ca tot ceea ce se face să fie din proprie inițiativă, cu bucurie și din dorința de a sprijini proiectul, fără ca cineva să se simtă obligat să aducă ceva anume sau într-o anumită cantitate.',
                    '',
                    'De asemenea, pentru acest scop nu se urmărește adoptarea unei rezoluții și nu se vor folosi fonduri provenite din donațiile congregației.',
                    '',
                    'Vă mulțumim pentru spiritul vostru de cooperare, generozitate și sprijinul acordat acestui proiect teocratic.',
                ]),
            ],
            self::DONATION_THANKS_MONEY => [
                'label' => 'Mulțumire pentru donație în bani',
                'help' => 'Folosit de butonul „Mesaj de mulțumire” din Donații, când donația este în bani.',
                'placeholders' => ['{nume}' => 'donatorul sau congregația', '{suma}' => 'suma donată', '{data}' => 'data donației', '{expeditor}' => 'numele tău'],
                'default' => implode("\n", [
                    'Dragă {nume},',
                    '',
                    'Dorim să vă mulțumim din inimă pentru generozitatea de care ați dat dovadă prin donația de {suma} din {data}.',
                    '',
                    'Sprijinul vostru ne ajută să le oferim fraților de pe șantier mese calde și bine pregătite, iar gestul vostru arată cât de mult vă pasă de ei și de acest proiect teocratic.',
                    '',
                    'Iehova să vă binecuvânteze pentru spiritul vostru darnic!',
                    '',
                    'Cu drag,',
                    '{expeditor}',
                ]),
            ],
            self::DONATION_THANKS_GOODS => [
                'label' => 'Mulțumire pentru donație în produse',
                'help' => 'Folosit de butonul „Mesaj de mulțumire” din Donații, pentru alimente, gustări sau alte produse.',
                'placeholders' => ['{nume}' => 'donatorul sau congregația', '{produse}' => 'ce a donat (cantitate și descriere)', '{data}' => 'data donației', '{expeditor}' => 'numele tău'],
                'default' => implode("\n", [
                    'Dragă {nume},',
                    '',
                    'Vă mulțumim din suflet pentru generozitatea de care ați dat dovadă prin donația de {produse} din {data}.',
                    '',
                    'Ceea ce ați adus a ajuns direct la masa fraților de pe șantier și a fost primit cu multă recunoștință. Vedem în gestul vostru dragoste și dorința de a sprijini proiectul.',
                    '',
                    'Iehova să vă binecuvânteze pentru spiritul vostru darnic!',
                    '',
                    'Cu drag,',
                    '{expeditor}',
                ]),
            ],
        ];
    }

    public static function default(string $key): string
    {
        return self::definitions()[$key]['default'] ?? '';
    }

    public static function get(string $key): string
    {
        $saved = MessageTemplate::query()->where('key', $key)->value('body');

        return is_string($saved) && trim($saved) !== '' ? $saved : self::default($key);
    }

    public static function save(string $key, string $body): void
    {
        if (! array_key_exists($key, self::definitions())) {
            return;
        }

        if (trim($body) === '') {
            self::reset($key);

            return;
        }

        MessageTemplate::query()->updateOrCreate(
            ['key' => $key],
            ['body' => $body, 'updated_by' => auth()->id()],
        );
    }

    public static function reset(string $key): void
    {
        MessageTemplate::query()->where('key', $key)->delete();
    }

    /** @param  array<string, string>  $replacements */
    public static function render(string $key, array $replacements = []): string
    {
        return strtr(self::get($key), $replacements);
    }
}
