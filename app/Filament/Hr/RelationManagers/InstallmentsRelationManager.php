<?php

namespace App\Filament\Hr\RelationManagers;

use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class InstallmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'hrInstallments';

    protected static ?string $title = 'Installments';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->required()
                ->maxLength(255),

            Forms\Components\TextInput::make('total_months')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->required(),

            Forms\Components\TextInput::make('per_month_deduction')
                ->label('Per Month Deduction (EGP)')
                ->numeric()
                ->minValue(1)
                ->required(),

            Forms\Components\TextInput::make('remaining_months')
                ->numeric()
                ->integer()
                ->helperText('Defaults to Total Months on create.'),

            Forms\Components\DatePicker::make('start_month')
                ->default(now()->startOfMonth())
                ->required(),

            Forms\Components\Select::make('status')
                ->options(['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'])
                ->default('active')
                ->required(),

            SpatieMediaLibraryFileUpload::make('attachments')
                ->collection('attachments')
                ->label('Supporting Attachments')
                ->multiple()
                ->downloadable()
                ->openable()
                ->previewable()
                ->columnSpanFull(),

            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_month', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('total_months')->label('Total Mos'),
                Tables\Columns\TextColumn::make('remaining_months')->label('Remaining Mos'),
                Tables\Columns\TextColumn::make('per_month_deduction')->label('Per Month')->money('EGP'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('EGP'),
                Tables\Columns\TextColumn::make('start_month')->date('Y-m')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'active' => 'warning',
                    'completed' => 'success',
                    default => 'gray',
                }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = auth()->id();
                    $data['remaining_months'] = $data['remaining_months'] ?? $data['total_months'];
                    $data['total_amount'] = round((int) $data['total_months'] * (float) $data['per_month_deduction'], 2);

                    return $data;
                }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
