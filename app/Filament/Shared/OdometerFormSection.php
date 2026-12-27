<?php

namespace App\Filament\Shared;

use App\Models\Shipment;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Carbon;

class OdometerFormSection
{
    public static function make(bool $readOnly = false): Forms\Components\Section
    {
        $fields = [
            SpatieMediaLibraryFileUpload::make('odometer_before')
                ->collection('odometer_before')
                ->label('Odometer Before (Photo)')
                ->image()
                ->downloadable()
                ->openable()
                ->previewable()
                ->dehydrated(false)
                ->disabled($readOnly)
                ->deletable(! $readOnly),

            SpatieMediaLibraryFileUpload::make('odometer_after')
                ->collection('odometer_after')
                ->label('Odometer After (Photo)')
                ->image()
                ->downloadable()
                ->openable()
                ->previewable()
                ->dehydrated(false)
                ->disabled($readOnly)
                ->deletable(! $readOnly),
        ];

        if (! $readOnly) {
            $fields[] = Forms\Components\View::make('filament.components.odometer-ocr-helper')
                ->columnSpanFull();
        }

        $recalcTotalKm = function (Get $get, Set $set): void {
            $start = $get('start_odometer');
            $end = $get('end_odometer');
            if (is_numeric($start) && is_numeric($end)) {
                $diff = (float) $end - (float) $start;
                $set('total_km', $diff >= 0 ? round($diff, 2) : 0);
            }
        };

        $fields = array_merge($fields, [
            Forms\Components\TextInput::make('start_odometer')
                ->label('Start Odometer')
                ->numeric()
                ->suffix('km')
                ->live(onBlur: true)
                ->afterStateUpdated($recalcTotalKm)
                ->disabled($readOnly),

            Forms\Components\TextInput::make('end_odometer')
                ->label('End Odometer')
                ->numeric()
                ->suffix('km')
                ->live(onBlur: true)
                ->afterStateUpdated($recalcTotalKm)
                ->disabled($readOnly),

            Forms\Components\TextInput::make('total_km')
                ->label('Total KMs')
                ->numeric()
                ->suffix('km')
                ->disabled()
                ->dehydrated(true)
                ->placeholder('Auto-calculated (End - Start)'),

            Forms\Components\Placeholder::make('trip_duration_display')
                ->label('Trip Duration')
                ->content(function (Get $get): string {
                    $start = $get('trip_started_at');
                    $end = $get('trip_ended_at');
                    if (! $start || ! $end) {
                        return '—';
                    }
                    try {
                        $s = Carbon::parse($start);
                        $e = Carbon::parse($end);
                        if ($e->lessThan($s)) {
                            return '0h 0m';
                        }
                        $mins = $s->diffInMinutes($e);
                        $h = intdiv($mins, 60);
                        $m = $mins % 60;

                        return "{$h}h {$m}m";
                    } catch (\Throwable) {
                        return '—';
                    }
                }),

            Forms\Components\DateTimePicker::make('trip_started_at')
                ->label('Trip Start Time')
                ->live()
                ->disabled($readOnly),

            Forms\Components\DateTimePicker::make('trip_ended_at')
                ->label('Trip End Time')
                ->live()
                ->disabled($readOnly),
        ]);

        return Forms\Components\Section::make('Odometer & Trip Timing')
            ->schema($fields)
            ->columns(2)
            ->collapsible()
            ->collapsed(fn (?Shipment $record): bool => ! $record || (
                $record->start_odometer === null
                && $record->end_odometer === null
                && $record->trip_started_at === null
                && $record->trip_ended_at === null
                && $record->getMedia('odometer_before')->isEmpty()
                && $record->getMedia('odometer_after')->isEmpty()
            ))
            ->visible(fn (?Shipment $record): bool => ! $readOnly || ($record !== null && $record->exists));
    }
}
