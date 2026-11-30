<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SetPermissionRoleIndustri extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleIds = DB::table('ms_roles')->whereIn('code', [
            'industri',
            'akademisi',
            'instansi',
        ])->pluck('id')->toArray();

        if (empty($roleIds)) {
            echo "No roles found for the specified codes.\n";
            return;
        }

        $permissionIds = DB::table('ms_permissions')->whereIn('code', [
            'dashboard.read',
            'project.create',
            'project.read',
            'project.update',
            'project.delete',
        ])->pluck('id')->toArray();

        if (empty($permissionIds)) {
            echo "No permissions found for the specified codes.\n";
            return;
        }

        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('ms_role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (! $exists) {
                    DB::table('ms_role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        echo "Permissions assigned to roles: industri, akademisi, instansi.\n";
    }
}
