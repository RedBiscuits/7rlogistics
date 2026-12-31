<?php

namespace App\Filament\Hr\Resources\AdjustmentResource\Pages;

use App\Filament\Hr\Resources\AdjustmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageAdjustments extends ManageRecords
{
    protected static string $resource = AdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                $data['created_by'] = auth()->id();

                return $data;
            }),
        ];
    }
}
