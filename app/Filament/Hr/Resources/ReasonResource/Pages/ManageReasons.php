<?php

namespace App\Filament\Hr\Resources\ReasonResource\Pages;

use App\Filament\Hr\Resources\ReasonResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageReasons extends ManageRecords
{
    protected static string $resource = ReasonResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
