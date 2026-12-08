<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bodega;
use App\Models\Producto;
use App\Models\Empleado;
use App\Models\TipoNota;
use App\Models\TransaccionProducto;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Evitar el error 500: Call to a member function can() on null
        if (!$user) {
            return redirect()->route('login');
        }

        if (($user->hasRole('Vendedor') || !$user->can('ver dashboard general')) && $user->empleado && $user->empleado->bodega) {
            $bodega = $user->empleado->bodega;
            $id = $bodega->idbodega;

            // Productos enviados a esta bodega (envíos normales, no devoluciones)
            $productosEnviados = DB::table('productos_bodega as pb')
                ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
                ->where('pb.bodega_id', $id)
                ->where('pb.es_envio', true) // Solo envíos normales
                ->select('p.codigo', 'p.nombre', 'pb.cantidad', 'pb.fecha')
                ->orderByDesc('pb.created_at')
                ->orderByDesc('pb.id')
                ->get();

            // Productos devueltos desde esta bodega
            $productosDevueltos = DB::table('productos_bodega as pb')
                ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
                ->where('pb.bodega_id', $id)
                ->where('pb.es_devolucion', true)
                ->select('p.codigo', 'p.nombre', 'pb.cantidad', 'pb.fecha')
                ->orderByDesc('pb.created_at')
                ->orderByDesc('pb.id')
                ->get();

            // Productos en bodega (stock actual) - optimizado con JOIN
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
                    'nombre'      => $row->nombre ?? 'Producto no encontrado',
                    'descripcion' => $row->descripcion ?? '',
                    'tipoempaque' => $row->tipoempaque ?? 'Unidad',
                    'cantidad'    => (int) $row->cantidad,
                ]);

            return view('home.bodega', [
                'bodega' => $bodega,
                'productosEnBodega' => $productosEnBodega,
                'productos' => $productosEnviados,
                'devueltos' => $productosDevueltos,
            ]);
        }

        if ($user->hasRole('Vendedor')) {
            return view('home', ['bodegas' => collect()]);
        }

        // Otros cargos ven todas las bodegas
        $bodegas = Bodega::orderByDesc('created_at')->orderByDesc('idbodega')->get();
        return view('home', compact('bodegas'));
    }

    public function master()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('Vendedor') || !$user->can('ver dashboard general')) {
            abort(403, 'No tienes permiso para ver el dashboard general.');
        }

        $productos = Producto::all();
        $empleados = Empleado::all();
        $bodegas = Bodega::all();
        $tiposNota = TipoNota::all();
        $transacciones = TransaccionProducto::all();
        return view('home.master', compact('productos', 'empleados', 'bodegas', 'tiposNota', 'transacciones'));
    }

    public function bodega($id)
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('Vendedor') || !$user->can('ver dashboard general')) {
            abort(403, 'No tienes permiso para ver bodegas de otros usuarios.');
        }

        $bodega = Bodega::findOrFail($id);

        // Productos enviados a esta bodega (envíos normales, no devoluciones)
        $productosEnviados = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->where('pb.bodega_id', $id)
            ->where('pb.es_devolucion', false) // Solo envíos normales
            ->select('p.codigo', 'p.nombre', 'pb.cantidad', 'pb.fecha')
            ->orderByDesc('pb.created_at')
            ->orderByDesc('pb.id')
            ->get();

        // Productos devueltos desde esta bodega
        $productosDevueltos = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->where('pb.bodega_id', $id)
            ->where('pb.es_devolucion', true)
            ->select('p.codigo', 'p.nombre', 'pb.cantidad', 'pb.fecha')
            ->orderByDesc('pb.created_at')
            ->orderByDesc('pb.id')
            ->get();

        // Productos en bodega (stock actual) - optimizado con JOIN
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
                'nombre'      => $row->nombre ?? 'Producto no encontrado',
                'descripcion' => $row->descripcion ?? '',
                'tipoempaque' => $row->tipoempaque ?? 'Unidad',
                'cantidad'    => (int) $row->cantidad,
            ]);

        return view('home.bodega', [
            'bodega' => $bodega,
            'productos' => $productosEnviados,
            'devueltos' => $productosDevueltos,
            'productosEnBodega' => $productosEnBodega,
        ]);
    }

    // Método para debug - ver todos los registros de una bodega
    public function debugBodega($id)
    {
        $registros = DB::table('productos_bodega as pb')
            ->join('productos as p', 'pb.producto_id', '=', 'p.codigo')
            ->where('pb.bodega_id', $id)
            ->select('p.codigo', 'p.nombre', 'pb.cantidad', 'pb.fecha', 'pb.es_devolucion', 'pb.tipo_movimiento')
            ->orderByDesc('pb.created_at')
            ->orderByDesc('pb.id')
            ->get();
        
        dd($registros);
    }
}
