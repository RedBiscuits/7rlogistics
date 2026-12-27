<?php

namespace App\Filament\Hr\Resources;

use App\Filament\Hr\Resources\InstallmentResource\Pages;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use App\Models\HrInstallment;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InstallmentResource extends Resource
{
    protected static ?string $model = HrInstallment::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Payroll & Finance';

    protected static ?string $navigationLabel = 'Installments';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            EmployableField::make('Employee (Driver or Staff)')->columnSpanFull(),
            Forms\Components\TextInput::make('title')->required()->maxLength(255),
            Forms\Components\TextInput::make('total_months')->numeric()->integer()->minValue(1)->required(),
            Forms\Components\TextInput::make('per_month_deduction')->label('Per Month Deduction (EGP)')->numeric()->minValue(1)->required(),
            Forms\Components\TextInput::make('remaining_months')->numeric()->integer()->helperText('Defaults to Total Months on create.'),
            Forms\Components\DatePicker::make('start_month')->default(now()->startOfMonth())->required(),
            Forms\Components\Select::make('status')->options(['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'])->default('active')->required(),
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

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employable'))
            ->defaultSort('start_month', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('employable_type')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === Driver::class ? 'Driver' : 'Staff'),
                Tables\Columns\TextColumn::make('employable_name')
                    ->label('Employee')
                    ->getStateUsing(fn (HrInstallment $record): string => $record->employable?->name ?? '—'),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('total_months')->label('Total Mos'),
                Tables\Columns\TextColumn::make('remaining_months')->label('Rem. Mos'),
                Tables\Columns\TextColumn::make('per_month_deduction')->label('Per Month')->money('EGP'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('EGP'),
                Tables\Columns\TextColumn::make('start_month')->date('Y-m')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $s) => match ($s) {
                    'active' => 'warning',
                    'completed' => 'success',
                    default => 'gray',
                }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employable_type')->label('Employee Type')->options([
                    Driver::class => 'Drivers',
                    StaffMember::class => 'Staff',
                ]),
                Tables\Filters\SelectFilter::make('status')->options(['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageInstallments::route('/'),
        ];
    }
}
