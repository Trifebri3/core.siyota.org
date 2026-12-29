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
            ['code' => 'hub', 'name' => 'YOTA Hub', 'base_url' => 'https://hub.siyota.or.id', 'keycloak_client_id' => 'yota-hub'],
            ['code' => 'edu', 'name' => 'YOTA Edu', 'base_url' => 'https://edu.siyota.or.id', 'keycloak_client_id' => 'yota-edu'],
            ['code' => 'os', 'name' => 'YOTA OS', 'base_url' => 'https://os.siyota.or.id', 'keycloak_client_id' => 'yota-os'],
            ['code' => 'ruma', 'name' => 'YOTA RUMA', 'base_url' => 'https://ruma.siyota.or.id', 'keycloak_client_id' => 'yota-ruma'],
            // SIYOTA Internal Digital Workspace
            ['code' => 'access', 'name' => 'SIYOTA Access', 'base_url' => 'https://access.siyota.or.id', 'keycloak_client_id' => 'yota-access'],
            ['code' => 'adm', 'name' => 'SIYOTA ADM', 'base_url' => 'https://adm.siyota.or.id', 'keycloak_client_id' => 'yota-adm'],
            ['code' => 'p', 'name' => 'SIYOTA Short Link (P)', 'base_url' => 'https://p.siyota.or.id', 'keycloak_client_id' => 'yota-p'],
            ['code' => 'form', 'name' => 'SIYOTA FORM', 'base_url' => 'https://form.siyota.or.id', 'keycloak_client_id' => 'yota-form'],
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
            // SIYOTA Internal Workspace Permissions
            ['code' => 'workspace.access', 'module' => 'access', 'description' => 'Mengakses portal SIYOTA Internal Workspace'],
            ['code' => 'workspace.apps.assign', 'module' => 'access', 'description' => 'Menugaskan atau mencabut akses aplikasi internal pengguna'],
            ['code' => 'adm.documents.manage', 'module' => 'adm', 'description' => 'Mengelola surat digital dan tanda tangan elektronik ADM'],
            ['code' => 'links.manage', 'module' => 'p', 'description' => 'Membuat dan mengelola short link serta QR Code di P'],
            ['code' => 'forms.manage', 'module' => 'form', 'description' => 'Membuat, mengubah versi, dan mengelola formulir & workflow di FORM'],
            ['code' => 'forms.review', 'module' => 'form', 'description' => 'Memeriksa, menilai, dan menyetujui submission formulir'],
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
            // SIYOTA Internal Workspace Roles
            ['code' => 'executive_director', 'name' => 'Executive Director', 'scope_level' => 'global', 'permissions' => ['users.view', 'workspace.access', 'workspace.apps.assign', 'adm.documents.manage', 'links.manage', 'forms.manage', 'forms.review']],
            ['code' => 'executive_staff', 'name' => 'Executive Staff', 'scope_level' => 'organization', 'permissions' => ['workspace.access', 'adm.documents.manage', 'links.manage', 'forms.review']],
            ['code' => 'app_admin', 'name' => 'Application Administrator', 'scope_level' => 'organization', 'permissions' => ['workspace.access', 'workspace.apps.assign']],
            ['code' => 'form_manager', 'name' => 'Form Manager', 'scope_level' => 'contextual', 'permissions' => ['workspace.access', 'forms.manage', 'forms.review', 'links.manage']],
            ['code' => 'reviewer', 'name' => 'Reviewer', 'scope_level' => 'contextual', 'permissions' => ['workspace.access', 'forms.review']],
            ['code' => 'internal_user', 'name' => 'General Internal User', 'scope_level' => 'contextual', 'permissions' => ['workspace.access', 'links.manage']],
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
