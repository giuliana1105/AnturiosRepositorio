<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Bodega;
use App\Models\Producto;
use App\Models\Cliente;
use App\Models\Venta; // Nuevo modelo para cabecera
use App\Models\DetalleVentaBodega; // Nuevo modelo para detalle
use App\Models\Abono;
use Barryvdh\DomPDF\Facade\Pdf;

class VentaBodegaController extends Controller
{
    public function create($bodega_id)
    {
        @set_time_limit(120);
        $this->authorize('create', \App\Models\Venta::class);

        $bodega = Bodega::findOrFail($bodega_id);
        $this->authorize('view', $bodega);

        // Calcula el próximo número de venta SOLO para esta bodega
        $nroVenta = \App\Models\Venta::where('bodega_id', $bodega_id)->max('nro_venta');
        $nroVenta = $nroVenta ? $nroVenta + 1 : 1;

        // Solo productos con stock en la bodega
        // Optimizado con JOIN para evitar N+1 queries
        $productos = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->select(
                'p.codigo',
                'p.nombre',
                'p.tipoempaque',
                DB::raw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) as stock')
            )
            ->where('pb.bodega_id', $bodega_id)
            ->groupBy('p.codigo', 'p.nombre', 'p.tipoempaque')
            ->havingRaw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) > 0')
            ->get()
            ->map(fn($row) => [
                'codigo' => $row->codigo,
                'nombre' => $row->nombre,
                'stock'  => (int) $row->stock,
                'tipoempaque' => $row->tipoempaque ?? 'Unidad',
            ]);

        $clientes = Cliente::orderBy('nombres')->orderBy('apellidos')->get();

        return view('venta.create', compact('bodega', 'productos', 'nroVenta', 'clientes'));
    }

    public function store(Request $request, $bodega_id)
    {
        @set_time_limit(120);
        $this->authorize('create', \App\Models\Venta::class);
        $this->authorize('view', Bodega::findOrFail($bodega_id));
        // Depuración
         //dd($request->all());

        $request->validate([
            'producto_id' => 'required|array|min:1',
            'producto_id.*' => 'required|exists:productos,codigo',
            'cantidad' => 'required|array|min:1',
            'cantidad.*' => 'required|integer|min:1',
            'precio_unitario' => 'required|array|min:1',
            'precio_unitario.*' => 'required|numeric|min:0.01',
            'cliente_id' => 'required|exists:clientes,id',
            'cliente' => 'nullable|string|max:255',
            'ciudad' => 'required|string|max:255', // <-- Nueva validación
            'tipo_pago' => 'required|in:Efectivo,Transferencia,Crédito,Cheque',
            // Validación de productos extra (opcionales)
            'extra_nombre' => 'nullable|array',
            'extra_nombre.*' => 'nullable|string|max:255|required_with:extra_cantidad.*,extra_precio_unitario.*',
            'extra_cantidad' => 'nullable|array',
            'extra_cantidad.*' => 'nullable|integer|min:1|required_with:extra_nombre.*,extra_precio_unitario.*',
            'extra_tipoempaque' => 'nullable|array',
            'extra_tipoempaque.*' => 'nullable|string|max:50',
            'extra_precio_unitario' => 'nullable|array',
            'extra_precio_unitario.*' => 'nullable|numeric|min:0.01|required_with:extra_nombre.*,extra_cantidad.*',
        ]);

        // Precargar productos y stock en 2 queries (evita N+1)
        $productosMap = Producto::whereIn('codigo', $request->producto_id)->get()->keyBy('codigo');
        $stockMap = DB::table('productos_bodega')
            ->select('producto_id', DB::raw('SUM(CASE WHEN es_devolucion = false THEN cantidad ELSE 0 END) - SUM(CASE WHEN es_devolucion = true THEN cantidad ELSE 0 END) as stock'))
            ->where('bodega_id', $bodega_id)
            ->whereIn('producto_id', $request->producto_id)
            ->groupBy('producto_id')
            ->pluck('stock', 'producto_id');

        // Verificar stock de TODOS los productos antes de crear la venta
        $totalVenta = 0;
        foreach ($request->producto_id as $index => $codigo) {
            $cantidadSolicitada = $request->cantidad[$index];
            $totalVenta += $cantidadSolicitada * $request->precio_unitario[$index];

            $stock = $stockMap->get($codigo, 0);
            $producto = $productosMap->get($codigo);
            $nombreProducto = $producto ? $producto->nombre : $codigo;

            if ($cantidadSolicitada > $stock) {
                return back()->withInput()->with('error', "No hay suficiente stock para el producto \"{$nombreProducto}\" (Código: {$codigo}). Stock disponible: {$stock}, cantidad solicitada: {$cantidadSolicitada}.");
            }
        }

        // Sumar el total de los productos extra al total de la venta
        $totalExtras = 0;
        if ($request->has('extra_nombre') && is_array($request->extra_nombre)) {
            foreach ($request->extra_nombre as $index => $nombre) {
                if (!empty($nombre) && !empty($request->extra_cantidad[$index]) && !empty($request->extra_precio_unitario[$index])) {
                    $totalExtras += $request->extra_cantidad[$index] * $request->extra_precio_unitario[$index];
                }
            }
        }
        $totalVenta += $totalExtras;

        // Calcula el próximo número de venta SOLO para esta bodega
        $nroVenta = \App\Models\Venta::where('bodega_id', $bodega_id)->max('nro_venta');
        $nroVenta = $nroVenta ? $nroVenta + 1 : 1;

        // Envolver todas las operaciones de base de datos en una transacción
        // para garantizar que se guarde TODO o NADA
        try {
            DB::beginTransaction();

            $clienteModel = Cliente::findOrFail($request->cliente_id);

            // Guarda la venta (cabecera) - Solo si todo el stock fue validado correctamente
            $venta = Venta::create([
                'bodega_id' => $bodega_id,
                'cliente_id' => $clienteModel->id,
                'cliente' => $clienteModel->nombre_completo,
                'nro_venta' => $nroVenta,
                'fecha' => now(),
                'ciudad' => $request->ciudad,
                'total_venta' => $totalVenta,
                'tipo_pago' => $request->tipo_pago,
            ]);

            foreach ($request->producto_id as $index => $codigo) {
                // Guarda el detalle de la venta (producto normal)
                DetalleVentaBodega::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $codigo,
                    'cantidad' => $request->cantidad[$index],
                    'tipoempaque' => 'Unidad',
                    'precio_unitario' => $request->precio_unitario[$index],
                    'precio_total' => $request->cantidad[$index] * $request->precio_unitario[$index],
                    'es_extra' => false,
                ]);

                // Actualiza el stock en productos_bodega (registra salida por venta)
                DB::table('productos_bodega')->insert([
                    'bodega_id' => $bodega_id,
                    'producto_id' => $codigo,
                    'cantidad' => -abs($request->cantidad[$index]), // RESTA STOCK
                    'fecha' => now(),
                    'es_devolucion' => false,
                    'tipo_movimiento' => 'venta', // Identifica como venta
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Guardar productos extra (sin descontar inventario)
            if ($request->has('extra_nombre') && is_array($request->extra_nombre)) {
                foreach ($request->extra_nombre as $index => $nombre) {
                    if (!empty($nombre) && !empty($request->extra_cantidad[$index]) && !empty($request->extra_precio_unitario[$index])) {
                        DetalleVentaBodega::create([
                            'venta_id' => $venta->id,
                            'producto_id' => null, // No tiene código de catálogo
                            'cantidad' => $request->extra_cantidad[$index],
                            'tipoempaque' => $request->extra_tipoempaque[$index] ?? 'Unidad',
                            'precio_unitario' => $request->extra_precio_unitario[$index],
                            'precio_total' => $request->extra_cantidad[$index] * $request->extra_precio_unitario[$index],
                            'es_extra' => true,
                            'nombre_extra' => $nombre,
                        ]);
                    }
                }
            }
            

            // Guardar abonos si es crédito
            if ($request->tipo_pago === 'Crédito' && $request->has('abono')) {
                foreach ($request->abono as $index => $valorAbono) {
                    $tipoPago = is_array($request->tipo_pago_abono)
                        ? ($request->tipo_pago_abono[$index] ?? null)
                        : $request->tipo_pago_abono;

                    $fechaAbono = is_array($request->fecha_abono)
                        ? ($request->fecha_abono[$index] ?? now())
                        : ($request->fecha_abono ?? now());

                    if (floatval($valorAbono) > 0 && !empty($tipoPago)) {
                        \App\Models\Abono::create([
                            'venta_id' => $venta->id,
                            'abono' => $valorAbono,
                            'fecha' => $fechaAbono,
                            'tipo_pago' => $tipoPago,
                        ]);
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Error registrando venta: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withInput()->with('error', 'Ocurrió un error al registrar la venta. Por favor, intente de nuevo. Detalle: ' . $e->getMessage());
        }

        // Registrar en la auditoría
        \App\Helpers\AuditoriaHelper::registrar(
            'Ventas',
            'Creación',
            "Registró una nueva venta Nro. {$nroVenta} al cliente '{$clienteModel->nombre_completo}' por un total de $" . number_format($totalVenta, 2)
        );

        // Redirige al index de ventas después de guardar
        return redirect()->route('venta.index.bodega', $bodega_id)->with('success', 'Venta registrada correctamente.');
    }

    public function indexPorBodega($bodega_id)
    {
        $this->authorize('viewAny', \App\Models\Venta::class);

        $bodega = Bodega::findOrFail($bodega_id);
        $this->authorize('view', $bodega);

        // Métricas globales acumuladas para los KPI cards superiores
        $todasVentas = Venta::where('bodega_id', $bodega_id)->with('abonos')->get();
        foreach ($todasVentas as $v) {
            if ($v->tipo_pago === 'Crédito') {
                $v->saldo = $v->total_venta - $v->abonos->sum('abono');
            }
        }
        $totalVentasCount = $todasVentas->count();
        $totalFacturado = $todasVentas->sum('total_venta');
        $totalSaldoPendiente = $todasVentas->where('tipo_pago', 'Crédito')->sum('saldo');
        $creditosPendientesCount = $todasVentas->where('tipo_pago', 'Crédito')->where('saldo', '>', 0)->count();

        // Ventas paginadas a 10 registros por página
        $ventas = Venta::where('bodega_id', $bodega_id)
            ->with(['bodega', 'abonos', 'clienteRelacion'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        // Calcula el saldo usando abonos precargados para la página actual
        foreach ($ventas as $venta) {
            if ($venta->tipo_pago === 'Crédito') {
                $venta->saldo = $venta->total_venta - $venta->abonos->sum('abono');
            }
        }

        return view('venta.index', compact(
            'ventas',
            'bodega',
            'totalVentasCount',
            'totalFacturado',
            'totalSaldoPendiente',
            'creditosPendientesCount'
        ));
    }

    public function index()
    {
        $this->authorize('viewAny', \App\Models\Venta::class);

        if (auth()->user()->hasRole('Vendedor')) {
            $bodegaId = auth()->user()->empleado?->idbodega;
            abort_if($bodegaId === null, 403);

            return redirect()->route('venta.index.bodega', $bodegaId);
        }

        // Métricas globales acumuladas para los KPI cards superiores
        $todasVentas = Venta::with('abonos')->get();
        foreach ($todasVentas as $v) {
            if ($v->tipo_pago === 'Crédito') {
                $v->saldo = $v->total_venta - $v->abonos->sum('abono');
            }
        }
        $totalVentasCount = $todasVentas->count();
        $totalFacturado = $todasVentas->sum('total_venta');
        $totalSaldoPendiente = $todasVentas->where('tipo_pago', 'Crédito')->sum('saldo');
        $creditosPendientesCount = $todasVentas->where('tipo_pago', 'Crédito')->where('saldo', '>', 0)->count();

        // Ventas paginadas a 10 registros por página
        $ventas = Venta::with(['bodega', 'abonos', 'clienteRelacion'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        foreach ($ventas as $venta) {
            if ($venta->tipo_pago === 'Crédito') {
                $venta->saldo = $venta->total_venta - $venta->abonos->sum('abono');
            }
        }

        return view('venta.index', compact(
            'ventas',
            'totalVentasCount',
            'totalFacturado',
            'totalSaldoPendiente',
            'creditosPendientesCount'
        ));
    }

    public function show($id)
    {
        $venta = Venta::with(['bodega', 'detalles.producto', 'clienteRelacion'])->findOrFail($id);
        $this->authorize('view', $venta);
        $abonos = [];
        if ($venta->tipo_pago === 'Crédito') {
            $abonos = \App\Models\Abono::where('venta_id', $venta->id)
                ->orderByDesc('created_at')->orderByDesc('id')->get();
        }
        return view('venta.show', compact('venta', 'abonos'));
    }

    public function abonoForm($id)
    {
        $venta = Venta::with(['bodega', 'detalles.producto', 'clienteRelacion'])->findOrFail($id);
        $this->authorize('manageCuentasPorCobrar', $venta);
        $abonos = \App\Models\Abono::where('venta_id', $venta->id)
            ->orderByDesc('created_at')->orderByDesc('id')->get();
        $saldo = $venta->total_venta - $abonos->sum('abono');
        return view('venta.abono', compact('venta', 'abonos', 'saldo'));
    }

    public function agregarAbono(Request $request, $id)
    {
        $venta = Venta::findOrFail($id);
        $this->authorize('manageCuentasPorCobrar', $venta);

        $request->validate([
            'abono' => 'required|numeric|min:0.01',
            'fecha_abono' => 'required|date',
            'tipo_pago_abono' => 'required|string',
        ]);

        \App\Models\Abono::create([
            'venta_id' => $venta->id,
            'abono' => $request->abono,
            'fecha' => $request->fecha_abono,
            'tipo_pago' => $request->tipo_pago_abono,
        ]);

        \App\Helpers\AuditoriaHelper::registrar(
            'Ventas',
            'Abono',
            "Registró un abono de $" . number_format($request->abono, 2) . " ({$request->tipo_pago_abono}) a la venta Nro. {$venta->nro_venta}"
        );

        // Redirige al index de ventas de la bodega correspondiente
        return redirect()->route('venta.abono', $venta->id)->with('success', 'Abono agregado correctamente.');
    }

    public function edit($id)
    {
        $venta = Venta::with(['bodega', 'detalles.producto', 'clienteRelacion'])->findOrFail($id);
        $this->authorize('update', $venta);
        $bodega = $venta->bodega;
        $productos = Producto::all();
        $clientes = Cliente::orderBy('nombres')->orderBy('apellidos')->get();
        return view('venta.edit', compact('venta', 'bodega', 'productos', 'clientes'));
    }

    public function update(Request $request, $id)
    {
        $venta = Venta::findOrFail($id);
        $this->authorize('update', $venta);

        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'cliente' => 'nullable|string|max:255',
            'ciudad' => 'required|string|max:255',
            'tipo_pago' => 'required|in:Efectivo,Transferencia,Crédito,Cheque',
            'producto_id.*' => 'nullable|string',
            'tipoempaque.*' => 'required|string',
            'cantidad.*' => 'required|numeric|min:1',
            'precio_unitario.*' => 'required|numeric|min:0',
            'precio_total.*' => 'required|numeric|min:0',
        ]);

        $clienteModel = Cliente::findOrFail($request->cliente_id);

        $venta->update([
            'cliente_id' => $clienteModel->id,
            'cliente' => $clienteModel->nombre_completo,
            'ciudad' => $request->ciudad,
            'tipo_pago' => $request->tipo_pago,
        ]);

        // Actualiza los detalles
        foreach ($venta->detalles as $i => $detalle) {
            $dataDetalle = [
                'tipoempaque' => $request->tipoempaque[$i] ?? $detalle->tipoempaque,
                'cantidad' => $request->cantidad[$i] ?? $detalle->cantidad,
                'precio_unitario' => $request->precio_unitario[$i] ?? $detalle->precio_unitario,
                'precio_total' => $request->precio_total[$i] ?? $detalle->precio_total,
            ];
            if (!$detalle->es_extra && !empty($request->producto_id[$i])) {
                $dataDetalle['producto_id'] = $request->producto_id[$i];
            }
            $detalle->update($dataDetalle);
        }

        \App\Helpers\AuditoriaHelper::registrar(
            'Ventas',
            'Edición',
            "Actualizó los datos de la venta Nro. {$venta->nro_venta} del cliente '{$clienteModel->nombre_completo}'"
        );

        return redirect()->route('venta.index.bodega', $venta->bodega_id)->with('success', 'Venta actualizada correctamente.');
    }

    public function destroy($id)
    {
        $venta = Venta::findOrFail($id);
        $this->authorize('delete', $venta);
        $nroVenta = $venta->nro_venta;
        $totalVenta = $venta->total_venta;
        $venta->delete();

        \App\Helpers\AuditoriaHelper::registrar(
            'Ventas',
            'Eliminación',
            "Eliminó la venta Nro. {$nroVenta} con un total de $" . number_format($totalVenta, 2)
        );

        return redirect()->route('venta.index.bodega', $venta->bodega_id)->with('success', 'Venta eliminada correctamente.');
    }

    public function exportarVentas(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Venta::class);
        $bodegaId = $request->bodega_id;
        if (auth()->user()->hasRole('Vendedor')) {
            $bodegaId = auth()->user()->empleado?->idbodega;
            abort_if($bodegaId === null || ($request->filled('bodega_id') && (string) $request->bodega_id !== (string) $bodegaId), 403);
        }
        $ventas = Venta::with(['detalles.producto', 'abonos', 'clienteRelacion'])
            ->when($bodegaId, fn($q) => $q->where('bodega_id', $bodegaId))
            ->when($request->cliente, fn($q) => $q->where(function($query) use ($request) {
                $query->where('cliente', 'like', '%'.$request->cliente.'%')
                      ->orWhereHas('clienteRelacion', function($cq) use ($request) {
                          $cq->where('nombres', 'ilike', '%'.$request->cliente.'%')
                             ->orWhere('apellidos', 'ilike', '%'.$request->cliente.'%')
                             ->orWhere('cedula', 'like', '%'.$request->cliente.'%')
                             ->orWhere('nombre_empresa', 'ilike', '%'.$request->cliente.'%');
                      });
            }))
            ->when($request->ciudad, fn($q) => $q->where('ciudad', $request->ciudad))
            ->when($request->tipo_pago, function($q) use ($request) {
                if ($request->tipo_pago === 'Crédito liquidado' || $request->tipo_pago === 'Crédito pendiente') {
                    $q->where('tipo_pago', 'Crédito');
                } elseif ($request->tipo_pago) {
                    $q->where('tipo_pago', $request->tipo_pago);
                }
            })
            ->when($request->dia, fn($q) => $q->whereDate('fecha', $request->dia))
            ->when($request->fecha_inicio, fn($q) => $q->whereDate('fecha', '>=', $request->fecha_inicio))
            ->when($request->fecha_fin, fn($q) => $q->whereDate('fecha', '<=', $request->fecha_fin))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        // Calcula el saldo para cada venta de crédito
        foreach ($ventas as $venta) {
            if ($venta->tipo_pago === 'Crédito' && $venta->relationLoaded('abonos')) {
                $abonos = $venta->abonos->sum('abono');
                $venta->saldo = $venta->total_venta - $abonos;
            }
        }

        // Filtros especiales para crédito liquidado/pendiente
        if ($request->tipo_pago === 'Crédito liquidado') {
            $ventas = $ventas->filter(fn($venta) => $venta->tipo_pago === 'Crédito' && isset($venta->saldo) && $venta->saldo == 0);
        } elseif ($request->tipo_pago === 'Crédito pendiente') {
            $ventas = $ventas->filter(fn($venta) => $venta->tipo_pago === 'Crédito' && isset($venta->saldo) && $venta->saldo > 0);
        }

        $pdf = Pdf::loadView('venta.pdf', ['ventas' => $ventas]);
        return $pdf->stream('reporte_ventas.pdf');
    }
}
