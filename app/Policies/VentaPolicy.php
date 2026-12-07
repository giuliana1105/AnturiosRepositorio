<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ver ventas');
    }

    public function view(User $user, Venta $venta): bool
    {
        return $user->can('ver ventas') && $this->puedeAccederABodega($user, $venta->bodega_id);
    }

    public function create(User $user): bool
    {
        return $user->can('registrar ventas');
    }

    public function update(User $user, Venta $venta): bool
    {
        return $user->can('registrar ventas') && $this->puedeAccederABodega($user, $venta->bodega_id);
    }

    public function delete(User $user, Venta $venta): bool
    {
        return $user->can('registrar ventas') && $this->puedeAccederABodega($user, $venta->bodega_id);
    }

    public function manageCuentasPorCobrar(User $user, Venta $venta): bool
    {
        return $user->can('gestionar cuentas cobrar') && $this->puedeAccederABodega($user, $venta->bodega_id);
    }

    private function puedeAccederABodega(User $user, $bodegaId): bool
    {
        return !$user->hasRole('Vendedor')
            || ($user->empleado?->idbodega !== null
                && (string) $user->empleado->idbodega === (string) $bodegaId);
    }
}
