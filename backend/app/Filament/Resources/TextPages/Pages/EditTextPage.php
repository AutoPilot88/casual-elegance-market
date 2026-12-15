<?php

namespace App\Filament\Resources\TextPages\Pages;

use App\Filament\Resources\TextPages\TextPageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditTextPage extends EditRecord
{
    protected static string $resource = TextPageResource::class;

    public function getTitle(): string
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')->label('Открыть в магазине')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => TextPageResource::shopPath($this->record), shouldOpenInNewTab: true),
        ];
    }
}
