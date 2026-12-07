<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function abortImport(string $message): never
{
    fwrite(STDERR, "Error: {$message}\n");
    exit(1);
}

$filePath = $argv[1] ?? '';
$apply = in_array('--apply', $argv, true);

if ($filePath === '' || !is_file($filePath)) {
    abortImport(
        'Indica la ruta de un archivo Excel existente. Ejemplo: php database/scripts/importar_bodega_camion.php "C:\\Users\\giuli\\Downloads\\Plantilla_Importacion_Camion_Importadora.xlsx"'
    );
}

if (count($argv) > 3 || ($argv[2] ?? '--apply') !== '--apply' && isset($argv[2])) {
    abortImport('Uso: php database/scripts/importar_bodega_camion.php "archivo.xlsx" [--apply]');
}

try {
    $sheet = Excel::toArray([], $filePath)[0] ?? [];
    if (count($sheet) < 2) {
        abortImport('El archivo no contiene filas de productos.');
    }

    $headers = array_map(
        fn ($value) => preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string) $value))),
        $sheet[0]
    );
    $requiredHeaders = ['codigo_inicial', 'codigo_convertido', 'descripcion', 'caracteristicas', 'total_unidades'];
    $headerIndexes = array_flip($headers);

    foreach ($requiredHeaders as $header) {
        if (!array_key_exists($header, $headerIndexes)) {
            abortImport("Falta la columna requerida '{$header}' en la primera fila.");
        }
    }

    $readCell = static function (array $row, string $column) use ($headerIndexes): mixed {
        return $row[$headerIndexes[$column]] ?? null;
    };
    $cellText = static function (mixed $value): string {
        if (is_int($value) || is_float($value)) {
            if (is_finite((float) $value) && floor((float) $value) === (float) $value) {
                return (string) (int) $value;
            }
        }

        return trim((string) ($value ?? ''));
    };

    $items = [];
    foreach (array_slice($sheet, 1, null, true) as $rowIndex => $row) {
        $convertedCode = $cellText($readCell($row, 'codigo_convertido'));
        $code = $convertedCode !== '' ? $convertedCode : $cellText($readCell($row, 'codigo_inicial'));
        $name = $cellText($readCell($row, 'descripcion'));
        $features = $cellText($readCell($row, 'caracteristicas'));
        $quantityValue = $readCell($row, 'total_unidades');

        if ($code === '' && $name === '' && trim((string) ($quantityValue ?? '')) === '') {
            continue;
        }

        $rowNumber = $rowIndex + 1;
        if (!preg_match('/^[A-Za-z0-9._-]{1,10}$/', $code)) {
            abortImport("Código no válido en la fila {$rowNumber}: '{$code}'.");
        }
        if ($name === '' || mb_strlen($name) > 255) {
            abortImport("Nombre vacío o mayor de 255 caracteres en la fila {$rowNumber}.");
        }
        if (!is_numeric($quantityValue) || (float) $quantityValue < 0 || floor((float) $quantityValue) !== (float) $quantityValue) {
            abortImport("Cantidad no entera o negativa en la fila {$rowNumber} (código '{$code}').");
        }
        if (isset($items[$code])) {
            abortImport("El código '{$code}' aparece más de una vez en la plantilla.");
        }

        $items[$code] = [
            'codigo' => $code,
            'nombre' => $name,
            'descripcion' => $features !== '' ? $features : $name,
            'cantidad_objetivo' => (int) $quantityValue,
        ];
    }

    if (count($items) !== 110) {
        abortImport('Se esperaban exactamente 110 productos; el archivo contiene ' . count($items) . '.');
    }

    $requiredMigration = '2026_12_01_000000_expand_product_import_fields';
    if (!DB::table('migrations')->where('migration', $requiredMigration)->exists()) {
        abortImport("La base de datos no registra la migración {$requiredMigration}. Ejecuta primero php artisan migrate.");
    }

    $bodegas = DB::table('bodegas')->get(['idbodega', 'nombrebodega'])->filter(
        fn ($bodega) => Str::lower(Str::ascii(trim($bodega->nombrebodega))) === 'bodega camion'
    )->values();

    if ($bodegas->count() !== 1) {
        abortImport('Se esperaba encontrar exactamente una bodega llamada Bodega Camión; encontradas: ' . $bodegas->count() . '.');
    }

    $bodegaId = $bodegas->first()->idbodega;
    $codes = array_keys($items);
    $totalUnits = array_sum(array_column($items, 'cantidad_objetivo'));
    $existingCodes = DB::table('productos')->whereIn('codigo', $codes)->pluck('codigo')->all();

    $productRows = [];
    foreach ($items as $item) {
        $productRows[] = [
            'codigo' => $item['codigo'],
            'nombre' => $item['nombre'],
            'descripcion' => $item['descripcion'],
            'cantidad' => 0,
            'tipoempaque' => 'Unidad',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    $buildPlan = static function () use ($bodegaId, $codes, $items): array {
        $masterStocks = DB::table('productos')->whereIn('codigo', $codes)->pluck('cantidad', 'codigo');
        $balances = DB::table('productos_bodega')
            ->where('bodega_id', $bodegaId)
            ->whereIn('producto_id', $codes)
            ->select('producto_id')
            ->selectRaw('SUM(CASE WHEN es_devolucion THEN -cantidad ELSE cantidad END) AS stock')
            ->groupBy('producto_id')
            ->pluck('stock', 'producto_id');

        $movements = [];
        $masterStockUpdates = [];
        $changedProducts = 0;
        foreach ($items as $code => $item) {
            $currentStock = (int) ($balances[$code] ?? 0);
            $delta = $item['cantidad_objetivo'] - $currentStock;

            if ($delta === 0) {
                continue;
            }

            $changedProducts++;
            $masterStock = (int) ($masterStocks[$code] ?? 0);

            if ($delta > 0) {
                $fromMaster = min($delta, $masterStock);
                $fromImport = $delta - $fromMaster;

                if ($fromMaster > 0) {
                    $movements[] = [
                        'producto_id' => $code,
                        'cantidad' => $fromMaster,
                        'es_devolucion' => false,
                        'tipo_movimiento' => 'envio_inicial',
                        'es_envio' => true,
                    ];
                    $masterStockUpdates[$code] = $masterStock - $fromMaster;
                }
                if ($fromImport > 0) {
                    $movements[] = [
                        'producto_id' => $code,
                        'cantidad' => $fromImport,
                        'es_devolucion' => false,
                        'tipo_movimiento' => 'inventario_inicial',
                        'es_envio' => false,
                    ];
                }
            } else {
                $returnedToMaster = -$delta;
                $movements[] = [
                    'producto_id' => $code,
                    'cantidad' => $returnedToMaster,
                    'es_devolucion' => true,
                    'tipo_movimiento' => 'ajuste_importacion',
                    'es_envio' => false,
                ];
                $masterStockUpdates[$code] = $masterStock + $returnedToMaster;
            }
        }

        return [
            'movements' => $movements,
            'master_stock_updates' => $masterStockUpdates,
            'changed_products' => $changedProducts,
        ];
    };

    $plan = $buildPlan();

    $databaseName = DB::connection()->getDatabaseName();
    fwrite(STDOUT, "Base de datos: {$databaseName}\n");
    fwrite(STDOUT, 'Bodega: Bodega Camión (ID ' . $bodegaId . ")\n");
    fwrite(STDOUT, 'Productos de la plantilla: ' . count($items) . "\n");
    fwrite(STDOUT, "Unidades objetivo: {$totalUnits}\n");
    fwrite(STDOUT, 'Productos nuevos en catálogo: ' . (count($items) - count($existingCodes)) . "\n");
    fwrite(STDOUT, 'Productos cuyo stock en Camión cambiaría: ' . $plan['changed_products'] . "\n");
    fwrite(STDOUT, 'Movimientos de ajuste a registrar: ' . count($plan['movements']) . "\n");

    if (!$apply) {
        fwrite(STDOUT, "Simulación solamente; no se guardaron cambios. Agrega --apply para ejecutar.\n");
        exit(0);
    }

    $appliedPlan = DB::transaction(function () use ($bodegaId, $codes, $items, $productRows, $buildPlan): array {
        DB::table('bodegas')->where('idbodega', $bodegaId)->lockForUpdate()->first();
        $plan = $buildPlan();

        DB::table('productos')->upsert(
            $productRows,
            ['codigo'],
            ['nombre', 'descripcion', 'tipoempaque', 'updated_at']
        );

        foreach ($plan['master_stock_updates'] as $code => $quantity) {
            DB::table('productos')->where('codigo', $code)->update([
                'cantidad' => $quantity,
                'updated_at' => now(),
            ]);
        }

        $hasMovementType = Schema::hasColumn('productos_bodega', 'tipo_movimiento');
        $hasIsShipment = Schema::hasColumn('productos_bodega', 'es_envio');
        $now = now();
        $movementRows = array_map(function (array $movement) use ($bodegaId, $hasMovementType, $hasIsShipment, $now): array {
            $row = [
                'bodega_id' => $bodegaId,
                'producto_id' => $movement['producto_id'],
                'cantidad' => $movement['cantidad'],
                'fecha' => $now->toDateString(),
                'es_devolucion' => $movement['es_devolucion'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasMovementType) {
                $row['tipo_movimiento'] = $movement['tipo_movimiento'];
            }
            if ($hasIsShipment) {
                $row['es_envio'] = $movement['es_envio'];
            }

            return $row;
        }, $plan['movements']);

        foreach (array_chunk($movementRows, 200) as $chunk) {
            DB::table('productos_bodega')->insert($chunk);
        }

        $finalBalances = DB::table('productos_bodega')
            ->where('bodega_id', $bodegaId)
            ->whereIn('producto_id', $codes)
            ->select('producto_id')
            ->selectRaw('SUM(CASE WHEN es_devolucion THEN -cantidad ELSE cantidad END) AS stock')
            ->groupBy('producto_id')
            ->pluck('stock', 'producto_id');

        foreach ($items as $code => $item) {
            if ((int) ($finalBalances[$code] ?? 0) !== $item['cantidad_objetivo']) {
                throw new RuntimeException("La verificación final no coincide para el código {$code}; se revirtió la transacción.");
            }
        }

        return $plan;
    });

    fwrite(STDOUT, 'Productos cuyo stock en Camión cambió: ' . $appliedPlan['changed_products'] . "\n");
    fwrite(STDOUT, 'Movimientos registrados: ' . count($appliedPlan['movements']) . "\n");
    fwrite(STDOUT, "Importación completada: los 110 códigos quedan con el stock indicado en la plantilla.\n");
} catch (Throwable $exception) {
    abortImport($exception->getMessage());
}
