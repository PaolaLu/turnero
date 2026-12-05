<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\EditaFranjas;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Pantalla "Mi negocio" (solo admin): nombre, contacto, logo y horarios de atención.
 */
class ConfiguracionNegocio extends Component
{
    use EditaFranjas, WithFileUploads;

    public string $nombre = '';

    public ?string $descripcion = null;

    public ?string $telefono = null;

    public ?string $email = null;

    public ?string $direccion = null;

    /** Archivo nuevo elegido en el formulario (todavía no guardado). */
    public $logo = null;

    /** Logo actual guardado, para mostrar la vista previa. */
    public ?string $logoActual = null;

    /**
     * Franjas por día: [1 => [['apertura' => '09:00', 'cierre' => '13:00'], ['apertura' => '16:00', ...]], 2 => [], ...]
     * Un día con la lista vacía está cerrado.
     *
     * @var array<int, list<array{apertura: ?string, cierre: ?string}>>
     */
    public array $horarios = [];

    public function mount(): void
    {
        $negocio = Negocio::actual();

        $this->fill($negocio->only(['nombre', 'descripcion', 'telefono', 'email', 'direccion']));
        $this->logoActual = $negocio->logoUrl();

        $this->cargarFranjas(HorarioAtencion::orderBy('dia_semana')->orderBy('apertura')->get());
    }

    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            // Hasta 1 MB: alcanza para un logo y no llena el disco del hosting.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ] + $this->reglasFranjas();
    }

    protected function messages(): array
    {
        return $this->mensajesFranjas();
    }

    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'el nombre del negocio',
            'descripcion' => 'la descripción',
            'telefono' => 'el teléfono',
            'direccion' => 'la dirección',
            'logo' => 'el logo',
        ];
    }

    public function guardar(): void
    {
        $this->validate();
        $this->validarFranjasSinSuperponer();

        DB::transaction(function () {
            $negocio = Negocio::query()->firstOrNew();
            $negocio->fill([
                'nombre' => $this->nombre,
                'descripcion' => $this->descripcion ?: null,
                'telefono' => $this->telefono ?: null,
                'email' => $this->email ?: null,
                'direccion' => $this->direccion ?: null,
            ]);

            if ($this->logo) {
                $anterior = $negocio->logo_path;
                $negocio->logo_path = $this->logo->store('logos', Negocio::DISCO_LOGO);

                if ($anterior) {
                    Storage::disk(Negocio::DISCO_LOGO)->delete($anterior);
                }
            }

            $negocio->save();

            // Reemplazamos todas las franjas por las del formulario (es una tabla chica).
            HorarioAtencion::query()->delete();
            foreach ($this->horarios as $dia => $franjas) {
                foreach ($franjas as $franja) {
                    HorarioAtencion::create(['dia_semana' => $dia] + $franja);
                }
            }

            $this->logoActual = $negocio->logoUrl();
        });

        $this->reset('logo');
        $this->dispatch('negocio-guardado');
    }

    public function quitarLogo(): void
    {
        $negocio = Negocio::query()->first();

        if ($negocio?->logo_path) {
            Storage::disk(Negocio::DISCO_LOGO)->delete($negocio->logo_path);
            $negocio->logo_path = null;
            $negocio->save();
        }

        $this->logoActual = null;
    }

    public function render()
    {
        return view('livewire.admin.configuracion-negocio', [
            'dias' => HorarioAtencion::DIAS,
        ]);
    }
}
