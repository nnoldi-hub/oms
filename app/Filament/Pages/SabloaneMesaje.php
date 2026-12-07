<?php

namespace App\Filament\Pages;

use App\Services\MessageTemplates;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Editare si salvare a textelor implicite ale mesajelor (doar administrator).
 */
class SabloaneMesaje extends Page
{
    protected string $view = 'filament.pages.sabloane-mesaje';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Șabloane mesaje';

    protected static ?string $title = 'Șabloane mesaje';

    protected static string|\UnitEnum|null $navigationGroup = 'Aprovizionare';

    protected static ?int $navigationSort = 9;

    /** @var array<string, string> */
    public array $bodies = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->loadBodies();
    }

    /** @return array<string, array<string, mixed>> */
    public function getDefinitionsProperty(): array
    {
        return MessageTemplates::definitions();
    }

    public function saveTemplate(string $key): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(array_key_exists($key, MessageTemplates::definitions()), 404);

        MessageTemplates::save($key, (string) ($this->bodies[$key] ?? ''));
        $this->loadBodies();

        Notification::make()->title('Șablon salvat')->success()->send();
    }

    public function resetTemplate(string $key): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(array_key_exists($key, MessageTemplates::definitions()), 404);

        MessageTemplates::reset($key);
        $this->loadBodies();

        Notification::make()->title('Am revenit la textul implicit')->success()->send();
    }

    private function loadBodies(): void
    {
        foreach (array_keys(MessageTemplates::definitions()) as $key) {
            $this->bodies[$key] = MessageTemplates::get($key);
        }
    }
}
