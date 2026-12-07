<?php

namespace Tests\Feature;

use App\Http\Controllers\ClienteController;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Events\QueryExecuted;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ClienteImportTest extends TestCase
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

        Schema::create('clientes', function ($table) {
            $table->id();
            $table->string('nombres', 100);
            $table->string('apellidos', 100)->nullable();
            $table->string('cedula', 13)->unique();
            $table->string('direccion', 255)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('celular', 15)->nullable();
            $table->string('nombre_empresa', 200)->nullable();
            $table->string('tipo', 10)->nullable();
            $table->timestamps();
        });
        Schema::create('auditorias', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('modulo');
            $table->string('accion');
            $table->text('detalles');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function test_imports_only_client_fields_from_the_supplied_layout_and_skips_duplicates(): void
    {
        $rows = [
            ['Personas'],
            [],
            ['Tipo', 'RUC', 'Cédula', 'Razón Social', 'Nombre Comercial', 'Teléfonos', 'Dirección', 'Email', 'Es Cliente', 'Monto Crédito'],
            ['Natural', '1716028392001', '1716028392', 'ABAD TORRES LUZ', '', '', 'QUITO', 'LUZ@EXAMPLE.COM', 'Si', 500],
            ['Jurídica', '1792999960001', '', 'AGRICOLA ROSAS', 'EVERBLOOM', '063010986', '', 'ventas@example.com', 'Si', 999],
            ['Natural', '', '1716028392', 'REPETIDO', '', '', '', '', 'Si', 0],
            ['Natural', '', '1206853267', 'NO CLIENTE', '', '', '', '', 'No', 0],
            ['Natural', '', '1105540445', 'CORREO ERRÓNEO', '', '', '', 'correo-sin-arroba.com', 'Si', 0],
            ['Otra', '', '1105540446', 'TIPO ERRÓNEO', '', '', '', '', 'Si', 0],
        ];
        Excel::shouldReceive('toArray')->twice()->andReturn([$rows]);
        $file = UploadedFile::fake()->create('personas.xls', 1, 'application/vnd.ms-excel');
        $request = Request::create('/clientes/import', 'POST', [], [], ['excel_file' => $file]);
        $consultas = 0;
        $inserciones = 0;
        DB::listen(function (QueryExecuted $query) use (&$consultas, &$inserciones) {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'select "cedula" from "clientes"')) {
                $consultas++;
            }
            if (str_contains($sql, 'insert or ignore into "clientes"')) {
                $inserciones++;
            }
        });

        try {
            $response = app(ClienteController::class)->import($request);

            $this->assertSame(302, $response->getStatusCode());
            $this->assertSame(route('clientes.index'), $response->headers->get('Location'));
            $this->assertSame(2, DB::table('clientes')->count());
            $this->assertDatabaseHas('clientes', [
                'cedula' => '1716028392', 'nombres' => 'ABAD TORRES LUZ',
                'apellidos' => null, 'celular' => null, 'tipo' => 'Natural',
                'correo' => 'luz@example.com',
            ]);
            $this->assertDatabaseHas('clientes', [
                'cedula' => '1792999960001', 'nombre_empresa' => 'EVERBLOOM',
                'direccion' => null, 'tipo' => 'Jurídica',
            ]);
            $errores = $response->getSession()->get('import_errors');
            $this->assertCount(4, $errores);
            $this->assertStringContainsString("Fila 7: Es Cliente = 'No'", implode(' ', $errores));
            $this->assertStringContainsString("Fila 8: Email = 'correo-sin-arroba.com'", implode(' ', $errores));
            $this->assertStringContainsString("Fila 9: Tipo = 'Otra'", implode(' ', $errores));
            $this->assertStringNotContainsString('validation.', implode(' ', $errores));
            $this->assertSame(1, $consultas);
            $this->assertSame(1, $inserciones);

            $secondResponse = app(ClienteController::class)->import($request);
            $this->assertSame(302, $secondResponse->getStatusCode());
            $this->assertSame(2, DB::table('clientes')->count());
            $this->assertCount(6, $secondResponse->getSession()->get('import_errors'));
        } finally {
            @unlink($file->getPathname());
        }
    }
}
