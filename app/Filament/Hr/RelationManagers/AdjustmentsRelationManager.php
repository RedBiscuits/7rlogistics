<?php

namespace App\Filament\Hr\RelationManagers;

use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use App\Models\HrReason;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AdjustmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'hrAdjustments';

    protected static ?string $title = 'Bonuses, Deductions & Double Pay';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('hr_reason_id')
                ->label('Reason')
                ->options(fn () => HrReason::where('is_active', true)->pluck('name', 'id'))
                ->searchable()
                ->preload()
                ->reactive()
                ->afterStateUpdated(function ($state, Set $set): void {
                    if ($state && ($reason = HrReason::find($state))) {
                        $set('effect', $reason->effect->value);
                        $set('category', $reason->category->value);
                        $set('amount', (float) $reason->default_value);
                    }
                })
                ->nullable(),

            Forms\Components\Select::make('effect')
                ->options(HrEffect::class)
                ->required(),

            Forms\Components\Select::make('category')
                ->options(HrAdjustmentCategory::class)
                ->reactive()
                ->required(),

            Forms\Components\TextInput::make('amount')
                ->label('Amount (EGP)')
                ->numeric()
                ->default(0)
                ->helperText('For Double Pay Days, leave 0 to auto-calculate from Daily Rate (Salary / 26).')
                ->required(),

            Forms\Components\TextInput::make('days_count')
                ->label('Days Count')
                ->numeric()
                ->default(1)
                ->visible(fn ($get) => $get('category') === HrAdjustmentCategory::DOUBLE_PAY->value),

            Forms\Components\DatePicker::make('effective_date')
                ->default(now())
                ->required(),

            Forms\Components\Textarea::make('notes')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('effective_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('effective_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('reason.name')->label('Reason')->placeholder('Manual'),
                Tables\Columns\TextColumn::make('category')->badge(),
                Tables\Columns\TextColumn::make('effect')->badge(),
                Tables\Columns\TextColumn::make('days_count')->label('Days')->placeholder('—'),
                Tables\Columns\TextColumn::make('amount')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('notes')->limit(40)->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                    $data['created_by'] = auth()->id();

                    return $data;
                }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
