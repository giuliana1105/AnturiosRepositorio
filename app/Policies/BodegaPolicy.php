<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Bodega;

class BodegaPolicy
{
    public function viewAny(User $user): bool
    {
        return !$user->hasRole('Vendedor') && $user->can('ver bodegas');
    }

    public function view(User $user, Bodega $bodega): bool
    {
        $asignada = $user->empleado?->idbodega !== null
            && (string) $user->empleado->idbodega === (string) $bodega->idbodega;

        if ($user->hasRole('Vendedor')) {
            return $asignada;
        }

        return $user->can('ver bodegas') || $asignada;
    }

    public function create(User $user): bool
    {
        return $user->can('crear bodega');
    }

    public function update(User $user, Bodega $bodega): bool
    {
        return $user->can('editar bodega');
    }

    public function delete(User $user, Bodega $bodega): bool
    {
        return $user->can('eliminar bodega');
    }
}
