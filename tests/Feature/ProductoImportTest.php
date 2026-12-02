<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductoController;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ProductoImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('productos', function ($table) {
            $table->string('codigo', 10)->primary();
            $table->string('nombre', 255);
            $table->text('descripcion');
            $table->integer('cantidad');
            $table->string('tipoempaque')->nullable();
            $table->string('imagen')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_imports_large_sheets_using_batched_database_writes(): void
    {
        DB::table('productos')->insert([
            'codigo' => 'P0001',
            'nombre' => 'Nombre anterior',
            'descripcion' => 'Descripción anterior',
            'cantidad' => 1,
            'tipoempaque' => 'Unidad',
            'imagen' => 'imagen-existente.jpg',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rows = [['codigo', 'nombre', 'descripcion', 'cantidad']];
        for ($i = 1; $i <= 251; $i++) {
            $rows[] = [sprintf('P%04d', $i), "Producto {$i}", "Descripción {$i}", $i];
        }

        Excel::shouldReceive('toArray')->once()->andReturn([$rows]);

        $file = UploadedFile::fake()->create(
            'productos.xlsx',
            1,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $request = Request::create('/productos/import', 'POST', [], [], ['excel_file' => $file]);
        $insertQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$insertQueries) {
            if (str_contains(strtolower($query->sql), 'insert into "productos"')) {
                $insertQueries++;
            }
        });

        try {
            $response = app(ProductoController::class)->import($request);

            $this->assertSame(302, $response->getStatusCode());
            $this->assertSame(route('productos.index'), $response->headers->get('Location'));
            $this->assertSame(251, DB::table('productos')->count());
            $this->assertSame('Producto 1', DB::table('productos')->where('codigo', 'P0001')->value('nombre'));
            $this->assertSame('imagen-existente.jpg', DB::table('productos')->where('codigo', 'P0001')->value('imagen'));
            $this->assertSame(2, $insertQueries);
        } finally {
            @unlink($file->getPathname());
        }
    }
}
