<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BusinessSetting;
use App\Models\StaffUser;
use App\Support\AuthRoleProvisioner;
use App\Support\Themes\PlumberThemePreset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OwnerAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'owner@example.test');
        $password = (string) env('ADMIN_PASSWORD', 'ChangeMe!2026');

        AuthRoleProvisioner::seedStaffRoles();

        BusinessSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Demo Plumbing Co',
                'settings' => PlumberThemePreset::settings('Demo Plumbing Co', 'شركة السباكة التجريبية', 'bn'),
            ],
        );

        $branch = Branch::query()->firstOrCreate(
            ['code' => 'ruh-main'],
            ['name' => 'Riyadh Service Center', 'name_ar' => 'مركز الرياض'],
        );

        // Use updateOrCreate (not firstOrCreate) so that changing ADMIN_EMAIL /
        // ADMIN_PASSWORD in .env and re-seeding actually applies the new
        // credentials. firstOrCreate silently ignored env changes, which made
        // login appear to reject valid credentials.
        $owner = StaffUser::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Owner',
                'password' => Hash::make($password),
                'branch_id' => $branch->id,
                'is_active' => true,
            ],
        );

        if (! $owner->hasRole('owner')) {
            $owner->assignRole('owner');
        }
    }
}
