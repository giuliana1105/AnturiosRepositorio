<?php

namespace App\Console\Commands;

use App\Models\Empleado;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CrearUsuariosEmpleadosPrueba extends Command
{
    protected $signature = 'empleados:crear-usuarios-prueba {--apply : Crear las cuentas faltantes}';

    protected $description = 'Crea usuarios para los 30 empleados de prueba con identificaciones 1002003001 a 1002003030';

    public function handle(): int
    {
        $identificaciones = array_map(
            fn (int $numero) => (string) (1002003000 + $numero),
            range(1, 30)
        );

        $empleados = Empleado::whereIn('nro_identificacion', $identificaciones)
            ->get()
            ->keyBy('nro_identificacion');

        if ($empleados->count() !== 30) {
            $this->error("Se encontraron {$empleados->count()} de los 30 empleados esperados. No se creó ningún usuario.");
            return self::FAILURE;
        }

        $roles = Role::whereIn('id', $empleados->pluck('codigocargo')->unique())
            ->get()
            ->keyBy('id');
        foreach ($empleados as $empleado) {
            if (!$roles->has($empleado->codigocargo)) {
                $this->error("No existe el cargo {$empleado->codigocargo} del empleado {$empleado->nro_identificacion}.");
                return self::FAILURE;
            }
        }

        $usuarios = User::whereIn('email', $empleados->pluck('email'))
            ->get()
            ->keyBy('email');
        $faltantes = $empleados->filter(fn (Empleado $empleado) => !$usuarios->has($empleado->email));

        $this->info("Empleados: 30. Usuarios existentes: {$usuarios->count()}. Usuarios por crear: {$faltantes->count()}.");

        if (!$this->option('apply')) {
            $this->comment('Vista previa. Ejecuta el mismo comando con --apply para crear los usuarios faltantes.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($faltantes, $roles) {
            foreach ($faltantes as $empleado) {
                $usuario = User::create([
                    'name' => $empleado->nombreemp . ' ' . $empleado->apellidoemp,
                    'email' => $empleado->email,
                    'username' => $empleado->email,
                    'password' => $empleado->nro_identificacion,
                ]);

                $usuario->must_change_password = true;
                $usuario->save();
                $usuario->syncRoles([$roles->get($empleado->codigocargo)]);
            }
        });

        $this->info("Se crearon {$faltantes->count()} usuarios. Los usuarios existentes no se modificaron.");
        return self::SUCCESS;
    }
}
