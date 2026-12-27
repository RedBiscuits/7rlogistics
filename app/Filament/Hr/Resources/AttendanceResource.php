<?php

namespace App\Filament\Hr\Resources;

use App\Actions\Attendance\RecordManualAttendanceAction;
use App\Filament\Hr\Resources\AttendanceResource\Pages;
use App\Models\AttendanceLocation;
use App\Models\Driver;
use App\Models\DriverAttendance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendanceResource extends Resource
{
    protected static ?string $model = DriverAttendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Drivers HR';

    protected static ?string $navigationLabel = 'Driver Attendance';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('driver_id')
                ->label('Driver')
                ->relationship('driver', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('attendance_location_id')
                ->label('Location (Optional)')
                ->relationship('location', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\DatePicker::make('date')->required(),
            Forms\Components\DateTimePicker::make('check_in_at')->label('Signed In At')->required(),
            Forms\Components\DateTimePicker::make('check_out_at')->label('Signed Out At')->nullable(),
            Forms\Components\TextInput::make('hours_worked')->numeric()->suffix(' hrs')->disabled()->dehydrated(false),
            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['driver', 'location']))
            ->defaultSort('check_in_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('driver.name')->label('Driver')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('shift_number')->label('Shift #'),
                Tables\Columns\TextColumn::make('check_in_at')->label('Signed In')->dateTime('d-m-Y H:i', DriverAttendance::OPERATIONAL_TIMEZONE)->sortable(),
                Tables\Columns\TextColumn::make('check_out_at')->label('Signed Out')->dateTime('d-m-Y H:i', DriverAttendance::OPERATIONAL_TIMEZONE)->placeholder('Open shift')->sortable(),
                Tables\Columns\TextColumn::make('hours_worked')->label('Hours')->numeric(2)->suffix(' hrs')->sortable(),
                Tables\Columns\TextColumn::make('overtime')
                    ->label('OT')
                    ->getStateUsing(fn (DriverAttendance $r) => number_format($r->overtimeHours(), 2) . ' hrs'),
                Tables\Columns\TextColumn::make('source')->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->getStateUsing(fn (DriverAttendance $r) => match (true) {
                        $r->needsHrReview() => 'Review (>16h)',
                        $r->check_out_at !== null => 'Completed',
                        default => 'Checked In',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Completed' => 'success',
                        'Review (>16h)' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('driver_id')->label('Driver')->relationship('driver', 'name')->searchable()->preload(),
                Tables\Filters\SelectFilter::make('source')->options([
                    'mobile' => 'Mobile App',
                    'manual_hr' => 'Manual HR',
                    'manual_default_9h' => 'Manual Default 9h',
                ]),
                Tables\Filters\SelectFilter::make('shift_status')
                    ->label('Shift Status')
                    ->options([
                        'open' => 'Open (Not Signed Out)',
                        'completed' => 'Completed',
                        'flagged' => 'Flagged (>16h Review)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'open' => $query->whereNull('check_out_at'),
                            'completed' => $query->whereNotNull('check_out_at'),
                            'flagged' => $query->where(function (Builder $q) {
                                $q->where('is_flagged_long_shift', true)
                                    ->orWhere(fn (Builder $open) => $open->whereNull('check_out_at')->where('check_in_at', '<=', now()->subHours(16)));
                            }),
                            default => $query,
                        };
                    }),
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from_date'),
                        Forms\Components\DatePicker::make('to_date'),
                    ])
                    ->query(fn (Builder $q, array $data) => $q
                        ->when($data['from_date'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['to_date'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ])
            ->headerActions([
                Tables\Actions\Action::make('manual_hr_checkin')
                    ->label('Manual Sign-In / 9h Day')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Forms\Components\Select::make('driver_id')
                            ->label('Driver')
                            ->options(fn () => Driver::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Radio::make('mode')
                            ->label('Entry Mode')
                            ->options([
                                'default_9h' => 'Default 9h Working Day (09:00–18:00)',
                                'exact' => 'Custom Signed-In / Signed-Out Timestamps',
                            ])
                            ->default('default_9h')
                            ->live()
                            ->required(),
                        Forms\Components\DatePicker::make('date')
                            ->default(now(DriverAttendance::OPERATIONAL_TIMEZONE)->toDateString())
                            ->required(),
                        Forms\Components\DateTimePicker::make('check_in_at')
                            ->label('Signed In At')
                            ->visible(fn (Get $get) => $get('mode') === 'exact')
                            ->required(fn (Get $get) => $get('mode') === 'exact'),
                        Forms\Components\DateTimePicker::make('check_out_at')
                            ->label('Signed Out At (Optional)')
                            ->visible(fn (Get $get) => $get('mode') === 'exact'),
                        Forms\Components\Select::make('attendance_location_id')
                            ->label('Location (Optional)')
                            ->options(fn () => AttendanceLocation::pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),
                        Forms\Components\Textarea::make('notes')->rows(2),
                    ])
                    ->action(function (array $data): void {
                        app(RecordManualAttendanceAction::class)->execute(
                            driverId: (int) $data['driver_id'],
                            mode: $data['mode'],
                            date: $data['date'] ?? null,
                            checkInAt: $data['check_in_at'] ?? null,
                            checkOutAt: $data['check_out_at'] ?? null,
                            attendanceLocationId: $data['attendance_location_id'] ?? null,
                            notes: $data['notes'] ?? null,
                            recordedBy: auth()->id(),
                        );

                        Notification::make()->title('Attendance recorded')->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAttendances::route('/'),
        ];
    }
}
