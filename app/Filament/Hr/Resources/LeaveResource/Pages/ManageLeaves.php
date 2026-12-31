<?php

namespace App\Filament\Hr\Resources\LeaveResource\Pages;

use App\Filament\Hr\Resources\LeaveResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageLeaves extends ManageRecords
{
    protected static string $resource = LeaveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                $data['approved_by'] = auth()->id();

                return $data;
            }),
        ];
    }
}
