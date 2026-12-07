<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CrearUsuariosEmpleadosPruebaTest extends TestCase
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

        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/2025_08_31_000702_add_must_change_password_to_users_table.php'))->up();
        (require database_path('migrations/2025_02_01_105524_create_permission_tables.php'))->up();

        Schema::create('empleados', function ($table) {
            $table->string('nro_identificacion')->primary();
            $table->string('nombreemp');
            $table->string('apellidoemp');
            $table->string('email');
            $table->unsignedBigInteger('codigocargo');
        });

        DB::table('roles')->insert(['id' => 3, 'name' => 'Vendedor', 'guard_name' => 'web']);
        DB::table('empleados')->insert(array_map(fn (int $n) => [
            'nro_identificacion' => (string) (1002003000 + $n),
            'nombreemp' => 'Empleado',
            'apellidoemp' => 'Prueba',
            'email' => 'empleado.prueba' . str_pad((string) $n, 2, '0', STR_PAD_LEFT) . '@example.com',
            'codigocargo' => 3,
        ], range(1, 30)));
    }

    public function test_creates_hashed_users_with_the_employee_role_and_can_run_again(): void
    {
        $this->artisan('empleados:crear-usuarios-prueba')->assertExitCode(0);
        $this->assertDatabaseCount('users', 0);

        $this->artisan('empleados:crear-usuarios-prueba', ['--apply' => true])->assertExitCode(0);

        $this->assertDatabaseCount('users', 30);
        $this->assertDatabaseCount('model_has_roles', 30);
        $usuario = DB::table('users')->where('email', 'empleado.prueba01@example.com')->first();
        $this->assertTrue(Hash::check('1002003001', $usuario->password));
        $this->assertTrue((bool) $usuario->must_change_password);
        $this->assertDatabaseHas('model_has_roles', ['role_id' => 3, 'model_id' => $usuario->id]);

        $this->artisan('empleados:crear-usuarios-prueba', ['--apply' => true])->assertExitCode(0);
        $this->assertDatabaseCount('users', 30);
    }
}
