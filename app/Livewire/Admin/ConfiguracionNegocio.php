<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\EditaFranjas;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\User;
use App\Support\ColoresDeMarca;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Pantalla "Mi negocio" (solo admin): nombre, contacto, imagen (logo, color y portada)
 * y horarios de atención.
 */
class ConfiguracionNegocio extends Component
{
    use EditaFranjas, WithFileUploads;

    public string $nombre = '';

    public ?string $descripcion = null;

    public ?string $telefono = null;

    /** WhatsApp del negocio (Sprint 7, HU3). */
    public ?string $whatsapp = null;

    public ?string $email = null;

    public ?string $direccion = null;

    /** Archivo nuevo elegido en el formulario (todavía no guardado). */
    public $logo = null;

    /** Logo actual guardado, para mostrar la vista previa. */
    public ?string $logoActual = null;

    /** Color de marca elegido (Sprint 7, HU1): clave de ColoresDeMarca. */
    public string $color = ColoresDeMarca::POR_DEFECTO;

    /** Foto de portada nueva elegida en el formulario (Sprint 7, HU1). */
    public $portada = null;

    /** Portada actual guardada, para la vista previa. */
    public ?string $portadaActual = null;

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

        $this->fill($negocio->only(['nombre', 'descripcion', 'telefono', 'whatsapp', 'email', 'direccion']));
        $this->logoActual = $negocio->logoUrl();
        $this->color = $negocio->colorMarca();
        $this->portadaActual = $negocio->portadaUrl();

        $this->cargarFranjas(HorarioAtencion::orderBy('dia_semana')->orderBy('apertura')->get());
    }

    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            // Mismas reglas que el teléfono del cliente: números, espacios, guiones y "+" inicial.
            'whatsapp' => User::reglasTelefono(obligatorio: false),
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            // Hasta 1 MB: alcanza para un logo y no llena el disco del hosting.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'color' => ['required', Rule::in(array_keys(ColoresDeMarca::PALETAS))],
            // Hasta 2 MB: una foto de celular achicada; más pesada tarda en cargar la vidriera.
            'portada' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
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
            'whatsapp' => 'el WhatsApp',
            'direccion' => 'la dirección',
            'logo' => 'el logo',
            'color' => 'el color',
            'portada' => 'la foto de portada',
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
                'whatsapp' => $this->whatsapp ?: null,
                'email' => $this->email ?: null,
                'direccion' => $this->direccion ?: null,
                'color' => $this->color,
            ]);

            if ($this->logo) {
                $anterior = $negocio->logo_path;
                $negocio->logo_path = $this->logo->store('logos', Negocio::DISCO_LOGO);

                if ($anterior) {
                    Storage::disk(Negocio::DISCO_LOGO)->delete($anterior);
                }
            }

            if ($this->portada) {
                $anterior = $negocio->portada_path;
                $negocio->portada_path = $this->portada->store('portadas', Negocio::DISCO_LOGO);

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
            $this->portadaActual = $negocio->portadaUrl();
        });

        $this->reset('logo', 'portada');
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

    public function quitarPortada(): void
    {
        $negocio = Negocio::query()->first();

        if ($negocio?->portada_path) {
            Storage::disk(Negocio::DISCO_LOGO)->delete($negocio->portada_path);
            $negocio->portada_path = null;
            $negocio->save();
        }

        $this->portadaActual = null;
    }

    /** ¿El WhatsApp escrito tiene un formato válido? (para mostrar el botón Probar) */
    private function whatsappValido(): bool
    {
        return filled($this->whatsapp)
            && validator(['w' => $this->whatsapp], ['w' => User::reglasTelefono()])->passes();
    }

    public function render()
    {
        return view('livewire.admin.configuracion-negocio', [
            'dias' => HorarioAtencion::DIAS,
            'colores' => ColoresDeMarca::PALETAS,
            // Vista previa: el color elegido se aplica antes de guardar (solo dentro del recuadro).
            'variablesVistaPrevia' => ColoresDeMarca::variablesCss($this->color),
            // Botón "Probar": abre el chat con el número que está escrito (aunque no se haya guardado).
            'whatsappPrueba' => $this->whatsappValido() ? WhatsApp::url($this->whatsapp, 'Prueba del turnero') : null,
        ]);
    }
}
