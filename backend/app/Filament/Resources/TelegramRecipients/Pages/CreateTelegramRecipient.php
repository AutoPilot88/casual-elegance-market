<?php

namespace App\Filament\Resources\TelegramRecipients\Pages;

use App\Filament\Resources\TelegramRecipients\TelegramRecipientResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTelegramRecipient extends CreateRecord
{
    protected static string $resource = TelegramRecipientResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
