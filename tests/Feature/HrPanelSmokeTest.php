<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\StaffMember;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HrPanelSmokeTest extends TestCase
{
    public function test_all_hr_panel_pages_and_resources_render_http_200(): void
    {
        DB::beginTransaction();
        try {
            $role = Role::firstOrCreate(['name' => 'HR', 'guard_name' => 'web']);
            $hrUser = User::create([
                'name' => 'Smoke Test HR',
                'email' => 'hr.smoke.' . uniqid() . '@7rlogistics.local',
                'password' => bcrypt('password123'),
            ]);
            $hrUser->assignRole($role);

            $driver = Driver::first();
            $staff = StaffMember::create([
                'name' => 'Smoke Test Staff',
                'code' => 'STF-SMK-' . uniqid(),
                'department' => 'Operations',
                'job_title' => 'Coordinator',
                'salary' => 8000,
                'employment_start_date' => '2025-06-01',
                'max_loan_limit' => 4000,
            ]);

            $panel = Filament::getPanel('hr');
            Filament::setCurrentPanel($panel);

            $uris = ['/hr'];
            foreach ($panel->getResources() as $rc) {
                $uris[] = '/hr/' . $rc::getSlug();
            }
            if ($driver) {
                $uris[] = '/hr/drivers/' . $driver->id;
            }
            $uris[] = '/' . \App\Filament\Hr\Resources\StaffResource::getSlug() . '/' . $staff->id;
            $uris[count($uris) - 1] = '/hr/' . \App\Filament\Hr\Resources\StaffResource::getSlug() . '/' . $staff->id;

            $failures = [];
            foreach ($uris as $uri) {
                $res = $this->actingAs($hrUser)->get($uri);
                if ($res->getStatusCode() !== 200) {
                    $ex = $res->exception
                        ? get_class($res->exception) . ': ' . $res->exception->getMessage() . ' @ ' . basename($res->exception->getFile()) . ':' . $res->exception->getLine()
                        : '';
                    $failures[] = "[{$res->getStatusCode()}] {$uri} {$ex}";
                }
            }

            $this->assertEmpty($failures, "HR panel failures:\n" . implode("\n", $failures));
        } finally {
            DB::rollBack();
        }
    }
}
