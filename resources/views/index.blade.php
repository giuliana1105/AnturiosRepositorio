
@extends('layouts.app')

@section('content')
<div class="container">
    <a href="{{ route('home') }}" class="btn btn-secondary mb-3">
        Volver
    </a>
    <h3 class="mb-4">Seleccione una Bodega</h3>
    <div class="row">
        @foreach($bodegas as $bodega)
            <div class="col-md-3 mb-3">
                <a href="{{ route('home.bodega', $bodega->idbodega) }}" class="btn btn-outline-primary w-100">
                    {{ $bodega->nombrebodega }}
                </a>
            </div>
        @endforeach
        <div class="col-md-3 mb-3">
            <a href="{{ route('home.master') }}" class="btn btn-dark w-100">
                Bodega Master
            </a>
        </div>
    </div>
</div>

@php
    $cargo = auth()->user()->cargoNombre();
@endphp

{{-- Depuración temporal --}}
{{-- <div>Cargo: {{ $cargo }}</div> --}}

<table class="table">
    <thead>
        <tr>
            <!-- tus encabezados -->
        </tr>
    </thead>
    <tbody>
        @foreach($ventas as $venta)
            <tr>
                <!-- ...otros campos... -->
                <td>
                    <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-info btn-sm">Ver</a>
                    @if(in_array($cargo, ['Administrador', 'Gerente']))
                        <a href="{{ route('ventas.edit', $venta->id) }}" class="btn btn-warning btn-sm">Editar</a>
                        <form action="{{ route('venta.destroy', $venta->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="button" class="btn btn-danger btn-sm btn-delete-venta">Eliminar</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-delete-venta').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            Swal.fire({
                title: '¿Eliminar este registro de venta?',
                text: 'Esta acción anulará la venta y afectará el balance financiero.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash me-1"></i> Sí, eliminar',
                cancelButtonText: 'Cancelar',
                customClass: {
                    confirmButton: 'rounded-pill px-3',
                    cancelButton: 'rounded-pill px-3'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    form.submit();
                }
            });
        });
    });
});
</script>
@endsection
