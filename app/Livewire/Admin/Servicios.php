<?php

namespace App\Livewire\Admin;

use App\Models\Servicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Pantalla "Servicios" (solo admin): alta, edición, activar/desactivar y orden.
 *
 * El formulario se abre arriba de la lista, tanto para crear como para editar.
 */
class Servicios extends Component
{
    /** ¿Se ve el formulario? */
    public bool $mostrarFormulario = false;

    /** Id del servicio que se edita, o null si es uno nuevo. */
    public ?int $editandoId = null;

    public string $nombre = '';

    public ?string $descripcion = null;

    /** Duración en minutos. Llega como texto desde el input y se valida como entero. */
    public $duracion = 30;

    /** Precio opcional (vacío = sin precio). */
    public $precio = null;

    public function nuevo(): void
    {
        $this->limpiarFormulario();
        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $servicio = Servicio::findOrFail($id);

        $this->limpiarFormulario();
        $this->editandoId = $servicio->id;
        $this->nombre = $servicio->nombre;
        $this->descripcion = $servicio->descripcion;
        $this->duracion = $servicio->duracion_minutos;
        // Sin ",00" si el precio es entero, para que se lea más limpio en el input.
        $this->precio = $servicio->precio === null ? null : rtrim(rtrim($servicio->precio, '0'), '.');
        $this->mostrarFormulario = true;
    }

    public function cancelar(): void
    {
        $this->limpiarFormulario();
    }

    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('servicios', 'nombre')->ignore($this->editandoId)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'duracion' => ['required', 'integer', 'min:'.Servicio::DURACION_MINIMA, 'max:'.Servicio::DURACION_MAXIMA, 'multiple_of:5'],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nombre.unique' => 'Ya hay un servicio con ese nombre.',
            'duracion.multiple_of' => 'La duración va de 5 en 5 minutos.',
            'duracion.min' => 'La duración mínima es de 5 minutos.',
            'duracion.max' => 'La duración máxima es de 480 minutos (8 horas).',
            'precio.min' => 'El precio no puede ser negativo.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'el nombre',
            'descripcion' => 'la descripción',
            'duracion' => 'la duración',
            'precio' => 'el precio',
        ];
    }

    public function guardar(): void
    {
        // Aceptamos precio con coma decimal ("1250,50"), como se escribe en Argentina.
        if (is_string($this->precio)) {
            $this->precio = trim($this->precio) === '' ? null : str_replace(',', '.', trim($this->precio));
        }

        $this->validate();

        $datos = [
            'nombre' => trim($this->nombre),
            'descripcion' => $this->descripcion ?: null,
            'duracion_minutos' => (int) $this->duracion,
            'precio' => $this->precio,
        ];

        if ($this->editandoId) {
            Servicio::findOrFail($this->editandoId)->update($datos);
        } else {
            // Los nuevos van al final de la lista.
            Servicio::create($datos + ['orden' => (int) Servicio::max('orden') + 1]);
        }

        $this->limpiarFormulario();
        $this->dispatch('servicio-guardado');
    }

    public function alternarActivo(int $id): void
    {
        $servicio = Servicio::findOrFail($id);
        $servicio->update(['activo' => ! $servicio->activo]);
    }

    public function subir(int $id): void
    {
        $this->mover($id, -1);
    }

    public function bajar(int $id): void
    {
        $this->mover($id, 1);
    }

    /**
     * Intercambia el servicio con su vecino de arriba (-1) o de abajo (+1).
     * Antes renumera todo 1, 2, 3... para que no haya empates en "orden".
     */
    private function mover(int $id, int $direccion): void
    {
        DB::transaction(function () use ($id, $direccion) {
            $ids = Servicio::ordenados()->pluck('id')->all();
            $posicion = array_search($id, $ids, true);
            $destino = $posicion === false ? false : $posicion + $direccion;

            if ($destino !== false && isset($ids[$destino])) {
                [$ids[$posicion], $ids[$destino]] = [$ids[$destino], $ids[$posicion]];
            }

            foreach ($ids as $indice => $servicioId) {
                Servicio::whereKey($servicioId)->update(['orden' => $indice + 1]);
            }
        });
    }

    private function limpiarFormulario(): void
    {
        $this->reset('mostrarFormulario', 'editandoId', 'nombre', 'descripcion', 'duracion', 'precio');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.servicios', [
            // Cuántos profesionales activos hacen cada servicio (para el aviso de "nadie lo hace").
            'servicios' => Servicio::ordenados()
                ->withCount(['profesionales as profesionales_activos_count' => fn ($q) => $q->where('activo', true)])
                ->get(),
        ]);
    }
}
