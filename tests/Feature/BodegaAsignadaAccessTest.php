<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BodegaAsignadaAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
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

        Schema::create('bodegas', function ($table) {
            $table->id('idbodega');
            $table->string('nombrebodega');
            $table->timestamps();
        });
        Schema::create('productos', function ($table) {
            $table->string('codigo')->primary();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->string('tipoempaque')->nullable();
        });
        Schema::create('productos_bodega', function ($table) {
            $table->id();
            $table->unsignedBigInteger('bodega_id');
            $table->string('producto_id');
            $table->integer('cantidad');
            $table->date('fecha');
            $table->boolean('es_devolucion');
            $table->timestamps();
        });

        DB::table('bodegas')->insert([
            ['idbodega' => 64, 'nombrebodega' => 'Bodega Camión'],
            ['idbodega' => 65, 'nombrebodega' => 'Otra bodega'],
        ]);
    }

    private function vendedorAsignado(int $bodegaId): User
    {
        $user = new class extends User {
            public function can($abilities, $arguments = []): bool
            {
                return in_array($abilities, ['ver bodegas', 'ver ventas', 'registrar ventas', 'gestionar cuentas cobrar'], true);
            }

            public function esAdministrador(): bool
            {
                return false;
            }

            public function cargoNombre(): string
            {
                return 'Vendedor';
            }
        };

        $user->id = 1;
        $user->name = 'Vendedora';
        $user->email = 'vendedora@example.test';
        $user->setRelation('empleado', new Empleado(['idbodega' => $bodegaId]));
        $user->setRelation('roles', collect([new Role(['name' => 'Vendedor', 'guard_name' => 'web'])]));

        return $user;
    }

    public function test_vendedor_can_return_to_assigned_warehouse_from_sales(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('bodega.show', 64))
            ->assertOk()
            ->assertSee('Bodega Camión')
            ->assertDontSee(route('bodegas.index'));
    }

    public function test_vendedor_cannot_open_another_warehouse(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('bodega.show', 65))
            ->assertForbidden();
    }

    public function test_vendedor_cannot_list_warehouses_even_with_general_warehouse_permission(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('bodegas.index'))
            ->assertForbidden();
    }

    public function test_vendedor_cannot_open_another_warehouse_from_general_dashboard(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('home.bodega', 65))
            ->assertForbidden();
    }

    public function test_vendedor_cannot_open_sales_of_another_warehouse(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('venta.index.bodega', 65))
            ->assertForbidden();
    }

    public function test_vendedor_cannot_start_a_sale_in_another_warehouse(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('venta.create', 65))
            ->assertForbidden();
    }

    public function test_vendedor_cannot_export_sales_of_another_warehouse(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('ventas.exportar', ['bodega_id' => 65]))
            ->assertForbidden();
    }

    public function test_vendedor_is_redirected_from_global_sales_to_assigned_warehouse(): void
    {
        $this->actingAs($this->vendedorAsignado(64))
            ->get(route('venta.index'))
            ->assertRedirect(route('venta.index.bodega', 64));
    }

    public function test_vendedor_cannot_access_a_sale_from_another_warehouse(): void
    {
        $user = $this->vendedorAsignado(64);
        $venta = new Venta(['bodega_id' => 65]);

        $this->assertFalse(Gate::forUser($user)->allows('view', $venta));
        $this->assertFalse(Gate::forUser($user)->allows('update', $venta));
        $this->assertFalse(Gate::forUser($user)->allows('manageCuentasPorCobrar', $venta));
    }
}
