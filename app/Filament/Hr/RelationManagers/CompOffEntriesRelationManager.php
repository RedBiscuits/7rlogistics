<?php

namespace App\Filament\Hr\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class CompOffEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'compOffEntries';

    protected static ?string $title = 'Moved Days Off (Comp-Off Ledger)';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('delta')
                ->label('Action')
                ->options([
                    1 => '+1 Earned (Worked a Friday / Rest Day)',
                    -1 => '-1 Used (Took Substitute Day Off)',
                ])
                ->required(),
            Forms\Components\DatePicker::make('worked_date')
                ->label('Worked Friday Date (if earned)'),
            Forms\Components\DatePicker::make('consumed_date')
                ->label('Substitute Day-Off Date (if used)'),
            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('delta')
                    ->label('Change')
                    ->badge()
                    ->formatStateUsing(fn (int $state) => $state > 0 ? '+1 Earned' : '-1 Used')
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('worked_date')->date('Y-m-d')->placeholder('—'),
                Tables\Columns\TextColumn::make('consumed_date')->date('Y-m-d')->placeholder('—'),
                Tables\Columns\TextColumn::make('notes')->limit(40)->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = auth()->id();

                    return $data;
                }),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
