<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (RolePermissionSeeder::MODULES as $slug => $modules) {
                $role = Role::firstOrCreate(['slug' => $slug], ['name' => Str::headline($slug)]);

                if ($role->wasRecentlyCreated) {
                    RolePermissionSeeder::assignDefaults($role, $modules);
                }
            }
        });
    }
}
