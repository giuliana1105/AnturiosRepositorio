<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NotaAdminSolicitanteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        config([
            'app.env' => 'testing',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
            'permission.cache.store' => 'array',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        app(PermissionRegistrar::class)->initializeCache();
        (require database_path('migrations/2025_02_01_105524_create_permission_tables.php'))->up();

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email');
        });
        Schema::create('empleados', function ($table) {
            $table->string('nro_identificacion')->primary();
            $table->string('nombreemp');
            $table->string('apellidoemp');
            $table->string('email');
        });
        Schema::create('bodegas', function ($table) {
            $table->id('idbodega');
            $table->string('nombrebodega');
        });
        Schema::create('productos', function ($table) {
            $table->string('codigo')->primary();
            $table->string('nombre');
            $table->integer('cantidad');
        });
        Schema::create('tipo_nota', function ($table) {
            $table->string('codigo')->primary();
            $table->string('tiponota');
            $table->string('nro_identificacion');
            $table->unsignedBigInteger('idbodega');
            $table->date('fechanota');
            $table->timestamps();
        });
        Schema::create('detalle_tipo_nota', function ($table) {
            $table->id();
            $table->string('tipo_nota_id');
            $table->string('codigoproducto');
            $table->integer('cantidad');
            $table->timestamps();
        });
        Schema::create('transaccion_producto', function ($table) {
            $table->id();
            $table->string('tipo_nota_id');
            $table->string('estado');
        });
        Schema::create('auditorias', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('modulo');
            $table->string('accion');
            $table->text('detalles');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_07_000003_add_admin_solicitante_to_tipo_nota.php'))->up();

        DB::table('users')->insert(['id' => 1, 'name' => 'Administradora Principal', 'email' => 'admin@example.test']);
        DB::table('empleados')->insert(['nro_identificacion' => 'EMP2', 'nombreemp' => 'Otra', 'apellidoemp' => 'Persona', 'email' => 'otra@example.test']);
        DB::table('bodegas')->insert(['idbodega' => 64, 'nombrebodega' => 'Camión']);
        DB::table('productos')->insert(['codigo' => 'P1', 'nombre' => 'Producto', 'cantidad' => 100]);
    }

    private function admin(): User
    {
        $admin = new class extends User {
            public function esAdministrador(): bool { return true; }
            public function hasRole($roles, ?string $guard = null): bool { return $roles === 'Administrador'; }
            public function can($abilities, $arguments = []): bool { return true; }
            public function cargoNombre(): string { return 'Administrador'; }
        };
        $admin->id = 1;
        $admin->name = 'Administradora Principal';
        $admin->email = 'admin@example.test';
        $admin->setRelation('empleado', null);
        return $admin;
    }

    public function test_admin_note_uses_own_name_even_if_another_employee_id_is_submitted(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('tipoNota.create'))
            ->assertOk()
            ->assertSee('Administradora Principal')
            ->assertDontSee('Seleccione solicitante');

        $this->post(route('tipoNota.store'), [
            'tiponota' => 'ENVIO',
            'nro_identificacion' => 'EMP2',
            'idbodega' => '64',
            'codigoproducto' => ['P1'],
            'cantidad' => [1],
        ])->assertRedirect(route('tipoNota.index'));

        $this->assertDatabaseHas('tipo_nota', [
            'codigo' => 'TN-1',
            'nro_identificacion' => null,
            'solicitante_usuario_id' => 1,
            'solicitante_nombre' => 'Administradora Principal',
        ]);

        $this->put(route('tipoNota.update', 'TN-1'), [
            'tiponota' => 'ENVIO',
            'nro_identificacion' => 'EMP2',
            'idbodega' => '64',
            'codigoproducto' => ['P1'],
            'cantidad' => [2],
        ])->assertRedirect(route('tipoNota.index'));

        $this->assertDatabaseHas('tipo_nota', [
            'codigo' => 'TN-1',
            'nro_identificacion' => null,
            'solicitante_usuario_id' => 1,
            'solicitante_nombre' => 'Administradora Principal',
        ]);
    }
}
