<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /** back to the level where the category was created */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index', array_filter(['parent' => $this->record->parent_id]));
    }
}
