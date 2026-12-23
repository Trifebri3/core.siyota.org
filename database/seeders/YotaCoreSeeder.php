<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class YotaCoreSeeder extends Seeder
{
    public function run(): void
    {
        Organization::updateOrCreate(
            ['slug' => 'yayasan-yota'],
            [
                'name' => 'Yayasan Yota Wujudkan Asa',
                'type' => 'foundation',
                'description' => 'Organisasi induk YOTA Digital Ecosystem',
                'status' => 'active',
            ]
        );

        $applications = [
            ['code' => 'hub', 'name' => 'YOTA Hub', 'base_url' => 'https://hub.siyota.org', 'keycloak_client_id' => 'yota-hub'],
            ['code' => 'edu', 'name' => 'YOTA Edu', 'base_url' => 'https://edu.siyota.org', 'keycloak_client_id' => 'yota-edu'],
            ['code' => 'os', 'name' => 'YOTA OS', 'base_url' => 'https://os.siyota.org', 'keycloak_client_id' => 'yota-os'],
            ['code' => 'ruma', 'name' => 'YOTA RUMA', 'base_url' => 'https://ruma.siyota.org', 'keycloak_client_id' => 'yota-ruma'],
        ];

        foreach ($applications as $app) {
            Application::updateOrCreate(['code' => $app['code']], $app + ['status' => 'active']);
        }

        $permissions = [
            ['code' => 'users.view', 'module' => 'users', 'description' => 'Melihat daftar dan profil pengguna'],
            ['code' => 'users.manage', 'module' => 'users', 'description' => 'Membuat, mengubah, dan menangguhkan pengguna'],
            ['code' => 'memberships.approve', 'module' => 'memberships', 'description' => 'Menyetujui, menolak, atau menangguhkan keanggotaan'],
            ['code' => 'organizations.manage', 'module' => 'organizations', 'description' => 'Mengelola struktur organisasi dan unit'],
            ['code' => 'roles.assign', 'module' => 'authorization', 'description' => 'Memberikan atau mencabut role pengguna'],
            ['code' => 'events.manage', 'module' => 'hub', 'description' => 'Mengelola event dan pendaftaran'],
            ['code' => 'courses.manage', 'module' => 'edu', 'description' => 'Mengelola kelas, materi, dan penilaian'],
            ['code' => 'projects.manage', 'module' => 'os', 'description' => 'Mengelola proyek dan milestone'],
            ['code' => 'tasks.assign', 'module' => 'os', 'description' => 'Menugaskan anggota pada task proyek'],
            ['code' => 'reports.submit', 'module' => 'os', 'description' => 'Mengirimkan laporan proyek dan lapangan'],
            ['code' => 'farmers.manage', 'module' => 'ruma', 'description' => 'Mengelola data petani dan lahan di area tugas'],
            ['code' => 'ruma.assistance.create', 'module' => 'ruma', 'description' => 'Mencatat sesi pendampingan pertanian'],
        ];

        $permissionModels = [];
        foreach ($permissions as $perm) {
            $permissionModels[$perm['code']] = Permission::updateOrCreate(['code' => $perm['code']], $perm);
        }

        $roles = [
            ['code' => 'super_admin', 'name' => 'Super Admin', 'scope_level' => 'global', 'permissions' => array_keys($permissionModels)],
            ['code' => 'foundation_admin', 'name' => 'Foundation Admin', 'scope_level' => 'global', 'permissions' => ['users.view', 'users.manage', 'memberships.approve', 'organizations.manage', 'roles.assign', 'events.manage']],
            ['code' => 'unit_admin', 'name' => 'Unit Admin', 'scope_level' => 'organization', 'permissions' => ['users.view', 'memberships.approve', 'events.manage']],
            ['code' => 'program_manager', 'name' => 'Program Manager', 'scope_level' => 'contextual', 'permissions' => ['projects.manage', 'reports.submit']],
            ['code' => 'project_manager', 'name' => 'Project Manager', 'scope_level' => 'contextual', 'permissions' => ['projects.manage', 'tasks.assign', 'reports.submit']],
            ['code' => 'facilitator', 'name' => 'Facilitator', 'scope_level' => 'contextual', 'permissions' => ['reports.submit', 'farmers.manage', 'ruma.assistance.create']],
            ['code' => 'instructor', 'name' => 'Instructor', 'scope_level' => 'contextual', 'permissions' => ['courses.manage']],
            ['code' => 'mentor', 'name' => 'Mentor', 'scope_level' => 'contextual', 'permissions' => ['reports.submit']],
            ['code' => 'participant', 'name' => 'Participant', 'scope_level' => 'contextual', 'permissions' => []],
            ['code' => 'volunteer', 'name' => 'Volunteer', 'scope_level' => 'contextual', 'permissions' => ['reports.submit']],
            ['code' => 'viewer', 'name' => 'Viewer', 'scope_level' => 'contextual', 'permissions' => []],
        ];

        foreach ($roles as $roleData) {
            $permCodes = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::updateOrCreate(
                ['code' => $roleData['code']],
                $roleData + ['is_system' => true]
            );

            $role->permissions()->sync(
                collect($permCodes)->map(fn (string $code) => $permissionModels[$code]->id)->all()
            );
        }
    }
}
