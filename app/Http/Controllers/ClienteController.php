<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cliente;
use App\Helpers\AuditoriaHelper;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $tipo = $request->input('tipo');

        $clientesQuery = Cliente::query()
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nombres', 'ilike', "%{$search}%")
                      ->orWhere('apellidos', 'ilike', "%{$search}%")
                      ->orWhere('cedula', 'like', "%{$search}%")
                      ->orWhere('nombre_empresa', 'ilike', "%{$search}%")
                      ->orWhere('celular', 'like', "%{$search}%")
                      ->orWhere('correo', 'ilike', "%{$search}%");
                });
            })
            ->when($tipo === 'empresa', function ($query) {
                return $query->where(function ($q) {
                    $q->where('tipo', 'Jurídica')->orWhere(function ($legacy) {
                        $legacy->whereNull('tipo')->whereNotNull('nombre_empresa')->where('nombre_empresa', '!=', '');
                    });
                });
            })
            ->when($tipo === 'personal', function ($query) {
                return $query->where(function ($q) {
                    $q->where('tipo', 'Natural')->orWhere(function ($legacy) {
                        $legacy->whereNull('tipo')->where(function ($name) {
                            $name->whereNull('nombre_empresa')->orWhere('nombre_empresa', '');
                        });
                    });
                });
            })
            ->withCount('ventas')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $clientes = $clientesQuery->paginate(10);

        // Métricas KPI ejecutivas
        $totalClientes = Cliente::count();
        $clientesEmpresa = Cliente::where('tipo', 'Jurídica')->orWhere(function ($query) {
            $query->whereNull('tipo')->whereNotNull('nombre_empresa')->where('nombre_empresa', '!=', '');
        })->count();
        $totalVentas = \App\Models\Venta::whereNotNull('cliente_id')->count();
        $totalFacturado = \App\Models\Venta::whereNotNull('cliente_id')->sum('total_venta');

        return view('clientes.index', compact('clientes', 'search', 'tipo', 'totalClientes', 'clientesEmpresa', 'totalVentas', 'totalFacturado'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    private function validarIdentificacion(string $cedula): ?string
    {
        $num = trim($cedula);
        if (!preg_match('/^\d{10}(\d{3})?$/', $num)) {
            return 'La identificación debe contener 10 dígitos numéricos para Cédula o 13 dígitos para RUC.';
        }
        return null;
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombres'        => 'required|string|max:100',
            'apellidos'      => 'required|string|max:100',
            'cedula'         => 'required|string|min:10|max:13|unique:clientes,cedula',
            'direccion'      => 'required|string|max:255',
            'correo'         => 'nullable|email|max:150',
            'celular'        => 'required|string|max:15',
            'nombre_empresa' => 'nullable|string|max:200',
            'tipo'           => ['required', Rule::in(['Natural', 'Jurídica'])],
        ]);

        if ($errorId = $this->validarIdentificacion($request->cedula)) {
            return back()->withInput()->with('error', $errorId)->withErrors(['cedula' => $errorId]);
        }

        try {
            $cliente = Cliente::create([
                'nombres'        => trim($request->nombres),
                'apellidos'      => trim($request->apellidos),
                'cedula'         => trim($request->cedula),
                'direccion'      => trim($request->direccion),
                'correo'         => $request->correo ? trim(strtolower($request->correo)) : null,
                'celular'        => trim($request->celular),
                'nombre_empresa' => $request->nombre_empresa ? trim($request->nombre_empresa) : null,
                'tipo'           => $request->tipo,
            ]);

            AuditoriaHelper::registrar(
                'Clientes',
                'Creación',
                "Registró al nuevo cliente '{$cliente->nombre_completo}' con identificación '{$cliente->cedula}'"
            );

            return redirect()->route('clientes.index')->with('success', 'Cliente registrado exitosamente.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Ocurrió un error al guardar el cliente: ' . $e->getMessage());
        }
    }

    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xls,xlsx|max:5120',
        ]);

        try {
            $rows = Excel::toArray([], $request->file('excel_file'))[0] ?? [];
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo leer el archivo Excel. Comprueba que sea un .xls o .xlsx válido.');
        }

        if (count($rows) > 5000) {
            return back()->with('error', 'El archivo supera el límite de 5.000 filas. Divídelo en archivos más pequeños.');
        }

        $aliases = [
            'tipo' => ['tipo'],
            'ruc' => ['ruc'],
            'cedula' => ['cedula', 'cedulaoruc', 'identificacion'],
            'razon_social' => ['razonsocial', 'nombres', 'nombrecompleto'],
            'nombre_comercial' => ['nombrecomercial', 'nombreempresa'],
            'telefono' => ['telefonos', 'telefono', 'celular'],
            'direccion' => ['direccion'],
            'correo' => ['email', 'correo', 'correoelectronico'],
            'es_cliente' => ['escliente'],
        ];

        $headerRow = null;
        $columns = [];
        foreach (array_slice($rows, 0, 10, true) as $index => $row) {
            $normalized = array_map(fn ($value) => $this->normalizarEncabezado($value), $row);
            foreach ($aliases as $field => $names) {
                foreach ($names as $name) {
                    $position = array_search($name, $normalized, true);
                    if ($position !== false) {
                        $columns[$field] = $position;
                        break;
                    }
                }
            }
            if (isset($columns['tipo'], $columns['razon_social']) && (isset($columns['cedula']) || isset($columns['ruc']))) {
                $headerRow = $index;
                break;
            }
            $columns = [];
        }

        if ($headerRow === null) {
            return back()->with('error', 'No se encontraron los encabezados Tipo, Razón Social y Cédula o RUC en las primeras 10 filas.');
        }

        $value = function (array $row, string $field) use ($columns): string {
            return isset($columns[$field]) ? trim((string) ($row[$columns[$field]] ?? '')) : '';
        };

        $omitidos = [];
        $identificaciones = [];
        $pendientes = [];
        foreach (array_slice($rows, $headerRow + 1, null, true) as $index => $row) {
            if (collect($row)->every(fn ($cell) => trim((string) $cell) === '')) {
                continue;
            }
            $fila = $index + 1;
            if (isset($columns['es_cliente']) && !in_array(mb_strtolower($value($row, 'es_cliente')), ['si', 'sí', '1', 'true'], true)) {
                $omitidos[] = "Fila {$fila}: Es Cliente = " . $this->valorParaAviso($value($row, 'es_cliente')) . "; solo se importan filas marcadas como 'Si'.";
                continue;
            }

            $tipoTexto = mb_strtolower($value($row, 'tipo'));
            $tipo = $tipoTexto === 'jurídica' || $tipoTexto === 'juridica' ? 'Jurídica'
                : ($tipoTexto === 'natural' ? 'Natural' : '');
            $cedula = $tipo === 'Jurídica' ? $value($row, 'ruc') : $value($row, 'cedula');
            if ($cedula === '' && $tipo === 'Natural') {
                $cedula = $value($row, 'ruc');
            }
            $razonSocial = $value($row, 'razon_social');
            $correo = $value($row, 'correo');
            $data = [
                'tipo' => $tipo,
                'cedula' => $cedula,
                'nombres' => $razonSocial,
                'apellidos' => null,
                'nombre_empresa' => $tipo === 'Jurídica' ? ($value($row, 'nombre_comercial') ?: $razonSocial) : null,
                'celular' => $value($row, 'telefono') ?: null,
                'direccion' => $value($row, 'direccion') ?: null,
                'correo' => $correo !== '' ? mb_strtolower($correo) : null,
            ];

            $validator = Validator::make($data, [
                'tipo' => ['required', Rule::in(['Natural', 'Jurídica'])],
                'cedula' => ['required', 'regex:/^\d{10}(\d{3})?$/'],
                'nombres' => 'required|string|max:100',
                'nombre_empresa' => 'nullable|string|max:200',
                'celular' => 'nullable|string|max:15',
                'direccion' => 'nullable|string|max:255',
                'correo' => 'nullable|email|max:150',
            ], [
                'tipo.required' => 'Tipo = ' . $this->valorParaAviso($value($row, 'tipo')) . '; solo se admite Natural o Jurídica.',
                'tipo.in' => 'Tipo = ' . $this->valorParaAviso($value($row, 'tipo')) . '; solo se admite Natural o Jurídica.',
                'cedula.required' => 'falta la Cédula o RUC.',
                'cedula.regex' => 'Cédula/RUC = ' . $this->valorParaAviso($cedula) . '; debe tener 10 o 13 dígitos numéricos.',
                'nombres.required' => 'falta Razón Social o nombre del cliente.',
                'nombres.max' => 'Razón Social supera los 100 caracteres permitidos.',
                'nombre_empresa.max' => 'Nombre Comercial supera los 200 caracteres permitidos.',
                'celular.max' => 'Teléfonos supera los 15 caracteres permitidos: ' . $this->valorParaAviso($data['celular']),
                'direccion.max' => 'Dirección supera los 255 caracteres permitidos.',
                'correo.email' => 'Email = ' . $this->valorParaAviso($correo) . '; el correo electrónico no tiene un formato válido.',
                'correo.max' => 'Email supera los 150 caracteres permitidos.',
            ]);
            if ($validator->fails()) {
                $omitidos[] = "Fila {$fila}: " . implode(' ', $validator->errors()->all());
                continue;
            }
            if (isset($identificaciones[$cedula])) {
                $omitidos[] = "Fila {$fila}: Cédula/RUC = '{$cedula}' está duplicada dentro del Excel.";
                continue;
            }
            $identificaciones[$cedula] = true;
            $pendientes[] = ['fila' => $fila, 'data' => $data];
        }

        try {
            $existentes = [];
            foreach (array_chunk(array_keys($identificaciones), 500) as $grupo) {
                foreach (Cliente::whereIn('cedula', $grupo)->pluck('cedula') as $cedula) {
                    $existentes[$cedula] = true;
                }
            }

            $registros = [];
            $fecha = now();
            foreach ($pendientes as $pendiente) {
                $cedula = $pendiente['data']['cedula'];
                if (isset($existentes[$cedula])) {
                    $omitidos[] = "Fila {$pendiente['fila']}: Cédula/RUC = '{$cedula}' ya existe en la base de clientes.";
                    continue;
                }
                $registros[] = [
                    'fila' => $pendiente['fila'],
                    'data' => $pendiente['data'] + ['created_at' => $fecha, 'updated_at' => $fecha],
                ];
            }

            $importados = 0;
            foreach (array_chunk($registros, 250) as $lote) {
                $guardados = DB::table('clientes')->insertOrIgnore(array_column($lote, 'data'));
                $importados += $guardados;
                if ($guardados < count($lote)) {
                    $idsInsertados = DB::table('clientes')
                        ->whereIn('cedula', array_column(array_column($lote, 'data'), 'cedula'))
                        ->where('created_at', $fecha)
                        ->pluck('cedula')
                        ->flip();
                    foreach ($lote as $registro) {
                        $cedula = $registro['data']['cedula'];
                        if (!$idsInsertados->has($cedula)) {
                            $omitidos[] = "Fila {$registro['fila']}: Cédula/RUC = '{$cedula}' se registró simultáneamente y no se duplicó.";
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            return redirect()->route('clientes.index')->with('error',
                'No se completó la importación por un problema de conexión con la base de datos. Puedes volver a subir el archivo: los clientes ya guardados se omitirán.');
        }

        if ($importados > 0) {
            AuditoriaHelper::registrar('Clientes', 'Importación', "Importó {$importados} clientes desde Excel.");
        }

        return redirect()->route('clientes.index')
            ->with('success', "Importación terminada: {$importados} clientes registrados y " . count($omitidos) . ' filas omitidas.')
            ->with('import_errors', $omitidos);
    }

    private function normalizarEncabezado($value): string
    {
        $text = mb_strtolower(trim((string) $value));
        $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
        return preg_replace('/[^a-z0-9]/', '', $text);
    }

    private function valorParaAviso($value): string
    {
        $text = trim((string) $value);
        return $text === '' ? '(vacío)' : "'" . mb_strimwidth($text, 0, 80, '…') . "'";
    }

    public function show($id)
    {
        $cliente = Cliente::with([
            'ventas' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            'ventas.bodega',
            'ventas.detalles',
        ])->findOrFail($id);
        $totalComprado = $cliente->ventas->sum('total_venta');
        
        return view('clientes.show', compact('cliente', 'totalComprado'));
    }

    public function edit($id)
    {
        $cliente = Cliente::findOrFail($id);
        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, $id)
    {
        $cliente = Cliente::findOrFail($id);

        $request->validate([
            'nombres'        => 'required|string|max:100',
            'apellidos'      => 'required|string|max:100',
            'cedula'         => ['required', 'string', 'min:10', 'max:13', Rule::unique('clientes', 'cedula')->ignore($cliente->id)],
            'direccion'      => 'required|string|max:255',
            'correo'         => 'nullable|email|max:150',
            'celular'        => 'required|string|max:15',
            'nombre_empresa' => 'nullable|string|max:200',
            'tipo'           => ['required', Rule::in(['Natural', 'Jurídica'])],
        ]);

        if ($errorId = $this->validarIdentificacion($request->cedula)) {
            return back()->withInput()->with('error', $errorId)->withErrors(['cedula' => $errorId]);
        }

        try {
            $cliente->update([
                'nombres'        => trim($request->nombres),
                'apellidos'      => trim($request->apellidos),
                'cedula'         => trim($request->cedula),
                'direccion'      => trim($request->direccion),
                'correo'         => $request->correo ? trim(strtolower($request->correo)) : null,
                'celular'        => trim($request->celular),
                'nombre_empresa' => $request->nombre_empresa ? trim($request->nombre_empresa) : null,
                'tipo'           => $request->tipo,
            ]);

            AuditoriaHelper::registrar(
                'Clientes',
                'Edición',
                "Actualizó los datos del cliente '{$cliente->nombre_completo}' (ID: {$cliente->id})"
            );

            return redirect()->route('clientes.index')->with('success', 'Cliente actualizado exitosamente.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Ocurrió un error al actualizar el cliente: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $cliente = Cliente::findOrFail($id);

        if ($cliente->ventas()->exists()) {
            return redirect()->route('clientes.index')->with('error', 'No se puede eliminar el cliente porque tiene ventas asociadas en el sistema.');
        }

        $nombre = $cliente->nombre_completo;
        $cedula = $cliente->cedula;

        $cliente->delete();

        AuditoriaHelper::registrar(
            'Clientes',
            'Eliminación',
            "Eliminó al cliente '{$nombre}' (Identificación: {$cedula})"
        );

        return redirect()->route('clientes.index')->with('success', 'Cliente eliminado exitosamente.');
    }

    /**
     * Endpoint API para búsqueda rápida de clientes (Select2 o Autocomplete)
     */
    public function buscar(Request $request)
    {
        $q = $request->input('q', '');
        $clientes = Cliente::query()
            ->when($q, function ($query, $q) {
                return $query->where('nombres', 'ilike', "%{$q}%")
                    ->orWhere('apellidos', 'ilike', "%{$q}%")
                    ->orWhere('cedula', 'like', "%{$q}%")
                    ->orWhere('nombre_empresa', 'ilike', "%{$q}%");
            })
            ->limit(20)
            ->get(['id', 'nombres', 'apellidos', 'cedula', 'nombre_empresa', 'celular', 'direccion']);

        return response()->json($clientes);
    }
}

