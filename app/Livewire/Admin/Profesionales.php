<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Notifications\InvitacionProfesional;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Pantalla "Profesionales" (solo admin): alta con invitación por email, edición,
 * activar/desactivar, reenviar la invitación y "Yo también atiendo".
 */
class Profesionales extends Component
{
    public bool $mostrarFormulario = false;

    /** Id del perfil que se edita, o null si es uno nuevo. */
    public ?int $editandoId = null;

    public string $nombre = '';

    /** Solo se carga al crear: después no se cambia (es el usuario para ingresar). */
    public string $email = '';

    public ?string $descripcion = null;

    /**
     * Ids de los servicios marcados en el formulario.
     *
     * @var list<int|string>
     */
    public array $serviciosElegidos = [];

    /** Mensaje de confirmación que se muestra arriba de la lista. */
    public ?string $aviso = null;

    public function nuevo(): void
    {
        $this->limpiarFormulario();
        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $profesional = Profesional::with('user')->findOrFail($id);

        $this->limpiarFormulario();
        $this->editandoId = $profesional->id;
        $this->nombre = $profesional->user->name;
        $this->email = $profesional->user->email;
        $this->descripcion = $profesional->descripcion;
        $this->serviciosElegidos = $profesional->servicios()->pluck('servicios.id')->all();
        $this->mostrarFormulario = true;
    }

    public function cancelar(): void
    {
        $this->limpiarFormulario();
    }

    protected function rules(): array
    {
        $reglas = [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:100'],
            'serviciosElegidos' => ['array'],
            'serviciosElegidos.*' => ['integer', 'exists:servicios,id'],
        ];

        if (! $this->editandoId) {
            $reglas['email'] = ['required', 'string', 'lowercase', 'email', 'max:255'];
        }

        return $reglas;
    }

    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'el nombre',
            'email' => 'el email',
            'descripcion' => 'la descripción',
            'serviciosElegidos.*' => 'el servicio',
        ];
    }

    public function guardar(): void
    {
        $this->email = Str::lower(trim($this->email));
        $this->validate();

        if ($this->editandoId) {
            $profesional = Profesional::with('user')->findOrFail($this->editandoId);
            $profesional->update(['descripcion' => $this->descripcion ?: null]);
            $profesional->user->update(['name' => trim($this->nombre)]);
            $this->guardarServicios($profesional);
            $this->aviso = 'Cambios guardados.';
        } else {
            $this->validarEmailLibre();

            $user = DB::transaction(function () {
                // Contraseña al azar: la persona crea la suya desde el email de invitación.
                $user = new User([
                    'name' => trim($this->nombre),
                    'email' => $this->email,
                    'password' => Str::random(40),
                ]);
                $user->role = Role::Profesional;
                $user->save();

                $this->guardarServicios($user->profesional()->create(['descripcion' => $this->descripcion ?: null]));

                return $user;
            });

            $user->notify(new InvitacionProfesional);
            $this->aviso = "Listo. Le mandamos a {$user->email} un email para crear su contraseña.";
        }

        $this->limpiarFormulario();
    }

    /**
     * Guarda los servicios marcados. En el formulario solo aparecen los servicios activos,
     * así que conservamos las asignaciones a servicios inactivos (por si se reactivan).
     */
    private function guardarServicios(Profesional $profesional): void
    {
        $inactivosAsignados = $profesional->servicios()->where('activo', false)->pluck('servicios.id');
        $activosElegidos = Servicio::activos()->whereIn('id', $this->serviciosElegidos)->pluck('id');

        $profesional->servicios()->sync($activosElegidos->merge($inactivosAsignados)->all());
    }

    /**
     * El email no puede ser de otro usuario. Si es de un cliente, avisamos claro:
     * no le cambiamos el rol a un cliente sin querer.
     */
    private function validarEmailLibre(): void
    {
        $existente = User::where('email', $this->email)->first();

        if ($existente) {
            throw ValidationException::withMessages([
                'email' => $existente->isCliente()
                    ? 'Ese email es de un cliente registrado. Usá otro email para el profesional.'
                    : 'Ya hay un usuario con ese email.',
            ]);
        }
    }

    public function alternarActivo(int $id): void
    {
        $profesional = Profesional::findOrFail($id);
        $profesional->update(['activo' => ! $profesional->activo]);
    }

    public function reenviarInvitacion(int $id): void
    {
        $user = Profesional::with('user')->findOrFail($id)->user;

        if ($user->isProfesional()) {
            $user->notify(new InvitacionProfesional);
            $this->aviso = "Reenviamos la invitación a {$user->email}.";
        }
    }

    /**
     * "Yo también atiendo": crea el perfil de profesional del admin (sin cambiar su rol).
     */
    public function yoTambienAtiendo(): void
    {
        $perfil = Auth::user()->profesional()->firstOrCreate();

        if (! $perfil->activo) {
            $perfil->update(['activo' => true]);
        }

        $this->aviso = 'Listo: ahora también figurás como profesional.';
    }

    private function limpiarFormulario(): void
    {
        $this->reset('mostrarFormulario', 'editandoId', 'nombre', 'email', 'descripcion', 'serviciosElegidos');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.profesionales', [
            'profesionales' => Profesional::with(['user', 'servicios' => fn ($q) => $q->activos()->ordenados()])->get()->sortBy(fn ($p) => Str::lower($p->user->name))->values(),
            'adminAtiende' => Auth::user()->profesional()->exists(),
            'serviciosActivos' => $this->mostrarFormulario ? Servicio::activos()->ordenados()->get() : collect(),
        ]);
    }
}
