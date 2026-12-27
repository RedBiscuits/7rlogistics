<?php

namespace App\Providers;

use App\Filament\Super_Admin\Resources\AttendanceResource\Pages\CreateAttendance;
use App\Filament\Super_Admin\Resources\AttendanceResource\Pages\EditAttendance;
use App\Filament\Super_Admin\Resources\AttendanceResource\Pages\ListAttendances;
use App\Filament\Super_Admin\Resources\AttendanceResource\Pages\ViewAttendance;
use App\Http\Responses\LogoutResponse;
use App\Models\DriverAttendance;
use App\Models\Shipment;
use App\Observers\DriverAttendanceObserver;
use App\Observers\ShipmentObserver;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Explicit Livewire component names for Super_Admin Attendance resource pages
        // so production resolves the component (avoids "Unable to find component" when
        // namespace-derived name differs, e.g. super_-admin vs super_admin).
        $adminPrefix = 'app.filament.super_-admin.resources.attendance-resource.pages.';
        Livewire::component($adminPrefix . 'list-attendances', ListAttendances::class);
        Livewire::component($adminPrefix . 'create-attendance', CreateAttendance::class);
        Livewire::component($adminPrefix . 'view-attendance', ViewAttendance::class);
        Livewire::component($adminPrefix . 'edit-attendance', EditAttendance::class);
        FilamentColor::register([
            'PENDING' => Color::Gray, // Blue
            'CANCELLED' => Color::Red, // Red
            'ASSIGNEDMISSION' => Color::Yellow, // Yellow
            'DRIVER_RECEIVED' => Color::Purple, // Green
            'ON_ITS_WAY' => Color::Sky, // Orange
        ]);

        // Register observers
        Shipment::observe(ShipmentObserver::class);
        DriverAttendance::observe(DriverAttendanceObserver::class);

        // Cross-panel font readability & contrast fix (disabled ViewRecord inputs & badges)
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => Blade::render(<<<'HTML'
                <style>
                    /* Improve readability of disabled/view-only inputs across Admin, Operations, Client, Finance, HR panels */
                    .fi-input:disabled,
                    .fi-select-input:disabled,
                    .fi-textarea:disabled,
                    .fi-fo-field-wrp input:disabled,
                    .fi-fo-field-wrp select:disabled,
                    .fi-fo-field-wrp textarea:disabled {
                        opacity: 1 !important;
                        -webkit-text-fill-color: rgb(17 24 39) !important;
                        color: rgb(17 24 39) !important;
                    }
                    .dark .fi-input:disabled,
                    .dark .fi-select-input:disabled,
                    .dark .fi-textarea:disabled,
                    .dark .fi-fo-field-wrp input:disabled,
                    .dark .fi-fo-field-wrp select:disabled,
                    .dark .fi-fo-field-wrp textarea:disabled {
                        opacity: 1 !important;
                        -webkit-text-fill-color: rgb(243 244 246) !important;
                        color: rgb(243 244 246) !important;
                    }
                    .fi-fo-field-wrp-label,
                    .fi-ta-header-cell-label,
                    .fi-wi-stats-overview-stat-description,
                    .fi-fo-select .choices.is-disabled,
                    .fi-fo-select .choices.is-disabled .choices__inner,
                    .fi-fo-select .choices.is-disabled .choices__item {
                        opacity: 1 !important;
                    }
                    .dark .fi-fo-select .choices.is-disabled .choices__item {
                        color: rgb(243 244 246) !important;
                    }
                    /* Ensure light-mode badge labels remain high-contrast */
                    .fi-badge {
                        font-weight: 600;
                    }
                </style>
            HTML)
        );
    }
}
