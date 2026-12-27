<?php

namespace App\Filament\Hr\Resources;

use App\Enums\HrLeaveType;
use App\Filament\Hr\Resources\LeaveResource\Pages;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use App\Models\HrLeave;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeaveResource extends Resource
{
    protected static ?string $model = HrLeave::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'HR Overview';

    protected static ?string $navigationLabel = 'Vacations / PTO / Annuals';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            EmployableField::make('Employee (Driver or Staff)')->columnSpanFull(),
            Forms\Components\Select::make('type')->options(HrLeaveType::class)->default(HrLeaveType::PTO->value)->required(),
            Forms\Components\Select::make('status')->options(['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'])->default('approved')->required(),
            Forms\Components\DatePicker::make('start_date')->required(),
            Forms\Components\DatePicker::make('end_date')->required()->afterOrEqual('start_date'),
            Forms\Components\Textarea::make('cause')->label('Cause / Note (Optional)')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employable'))
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('employable_type')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === Driver::class ? 'Driver' : 'Staff'),
                Tables\Columns\TextColumn::make('employable_name')
                    ->label('Employee')
                    ->getStateUsing(fn (HrLeave $record): string => $record->employable?->name ?? '—'),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('start_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('end_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('days_count')->label('Days')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $s) => match ($s) {
                    'approved' => 'success',
                    'rejected' => 'danger',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('cause')->limit(40)->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employable_type')->label('Employee Type')->options([
                    Driver::class => 'Drivers',
                    StaffMember::class => 'Staff',
                ]),
                Tables\Filters\SelectFilter::make('type')->options(HrLeaveType::class),
                Tables\Filters\SelectFilter::make('status')->options(['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLeaves::route('/'),
        ];
    }
}
