<?php

namespace App\Filament\Hr\RelationManagers;

use App\Actions\Attendance\RecordManualAttendanceAction;
use App\Models\AttendanceLocation;
use App\Models\DriverAttendance;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    protected static ?string $title = 'Sign-In / Sign-Out History';

    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('check_in_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('shift_number')->label('Shift #'),
                Tables\Columns\TextColumn::make('check_in_at')->label('Signed In')->dateTime('d-m-Y H:i', DriverAttendance::OPERATIONAL_TIMEZONE)->sortable(),
                Tables\Columns\TextColumn::make('check_out_at')->label('Signed Out')->dateTime('d-m-Y H:i', DriverAttendance::OPERATIONAL_TIMEZONE)->placeholder('Open shift'),
                Tables\Columns\TextColumn::make('hours_worked')->label('Hours')->numeric(2)->suffix(' hrs'),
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
            ->headerActions([
                Tables\Actions\Action::make('manual_sign_in')
                    ->label('Manual Sign-In / Mark 9h Day')
                    ->icon('heroicon-o-clock')
                    ->form([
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
                            ->label('Working Date')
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
                            driverId: (int) $this->getOwnerRecord()->getKey(),
                            mode: $data['mode'],
                            date: $data['date'] ?? null,
                            checkInAt: $data['check_in_at'] ?? null,
                            checkOutAt: $data['check_out_at'] ?? null,
                            attendanceLocationId: $data['attendance_location_id'] ?? null,
                            notes: $data['notes'] ?? null,
                            recordedBy: auth()->id(),
                        );

                        Notification::make()->title('Manual attendance recorded')->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
