<?php

namespace App\Filament\Hr\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LoansRelationManager extends RelationManager
{
    protected static string $relationship = 'hrLoans';

    protected static ?string $title = 'Loans';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('amount')
                ->label('Loan Amount (EGP)')
                ->numeric()
                ->minValue(1)
                ->required(),

            Forms\Components\TextInput::make('remaining_amount')
                ->label('Remaining Balance (EGP)')
                ->numeric()
                ->helperText('Defaults to full loan amount on create.'),

            Forms\Components\TextInput::make('monthly_deduction')
                ->label('Monthly Deduction (EGP)')
                ->numeric()
                ->nullable()
                ->helperText('Leave blank to deduct full remaining balance on next payroll.'),

            Forms\Components\DatePicker::make('issued_date')
                ->default(now())
                ->required(),

            Forms\Components\Select::make('status')
                ->options(['active' => 'Active', 'paid' => 'Paid', 'cancelled' => 'Cancelled'])
                ->default('active')
                ->required(),

            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('issued_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('amount')->label('Taken')->money('EGP'),
                Tables\Columns\TextColumn::make('remaining_amount')->label('Remaining')->money('EGP'),
                Tables\Columns\TextColumn::make('monthly_deduction')->label('Per Month')->money('EGP')->placeholder('Full'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'active' => 'warning',
                    'paid' => 'success',
                    default => 'gray',
                }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = auth()->id();
                    $data['remaining_amount'] = $data['remaining_amount'] ?? $data['amount'];

                    return $data;
                }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
