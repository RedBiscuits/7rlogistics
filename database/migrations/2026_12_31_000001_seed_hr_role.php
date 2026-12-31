<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate([
            'name' => 'HR',
            'guard_name' => 'web',
        ]);
    }

    public function down(): void
    {
        // Keep HR role intact on rollback to avoid breaking assigned users
    }
};
