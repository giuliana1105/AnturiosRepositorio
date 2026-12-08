<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controller;  
use Illuminate\Support\Facades\DB;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // Asegúrate de importar esto

class BodegaController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {  
        $this->authorizeResource(Bodega::class, 'bodega'); // ✅ Debe coincidir con la ruta
    }

    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $query = Bodega::withCount(['empleados', 'ventas']);

        if ($search !== '') {
            $lower = strtolower($search);
            $query->whereRaw('LOWER(nombrebodega) LIKE ?', ["%{$lower}%"]);
        }

        $bodegas = $query->orderByDesc('created_at')->orderByDesc('idbodega')->paginate(10)->appends($request->query());
        $totalBodegas = Bodega::count();
        $totalEmpleados = \App\Models\Empleado::count();

        return view('bodegas.index', compact('bodegas', 'totalBodegas', 'totalEmpleados'));
    }

    
public function stockPdf($id)
{
    $this->authorize('viewAny', Bodega::class);
    $bodega = Bodega::findOrFail($id);

    $productosEnBodega = DB::table('productos_bodega as pb')
        ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
        ->select(
            'p.codigo',
            'p.nombre',
            'p.descripcion',
            'p.tipoempaque',
            DB::raw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) as cantidad')
        )
        ->where('pb.bodega_id', $id)
        ->groupBy('p.codigo', 'p.nombre', 'p.descripcion', 'p.tipoempaque')
        ->havingRaw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) > 0')
        ->orderByRaw('MAX(pb.created_at) DESC')
        ->orderByDesc('p.codigo')
        ->get()
        ->map(fn($row) => [
            'codigo'      => $row->codigo,
            'nombre'      => $row->nombre,
            'descripcion' => $row->descripcion ?? '',
            'cantidad'    => (int) $row->cantidad,
            'empaque'     => $row->tipoempaque ?? '',
        ]);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.stock_bodega', [
        'bodega' => $bodega,
        'productosEnBodega' => $productosEnBodega,
    ]);
    return $pdf->stream('stock_bodega_' . $bodega->nombrebodega . '.pdf');
}
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('bodegas.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Ya no es necesario validar el idbodega porque es autoincremental
        $request->validate([
            'nombrebodega' => 'required|max:50',
        ], [
            'nombrebodega.max' => 'El nombre de la bodega no puede superar los 50 caracteres.',
        ]);

        $bodega = Bodega::create($request->all());  // Aquí idbodega será asignado automáticamente

        \App\Helpers\AuditoriaHelper::registrar(
            'Bodegas',
            'Creación',
            "Creó la bodega '{$request->nombrebodega}'"
        );

        return redirect()->route('bodegas.index')->with('success', 'Registro creado satisfactoriamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(Bodega $bodega)
    {
        $id = $bodega->idbodega;

        // Productos en stock en la bodega
        $productosEnBodega = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->select(
                'p.codigo',
                'p.nombre',
                'p.descripcion',
                'p.tipoempaque',
                DB::raw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) as cantidad')
            )
            ->where('pb.bodega_id', $id)
            ->groupBy('p.codigo', 'p.nombre', 'p.descripcion', 'p.tipoempaque')
            ->havingRaw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) > 0')
            ->orderByRaw('MAX(pb.created_at) DESC')
            ->orderByDesc('p.codigo')
            ->get()
            ->map(fn($row) => [
                'codigo'      => $row->codigo,
                'nombre'      => $row->nombre,
                'descripcion' => $row->descripcion ?? '',
                'cantidad'    => (int) $row->cantidad,
                'empaque'     => $row->tipoempaque ?? '',
            ]);

        // Productos enviados y devueltos (si los usas en la vista)
        $productos = DB::table('productos_bodega')
            ->join('productos', 'productos.codigo', '=', 'productos_bodega.producto_id')
            ->where('productos_bodega.bodega_id', $id)
            ->where('productos_bodega.es_devolucion', false)
            ->select(
                'productos.codigo',
                'productos.nombre',
                'productos_bodega.cantidad',
                'productos_bodega.fecha'
            )
            ->orderByDesc('productos_bodega.created_at')
            ->orderByDesc('productos_bodega.id')
            ->get();

        $devueltos = DB::table('productos_bodega')
            ->join('productos', 'productos.codigo', '=', 'productos_bodega.producto_id')
            ->where('productos_bodega.bodega_id', $id)
            ->where('productos_bodega.es_devolucion', true)
            ->select(
                'productos.codigo',
                'productos.nombre',
                'productos_bodega.cantidad',
                'productos_bodega.fecha'
            )
            ->orderByDesc('productos_bodega.created_at')
            ->orderByDesc('productos_bodega.id')
            ->get();

        return view('home.bodega', compact('bodega', 'productosEnBodega', 'productos', 'devueltos'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $idbodega)
    {
        $bodega = Bodega::findOrFail($idbodega);
        return view('bodegas.edit', compact('bodega'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $idbodega)
    {
        $request->validate([
            'nombrebodega' => 'required|max:50',
        ], [
            'nombrebodega.max' => 'El nombre de la bodega no puede superar los 50 caracteres.',
        ]);

        // No es necesario enviar 'idbodega' porque será un campo autoincremental
        $bodega = Bodega::findOrFail($idbodega);
        $nombreAnterior = $bodega->nombrebodega;
        $bodega->update($request->all());

        \App\Helpers\AuditoriaHelper::registrar(
            'Bodegas',
            'Edición',
            "Actualizó la bodega '{$nombreAnterior}' a '{$bodega->nombrebodega}'"
        );
        
        return redirect()->route('bodegas.index')->with('success', 'Registro actualizado satisfactoriamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $idbodega)
    {
        $bodega = Bodega::findOrFail($idbodega);
        $nombre = $bodega->nombrebodega;
        $bodega->delete();

        \App\Helpers\AuditoriaHelper::registrar(
            'Bodegas',
            'Eliminación',
            "Eliminó la bodega '{$nombre}'"
        );

        return redirect()->route('bodegas.index')->with('success', 'Registro eliminado satisfactoriamente');
    }

    /**
     * Display a listing of all products in the master bodega.
     */
    // Para ENVÍO: muestra todos los productos registrados
    public function productosMaster()
    {
        $productos = \App\Models\Producto::all()->map(function($producto) {
            return [
                'codigo'      => $producto->codigo,
                'nombre'      => $producto->nombre,
                'cantidad'    => $producto->cantidad ?? 0,
                'empaque'     => $producto->tipoempaque ?? '', // <-- usa el nombre correcto del campo
            ];
        });

        return response()->json($productos);
    }

    /**
     * Display a listing of the products in the specified bodega.
     */
    // Para DEVOLUCIÓN: solo productos con stock en la bodega seleccionada
    public function productosEnBodega($id)
    {
        $productos = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->select(
                'p.codigo',
                'p.nombre',
                'p.tipoempaque',
                DB::raw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) as cantidad')
            )
            ->where('pb.bodega_id', $id)
            ->groupBy('p.codigo', 'p.nombre', 'p.tipoempaque')
            ->havingRaw('SUM(CASE WHEN pb.es_devolucion = false THEN pb.cantidad ELSE 0 END) - SUM(CASE WHEN pb.es_devolucion = true THEN pb.cantidad ELSE 0 END) > 0')
            ->get()
            ->map(fn($row) => [
                'codigo'      => $row->codigo,
                'nombre'      => $row->nombre,
                'cantidad'    => (int) $row->cantidad,
                'empaque'     => $row->tipoempaque ?? '',
            ]);

        return response()->json($productos);
    }
}
