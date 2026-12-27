<?php

namespace App\Filament\Hr\Resources\InstallmentResource\Pages;

use App\Filament\Hr\Resources\InstallmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageInstallments extends ManageRecords
{
    protected static string $resource = InstallmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                $data['created_by'] = auth()->id();
                $data['remaining_months'] = $data['remaining_months'] ?? $data['total_months'];
                $data['total_amount'] = round((int) $data['total_months'] * (float) $data['per_month_deduction'], 2);

                return $data;
            }),
        ];
    }
}
