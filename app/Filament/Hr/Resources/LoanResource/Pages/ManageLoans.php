<?php

namespace App\Filament\Hr\Resources\LoanResource\Pages;

use App\Filament\Hr\Resources\LoanResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageLoans extends ManageRecords
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                $data['created_by'] = auth()->id();
                $data['remaining_amount'] = $data['remaining_amount'] ?? $data['amount'];

                return $data;
            }),
        ];
    }
}
