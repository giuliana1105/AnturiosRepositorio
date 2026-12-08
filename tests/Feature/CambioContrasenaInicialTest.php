<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CambioContrasenaInicialTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('username');
            $table->string('password');
            $table->boolean('must_change_password')->default(true);
            $table->timestamps();
        });

        Schema::create('auditorias', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('modulo');
            $table->string('accion');
            $table->text('detalles');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    private function usuarioConCambioPendiente(): User
    {
        return User::create([
            'name' => 'Usuario de prueba',
            'email' => 'usuario@example.test',
            'username' => 'usuario-prueba',
            'password' => 'ClaveInicial123',
        ]);
    }

    public function test_no_permite_reutilizar_la_contrasena_inicial(): void
    {
        $usuario = $this->usuarioConCambioPendiente();

        $this->actingAs($usuario)
            ->post(route('password.change'), [
                'current_password' => 'ClaveInicial123',
                'password' => 'ClaveInicial123',
                'password_confirmation' => 'ClaveInicial123',
            ])
            ->assertSessionHasErrors('password');

        $usuario->refresh();
        $this->assertTrue((bool) $usuario->must_change_password);
        $this->assertTrue(Hash::check('ClaveInicial123', $usuario->password));
        $this->assertDatabaseCount('auditorias', 0);
    }

    public function test_acepta_una_contrasena_distinta_y_finaliza_el_cambio_obligatorio(): void
    {
        $usuario = $this->usuarioConCambioPendiente();

        $this->actingAs($usuario)
            ->post(route('password.change'), [
                'current_password' => 'ClaveInicial123',
                'password' => 'NuevaClave456',
                'password_confirmation' => 'NuevaClave456',
            ])
            ->assertRedirect(route('home'));

        $usuario->refresh();
        $this->assertFalse((bool) $usuario->must_change_password);
        $this->assertTrue(Hash::check('NuevaClave456', $usuario->password));
        $this->assertDatabaseCount('auditorias', 1);
    }
}
