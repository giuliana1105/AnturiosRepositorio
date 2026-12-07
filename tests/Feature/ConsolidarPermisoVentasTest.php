<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ConsolidarPermisoVentasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'permission.cache.store' => 'array',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        app(PermissionRegistrar::class)->initializeCache();
        (require database_path('migrations/2025_02_01_105524_create_permission_tables.php'))->up();
    }

    public function test_legacy_permission_is_merged_without_losing_role_or_user_assignments(): void
    {
        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'ver ventas', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'ver_ventas', 'guard_name' => 'web'],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Administrador', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'Vendedor', 'guard_name' => 'web'],
        ]);
        DB::table('role_has_permissions')->insert([
            ['permission_id' => 1, 'role_id' => 1],
            ['permission_id' => 2, 'role_id' => 1],
            ['permission_id' => 2, 'role_id' => 2],
        ]);
        DB::table('model_has_permissions')->insert([
            'permission_id' => 2,
            'model_type' => 'App\\Models\\User',
            'model_id' => 10,
        ]);

        (require database_path('migrations/2026_12_07_000001_consolidate_ver_ventas_permission.php'))->up();

        $this->assertDatabaseCount('permissions', 1);
        $this->assertDatabaseHas('permissions', ['id' => 1, 'name' => 'ver ventas']);
        $this->assertDatabaseCount('role_has_permissions', 2);
        $this->assertDatabaseHas('role_has_permissions', ['permission_id' => 1, 'role_id' => 2]);
        $this->assertDatabaseHas('model_has_permissions', ['permission_id' => 1, 'model_id' => 10]);
    }

    public function test_legacy_permission_is_renamed_when_canonical_permission_is_missing(): void
    {
        DB::table('permissions')->insert(['id' => 2, 'name' => 'ver_ventas', 'guard_name' => 'web']);

        (require database_path('migrations/2026_12_07_000001_consolidate_ver_ventas_permission.php'))->up();

        $this->assertDatabaseHas('permissions', ['id' => 2, 'name' => 'ver ventas']);
        $this->assertDatabaseMissing('permissions', ['name' => 'ver_ventas']);
    }
}
