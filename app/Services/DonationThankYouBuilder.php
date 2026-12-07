<?php

namespace App\Services;

use App\Models\Donation;

class DonationThankYouBuilder
{
    public function build(Donation $donation): string
    {
        $name = trim((string) ($donation->donor_name ?: $donation->donorCongregation?->name ?: ''));
        $name = $name !== '' ? $name : 'frate';
        $date = $donation->date?->format('d.m.Y') ?? 'aceste zile';
        $sender = trim((string) (auth()->user()?->name ?? ''));

        if ($donation->kind === Donation::KIND_MONEY) {
            return MessageTemplates::render(MessageTemplates::DONATION_THANKS_MONEY, [
                '{nume}' => $name,
                '{suma}' => rtrim(rtrim(number_format((float) $donation->amount_ron, 2, ',', '.'), '0'), ',').' RON',
                '{data}' => $date,
                '{expeditor}' => $sender,
            ]);
        }

        $quantity = $donation->quantity !== null && (float) $donation->quantity > 0
            ? rtrim(rtrim(number_format((float) $donation->quantity, 2, ',', ''), '0'), ',').' '.trim((string) $donation->unit).' '
            : '';
        $what = trim($quantity.($donation->description ?: $donation->kindLabel()));

        return MessageTemplates::render(MessageTemplates::DONATION_THANKS_GOODS, [
            '{nume}' => $name,
            '{produse}' => mb_strtolower($what),
            '{data}' => $date,
            '{expeditor}' => $sender,
        ]);
    }

    public function whatsappUrl(Donation $donation, string $message): string
    {
        $digits = preg_replace('/\D/', '', (string) $donation->donor_phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '40'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
