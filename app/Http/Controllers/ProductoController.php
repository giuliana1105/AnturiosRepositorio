<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;

class ProductoController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Producto::class, 'producto');
    }

    /**
     * Muestra la lista de productos con búsqueda y paginación.
     */
    public function index(Request $request)
    {
        $query = Producto::query();

        if ($request->filled('search_codigo')) {
            $query->whereRaw('LOWER(codigo) LIKE ?', ['%' . strtolower(trim($request->search_codigo)) . '%']);
        }

        if ($request->filled('search_nombre')) {
            $query->whereRaw('LOWER(nombre) LIKE ?', ['%' . strtolower(trim($request->search_nombre)) . '%']);
        }

        if ($request->filled('tipoempaque')) {
            $query->where('tipoempaque', $request->tipoempaque);
        }

        $productos = $query->orderByDesc('created_at')->orderByDesc('codigo')->paginate(10)->appends($request->all());

        // Estadísticas y filtros para el panel KPI
        $totalProductos = Producto::count();
        $totalStock = (int) Producto::sum('cantidad');
        $productosStockBajo = Producto::where('cantidad', '<=', 10)->count();
        $empaquesDisponibles = Producto::distinct('tipoempaque')->whereNotNull('tipoempaque')->pluck('tipoempaque')->filter()->values();

        return view('producto.index', compact('productos', 'totalProductos', 'totalStock', 'productosStockBajo', 'empaquesDisponibles'));
    }

    /**
     * Muestra el formulario para crear un nuevo producto.
     */
    public function create()
    {
        return view('producto.create');
    }

    /**
     * Almacena un nuevo producto en la base de datos.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'codigo' => 'required|string|max:10',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'cantidad' => 'required|integer',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            // Elimina la validación de tipoempaque
        ]);

        $validatedData['tipoempaque'] = 'Unidad'; // Siempre "Unidad"
        
        $imagenUrl = null;
        if ($request->hasFile('imagen')) {
            $resultado = cloudinary()->uploadApi()->upload($request->file('imagen')->getRealPath(), [
                'folder' => 'productos_anturios'
            ]);
            $imagenUrl = $resultado['secure_url'];
        }

        try {
            DB::insert("
                INSERT INTO productos (codigo, nombre, descripcion, cantidad, tipoempaque, imagen, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $validatedData['codigo'],
                $validatedData['nombre'],
                $validatedData['descripcion'],
                $validatedData['cantidad'],
                $validatedData['tipoempaque'],
                $imagenUrl
            ]);

            \App\Helpers\AuditoriaHelper::registrar(
                'Productos',
                'Creación',
                "Creó el producto '{$validatedData['nombre']}' con código {$validatedData['codigo']} y stock inicial de {$validatedData['cantidad']} unidades"
            );

            return redirect()->route('productos.index')->with('success', 'Producto creado correctamente.');
        } catch (QueryException $e) {
            return $this->handleDatabaseException($e);
        }
    }

    public function edit($id)
    {
        $producto = Producto::findOrFail($id);
        return view('producto.edit', compact('producto'));
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'codigo' => 'required|string|max:10',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'cantidad' => 'required|integer|min:1',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $validatedData['tipoempaque'] = 'Unidad'; // Siempre "Unidad"
//envía a cloudinary
        if ($request->hasFile('imagen')) {
            $uploadedFileUrl = cloudinary()->uploadApi()->upload($request->file('imagen')->getRealPath(), [
                'folder' => 'anturios_productos'
            ]);
            $validatedData['imagen'] = $uploadedFileUrl['secure_url'];
        }

        try {
            $producto = Producto::findOrFail($id);
            $producto->update($validatedData);

            \App\Helpers\AuditoriaHelper::registrar(
                'Productos',
                'Edición',
                "Actualizó los datos del producto '{$producto->nombre}' (Código: {$producto->codigo})"
            );

            return redirect()->route('productos.index')->with('success', 'Producto actualizado correctamente.');
        } catch (QueryException $e) {
            return $this->handleDatabaseException($e);
        }
    }

    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);
        $nombre = $producto->nombre;
        $codigo = $producto->codigo;

        try {
            $producto->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23503' || str_contains($e->getMessage(), 'foreign key')) {
                return redirect()->route('productos.index')->with(
                    'error',
                    "No se puede eliminar el producto '{$nombre}' ({$codigo}) porque ya tiene movimientos, notas o ventas asociadas."
                );
            }
            return $this->handleDatabaseException($e);
        }

        \App\Helpers\AuditoriaHelper::registrar(
            'Productos',
            'Eliminación',
            "Eliminó el producto '{$nombre}' (Código: {$codigo})"
        );

        return redirect()->route('productos.index')->with('success', 'Producto eliminado correctamente.');
    }

    /**
     * Captura automáticamente los errores del trigger PostgreSQL y los muestra en Laravel.
     */
    private function handleDatabaseException(QueryException $e)
    {
        $errorMessage = $e->getMessage();

        // Extraer el mensaje exacto del trigger PostgreSQL
        if (preg_match("/ERROR:\s(.*?)\sCONTEXT:/", $errorMessage, $matches)) {
            return redirect()->back()->withInput()->with('error', trim($matches[1]));
        }

        return redirect()->back()->withInput()->with('error', 'Error inesperado en la base de datos.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls',
        ]);

        $file = $request->file('excel_file');
        $rows = Excel::toArray([], $file)[0] ?? [];
        if (count($rows) < 2) {
            return redirect()->back()->with('error', 'El archivo no contiene filas de productos para importar.');
        }

        $headers = array_map(function ($value) {
            return preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string) $value)));
        }, $rows[0]);
        $isTemplateFormat = in_array('codigo_inicial', $headers, true)
            && in_array('descripcion', $headers, true)
            && in_array('total_unidades', $headers, true);
        $headerIndexes = $isTemplateFormat ? array_flip($headers) : [];

        $errores = [];
        $importados = 0;
        $productosPendientes = [];
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }

            if ($isTemplateFormat) {
                $getValue = function ($column) use ($row, $headerIndexes) {
                    return isset($headerIndexes[$column]) ? ($row[$headerIndexes[$column]] ?? null) : null;
                };
                $codigoConvertido = trim((string) ($getValue('codigo_convertido') ?? ''));
                $descripcion = trim((string) ($getValue('descripcion') ?? ''));
                $caracteristicas = trim((string) ($getValue('caracteristicas') ?? ''));
                $imagen = trim((string) ($getValue('imagen') ?? ''));

                $data = [
                    'codigo' => $codigoConvertido !== '' ? $codigoConvertido : trim((string) ($getValue('codigo_inicial') ?? '')),
                    'nombre' => $descripcion,
                    'descripcion' => $caracteristicas !== '' ? $caracteristicas : $descripcion,
                    'cantidad' => $getValue('total_unidades'),
                    'tipoempaque' => 'Unidad',
                    'imagen' => $imagen !== '' ? $imagen : null,
                ];
            } else {
                // Mantener compatibilidad con el formato anterior de cuatro columnas.
                $data = [
                    'codigo' => $row[0] ?? null,
                    'nombre' => $row[1] ?? null,
                    'descripcion' => $row[2] ?? null,
                    'cantidad' => $row[3] ?? null,
                    'tipoempaque' => 'Unidad',
                ];
            }

            if (collect($data)->except(['tipoempaque'])->every(function ($value) {
                return $value === null || trim((string) $value) === '';
            })) {
                continue;
            }

            if (is_numeric($data['cantidad'] ?? null) && (float) $data['cantidad'] >= 0 && floor((float) $data['cantidad']) === (float) $data['cantidad']) {
                $data['cantidad'] = (int) $data['cantidad'];
            }

            $validator = Validator::make($data, [
                'codigo' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]+$/'],
                'nombre' => 'required|string|max:255',
                'descripcion' => 'required|string',
                'cantidad' => 'required|integer|min:0',
            ], [
                'codigo.required' => 'el código es obligatorio.',
                'codigo.max' => 'el código es muy largo (máximo :max caracteres).',
                'codigo.regex' => 'el código solo puede contener letras, números, puntos, guiones o guiones bajos.',
                'nombre.required' => 'el nombre / descripción es obligatorio.',
                'nombre.max' => 'el nombre es muy largo (máximo :max caracteres).',
                'descripcion.required' => 'la descripción es obligatoria.',
                'cantidad.required' => 'la cantidad es obligatoria.',
                'cantidad.integer' => 'la cantidad debe ser un número entero.',
                'cantidad.min' => 'la cantidad no puede ser negativa.',
            ]);

            if ($validator->fails()) {
                $errores[$index + 1] = "Fila " . ($index + 1) . " (código '{$data['codigo']}'): " . implode(' ', $validator->errors()->all());
                continue;
            }

            $productosPendientes[] = ['fila' => $index + 1, 'data' => $data];
            if (count($productosPendientes) === 250) {
                [$cantidadImportada, $erroresLote] = $this->guardarLoteImportacion($productosPendientes);
                $importados += $cantidadImportada;
                $errores += $erroresLote;
                $productosPendientes = [];
            }
        }

        if ($productosPendientes) {
            [$cantidadImportada, $erroresLote] = $this->guardarLoteImportacion($productosPendientes);
            $importados += $cantidadImportada;
            $errores += $erroresLote;
        }

        if ($errores) {
            ksort($errores);
            $mensaje = "Se importaron {$importados} productos. Incidencias:\n" . implode("\n", $errores);
            return redirect()->back()->with('error', $mensaje);
        }
        if ($importados === 0) {
            return redirect()->back()->with('error', 'No se encontraron filas válidas de productos para importar.');
        }
        return redirect()->route('productos.index')->with('success', "{$importados} productos importados correctamente.");
    }

    private function guardarLoteImportacion(array $productos): array
    {
        $datos = [];
        foreach ($productos as $producto) {
            $datos['codigo:' . $producto['data']['codigo']] = $producto['data'];
        }

        $columnas = array_keys($productos[0]['data']);
        $columnasActualizables = array_values(array_diff($columnas, ['codigo']));

        try {
            Producto::query()->upsert(array_values($datos), ['codigo'], $columnasActualizables);

            return [count($productos), []];
        } catch (QueryException $e) {
            $errores = [];
            $importados = 0;

            foreach ($productos as $producto) {
                $data = $producto['data'];

                try {
                    Producto::updateOrCreate(['codigo' => $data['codigo']], $data);
                    $importados++;
                } catch (QueryException $rowException) {
                    \Illuminate\Support\Facades\Log::warning('No se pudo importar un producto desde Excel.', [
                        'fila' => $producto['fila'],
                        'codigo' => $data['codigo'],
                        'exception' => $rowException->getMessage(),
                    ]);

                    $errores[$producto['fila']] = "Fila {$producto['fila']} (código '{$data['codigo']}'): "
                        . $this->motivoErrorImportacion($rowException, $data['codigo']);
                }
            }

            return [$importados, $errores];
        }
    }

    private function motivoErrorImportacion(QueryException $e, string $codigo): string
    {
        $mensaje = $e->getMessage();
        $sqlState = $e->getCode();

        if ($sqlState === '23505' || str_contains($mensaje, 'duplicate key') || str_contains($mensaje, 'unique')) {
            return "el código '{$codigo}' ya está registrado.";
        }
        if ($sqlState === '22001' || str_contains($mensaje, 'value too long')) {
            return 'el texto de alguna columna excede el largo máximo permitido en la base de datos (ejecuta la migración pendiente si aún no ampliaste los campos).';
        }
        if ($sqlState === '23502' || str_contains($mensaje, 'null value')) {
            return 'falta un dato obligatorio en la fila.';
        }
        if (preg_match("/ERROR:\s(.*?)(?:\sCONTEXT:|\s\(SQL:|$)/s", $mensaje, $matches)) {
            return trim($matches[1]);
        }

        return "error al guardar en base de datos ({$sqlState}).";
    }
}
