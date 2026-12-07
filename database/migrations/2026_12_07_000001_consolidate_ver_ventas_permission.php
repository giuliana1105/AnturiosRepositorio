<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');

        DB::transaction(function () use ($tables) {
            $legacyPermissions = DB::table($tables['permissions'])
                ->where('name', 'ver_ventas')
                ->get();

            foreach ($legacyPermissions as $legacy) {
                $current = DB::table($tables['permissions'])
                    ->where('name', 'ver ventas')
                    ->where('guard_name', $legacy->guard_name)
                    ->first();

                if ($current === null) {
                    DB::table($tables['permissions'])
                        ->where('id', $legacy->id)
                        ->update(['name' => 'ver ventas']);
                    continue;
                }

                foreach ([$tables['role_has_permissions'], $tables['model_has_permissions']] as $pivotTable) {
                    $assignments = DB::table($pivotTable)
                        ->where('permission_id', $legacy->id)
                        ->get()
                        ->map(function ($assignment) use ($current) {
                            $row = (array) $assignment;
                            $row['permission_id'] = $current->id;
                            return $row;
                        })
                        ->all();

                    if ($assignments !== []) {
                        DB::table($pivotTable)->insertOrIgnore($assignments);
                    }
                }

                DB::table($tables['permissions'])->where('id', $legacy->id)->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // La consolidación de permisos no se revierte para no perder asignaciones.
    }
};
