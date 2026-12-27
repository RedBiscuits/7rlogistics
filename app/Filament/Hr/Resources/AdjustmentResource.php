<?php

namespace App\Filament\Hr\Resources;

use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use App\Filament\Hr\Resources\AdjustmentResource\Pages;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use App\Models\HrAdjustment;
use App\Models\HrReason;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdjustmentResource extends Resource
{
    protected static ?string $model = HrAdjustment::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Payroll & Finance';

    protected static ?string $navigationLabel = 'Adjustments & Double Pay';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            EmployableField::make('Employee (Driver or Staff)')->columnSpanFull(),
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
            Forms\Components\Select::make('effect')->options(HrEffect::class)->required(),
            Forms\Components\Select::make('category')->options(HrAdjustmentCategory::class)->reactive()->required(),
            Forms\Components\TextInput::make('amount')->label('Amount (EGP)')->numeric()->default(0)->required(),
            Forms\Components\TextInput::make('days_count')
                ->label('Days Count')
                ->numeric()
                ->default(1)
                ->visible(fn ($get) => $get('category') === HrAdjustmentCategory::DOUBLE_PAY->value),
            Forms\Components\DatePicker::make('effective_date')->default(now())->required(),
            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['employable', 'reason']))
            ->defaultSort('effective_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('effective_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('employable_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === Driver::class ? 'Driver' : 'Staff')
                    ->color(fn (string $state) => $state === Driver::class ? 'info' : 'primary'),
                Tables\Columns\TextColumn::make('employable_name')
                    ->label('Employee')
                    ->getStateUsing(fn (HrAdjustment $record): string => $record->employable?->name ?? '—'),
                Tables\Columns\TextColumn::make('reason.name')->label('Reason')->placeholder('Manual'),
                Tables\Columns\TextColumn::make('category')->badge(),
                Tables\Columns\TextColumn::make('effect')->badge(),
                Tables\Columns\TextColumn::make('amount')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('days_count')->label('Days')->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employable_type')->label('Employee Type')->options([
                    Driver::class => 'Drivers',
                    StaffMember::class => 'Staff',
                ]),
                Tables\Filters\SelectFilter::make('effect')->options(HrEffect::class),
                Tables\Filters\SelectFilter::make('category')->options(HrAdjustmentCategory::class),
                Tables\Filters\SelectFilter::make('hr_reason_id')->label('Reason')->relationship('reason', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAdjustments::route('/'),
        ];
    }
}
