<?php

namespace App\Filament\Hr\RelationManagers;

use App\Enums\HrLeaveType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LeavesRelationManager extends RelationManager
{
    protected static string $relationship = 'hrLeaves';

    protected static ?string $title = 'Vacations / PTO / Annual Leaves';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')
                ->options(HrLeaveType::class)
                ->default(HrLeaveType::PTO->value)
                ->required(),

            Forms\Components\Select::make('status')
                ->options(['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'])
                ->default('approved')
                ->required(),

            Forms\Components\DatePicker::make('start_date')
                ->required(),

            Forms\Components\DatePicker::make('end_date')
                ->required()
                ->afterOrEqual('start_date'),

            Forms\Components\Textarea::make('cause')
                ->label('Cause / Reason (Optional)')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('start_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('days_count')->label('Days')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'approved' => 'success',
                    'rejected' => 'danger',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('cause')->limit(40)->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['approved_by'] = auth()->id();

                    return $data;
                }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
