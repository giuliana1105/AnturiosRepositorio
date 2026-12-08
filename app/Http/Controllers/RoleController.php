<?php
namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class RoleController extends Controller
{
    use AuthorizesRequests;

    // Roles del sistema que no se pueden eliminar
    protected $rolesProtegidos = ['Administrador', 'Jefe de Bodega', 'Vendedor'];

    public function __construct()
    {
        $this->authorizeResource(Role::class, 'role');
    }

    public function index()
    {
        $roles = Role::with(['permissions' => fn ($query) => $query->where('name', '!=', 'ver_ventas')])
            ->withCount('users')->orderByDesc('created_at')->orderByDesc('id')->paginate(10);
        $rolesProtegidos = $this->rolesProtegidos;
        $totalPermisos = Permission::where('name', '!=', 'ver_ventas')->count();
        $totalUsuarios = User::count();

        foreach ($roles as $role) {
            $role->permissionsGrouped = $this->agruparPermisos($role->permissions);
            $role->esAdminTotal = ($role->name === 'Administrador' || ($totalPermisos > 0 && $role->permissions->count() >= $totalPermisos));
        }

        return view('roles.index', compact('roles', 'rolesProtegidos', 'totalPermisos', 'totalUsuarios'));
    }

    public function create()
    {
        $permissions = Permission::where('name', '!=', 'ver_ventas')->orderBy('name')->get();
        $permissionsGrouped = $this->agruparPermisos($permissions);
        return view('roles.create', compact('permissionsGrouped'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create(['name' => $request->name]);
        $permissionsIds = array_map('intval', $request->permissions);
        $role->syncPermissions($permissionsIds);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        \App\Helpers\AuditoriaHelper::registrar(
            'Roles',
            'Creación',
            "Creó el rol '{$role->name}' con " . count($permissionsIds) . " permisos asignados"
        );

        return redirect()->route('roles.index')->with('success', 'El rol ha sido creado exitosamente.');
    }

    public function edit(Role $role)
    {
        $permissions = Permission::where('name', '!=', 'ver_ventas')->orderBy('name')->get();
        $permissionsGrouped = $this->agruparPermisos($permissions);
        $rolePermissionIds = $role->permissions->pluck('id')->toArray();
        $esProtegido = in_array($role->name, $this->rolesProtegidos);

        return view('roles.edit', compact('role', 'permissionsGrouped', 'rolePermissionIds', 'esProtegido'));
    }

    public function update(Request $request, Role $role)
    {
        $esProtegido = in_array($role->name, $this->rolesProtegidos);

        $rules = [
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,id',
        ];

        // Si el rol es protegido, no se puede cambiar el nombre
        if (!$esProtegido) {
            $rules['name'] = 'required|string|unique:roles,name,' . $role->id;
        }

        $request->validate($rules);

        // Solo actualizar el nombre si no es un rol protegido
        if (!$esProtegido && $request->filled('name')) {
            $role->update(['name' => $request->name]);
        }

        // Sincronizar los permisos seleccionados
        $permissionsIds = array_map('intval', $request->permissions);
        $role->syncPermissions($permissionsIds);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        \App\Helpers\AuditoriaHelper::registrar(
            'Roles',
            'Edición',
            "Actualizó permisos para el rol '{$role->name}' (" . count($permissionsIds) . " permisos)"
        );

        return redirect()->route('roles.index')->with('success', 'Rol actualizado exitosamente.');
    }

    public function destroy(Role $role)
    {
        // No permitir eliminar roles protegidos del sistema
        if (in_array($role->name, $this->rolesProtegidos)) {
            return redirect()->route('roles.index')
                ->with('error', 'El rol "' . $role->name . '" es un rol del sistema y no puede ser eliminado.');
        }

        // Verificar si hay usuarios asignados a este rol
        if ($role->users()->count() > 0) {
            return redirect()->route('roles.index')
                ->with('error', 'No se puede eliminar el rol "' . $role->name . '" porque tiene usuarios asignados. Reasígnelos primero.');
        }

        $nombreRol = $role->name;
        $role->delete();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        \App\Helpers\AuditoriaHelper::registrar(
            'Roles',
            'Eliminación',
            "Eliminó el rol '{$nombreRol}'"
        );

        return redirect()->route('roles.index')->with('success', 'Rol eliminado exitosamente.');
    }

    /**
     * Agrupar permisos por módulo para mostrar organizados en la vista.
     */
    private function agruparPermisos($permissions)
    {
        $grupos = [
            'Dashboard y KPIs'     => ['dashboard', 'kpis', 'reporte'],
            'Catálogo y Productos' => ['producto'],
            'Clientes'             => ['cliente'],
            'Empleados y Personal' => ['empleado'],
            'Bodegas y Almacén'    => ['bodega'],
            'Notas y Solicitudes'  => ['nota', 'solicitud'],
            'Movimientos'          => ['transacci', 'transferencia', 'historial'],
            'Ventas y Cobros'      => ['venta', 'cuentas cobrar', 'liquidacion', 'cobrar'],
            'Usuarios'             => ['usuario'],
            'Roles y Seguridad'    => ['rol', 'auditoria'],
        ];

        $grouped = [];
        $assigned = [];

        foreach ($grupos as $label => $keywords) {
            $matched = $permissions->filter(function ($perm) use ($keywords, &$assigned) {
                foreach ($keywords as $keyword) {
                    if (stripos($perm->name, $keyword) !== false && !in_array($perm->id, $assigned)) {
                        $assigned[] = $perm->id;
                        return true;
                    }
                }
                return false;
            });

            if ($matched->isNotEmpty()) {
                $grouped[$label] = $matched;
            }
        }

        // Permisos que no encajaron en ningún grupo
        $otros = $permissions->filter(function ($perm) use ($assigned) {
            return !in_array($perm->id, $assigned);
        });
        if ($otros->isNotEmpty()) {
            $grouped['Otros'] = $otros;
        }

        return $grouped;
    }
}
