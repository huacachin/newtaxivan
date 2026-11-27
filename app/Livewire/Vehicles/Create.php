<?php

namespace App\Livewire\Vehicles;

use App\Models\Driver;
use App\Models\Headquarter;
use App\Models\Owner;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Services\CostPerPlateGenerator;
use App\Services\Factiliza;
use App\Services\SupportRecordRelinker;
use App\Services\VehicleCatalogs;
use App\Services\VehicleOrder;
use App\Traits\ConvertsBlankToNull;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use ConvertsBlankToNull;
    use WithFileUploads;

    public $headquarter;

    public $entry_date;

    public $termination_date;

    public $class = '';

    public $brand = '';

    public $year;

    public $model;

    public $bodywork = '';

    public $color;

    public $type;

    public $affiliated_company;

    public $condition;

    public $owner_id;

    public $driver_id;

    public bool $not_working = false;

    public $fuel;

    public $soat_date;

    public $technical_review;

    public $certificate_date;

    public $detail;

    public $plate;

    public $sort_order;

    public $seats = 0;

    public $passengers = 0;

    public $new_images = [];

    public $image_files = [];

    public $listDrivers;

    public $listOwners;

    public $listHeadquarters;

    /**
     * Campos que llenó la consulta de placa (se pintan distinto para que se
     * revisen antes de guardar).
     *
     * @var list<string>
     */
    public array $autoFilled = [];

    public function rules()
    {
        return [
            'plate' => 'required|string|min:6|max:20|unique:vehicles,plate',
            'entry_date' => 'nullable|date',
            'termination_date' => 'nullable|date',
            'headquarter' => 'nullable|string|max:255',
            'class' => 'nullable|string|max:50',
            'brand' => 'nullable|string|max:100',
            'year' => 'nullable|integer',
            'model' => 'nullable|string|max:100',
            'bodywork' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:50',
            'affiliated_company' => 'nullable|string|max:255',
            'condition' => 'required|string|min:1|max:255',
            'owner_id' => 'nullable|exists:owners,id',
            'not_working' => 'boolean',
            'driver_id' => [
                'nullable',
                'exists:drivers,id',
                function ($attribute, $value, $fail) {
                    if ($conflict = $this->driverConflict()) {
                        $fail("Este conductor ya está asignado al vehículo {$conflict->plate}.");
                    }
                },
            ],
            'fuel' => 'nullable|string|max:50',
            'soat_date' => 'nullable|date',
            'technical_review' => 'nullable|date',
            'certificate_date' => 'nullable|date',
            'detail' => 'nullable|string',
            'new_images' => 'nullable|array|max:10',
            'new_images.*' => 'image|max:5120',
            'sort_order' => 'required|integer|min:1',
            'seats' => 'nullable|integer',
            'passengers' => 'nullable|integer',
        ];
    }

    private function driverConflict(): ?Vehicle
    {
        if (! $this->driver_id) {
            return null;
        }

        return Vehicle::where('driver_id', $this->driver_id)
            ->whereRaw("LOWER(TRIM(status)) = 'active'")
            ->orderBy('sort_order')
            ->first();
    }

    /**
     * Consulta la placa en Factiliza y llena marca, modelo y color. La placa
     * ya registrada se avisa sin gastar la consulta.
     */
    public function lookupPlate(Factiliza $api): void
    {
        $this->autoFilled = [];
        $this->resetErrorBag('plate');

        $plate = strtoupper(trim((string) $this->plate));
        if ($plate === '') {
            $this->addError('plate', 'Escribe la placa que quieres consultar.');

            return;
        }

        $registered = Vehicle::whereRaw("REPLACE(REPLACE(UPPER(plate), '-', ''), ' ', '') = ?", [preg_replace('/[^A-Z0-9]/', '', $plate)])->first();
        if ($registered) {
            $this->addError('plate', "La placa {$registered->plate} ya está registrada (COD {$registered->sort_order}).");

            return;
        }

        $result = $api->plate($plate);
        if (! $result['ok']) {
            $this->dispatch('errorAlert', ['message' => $result['error'].' Puedes completar los datos a mano.']);

            return;
        }

        foreach ($result['data'] as $field => $value) {
            if ($value !== '') {
                $this->{$field} = VehicleCatalogs::canonical($field, $value);
                $this->autoFilled[] = $field;
            }
        }

        if ($this->autoFilled === []) {
            $this->dispatch('errorAlert', ['message' => "La consulta de la placa {$plate} no trajo marca, modelo ni color. Completa los datos a mano."]);

            return;
        }

        $this->dispatch('successAlert', ['message' => "Datos de la placa {$plate} cargados. Verifica antes de guardar."]);
    }

    public function updatedNotWorking()
    {
        if ($this->not_working) {
            $this->driver_id = null;
            $this->resetErrorBag('driver_id');
        }
    }

    public function updatedDriverId()
    {
        if ($conflict = $this->driverConflict()) {
            $driver = $this->listDrivers->firstWhere('id', (int) $this->driver_id);
            $name = $driver->name ?? 'El conductor seleccionado';
            $this->addError('driver_id', "Este conductor ya está asignado al vehículo {$conflict->plate}.");
            $this->dispatch('errorAlert', ['message' => "{$name} ya está asignado al vehículo {$conflict->plate} (cod {$conflict->sort_order}). Cambia el conductor para poder guardar."]);
        } else {
            $this->resetErrorBag('driver_id');
        }
    }

    protected $validationAttributes = [
        'sort_order' => 'orden',
        'plate' => 'placa',
        'headquarter' => 'sede',
        'class' => 'categoria',
        'brand' => 'marca',
        'model' => 'modelo',
        'bodywork' => 'carroceria',
        'tipo' => 'modalidad',
        'condition' => 'condición',
        'affiliated_company' => 'empresa asociada',
        'owner_id' => 'propietario',
        'driver_id' => 'conductor',
        'fuel' => 'combustible',
        'detail' => 'detalles',
    ];

    public function mount()
    {
        $today = Carbon::today()->toDateString();
        $this->entry_date = $today;
        $this->termination_date = null;
        $this->certificate_date = $today;
        $this->soat_date = $today;
        $this->technical_review = $today;
        // Un vehículo nuevo va al final del orden; si se escribe otro número, los demás se corren
        $this->sort_order = VehicleOrder::next();
        $this->listOwners = Owner::all();
        $this->listDrivers = Driver::all();
        $this->listHeadquarters = Headquarter::all();
    }

    public function save()
    {
        try {
            if ($this->termination_date === '0000-00-00' || $this->termination_date === '') {
                $this->termination_date = null;
            }
            // Un campo vaciado (p. ej. el conductor quitado con la x) llega como ''
            $this->blankToNullProps(Vehicle::BLANK_AS_NULL);

            $this->validate();

            $payload = [
                'sort_order' => $this->sort_order,
                'plate' => $this->plate,
                'headquarters' => $this->headquarter,
                'entry_date' => $this->entry_date,
                'termination_date' => $this->termination_date,
                // Con fecha de baja hoy o antes nace inactivo (Vehicle::statusForTermination)
                'status' => Vehicle::statusForTermination(
                    $this->termination_date ? Carbon::parse($this->termination_date)->toDateString() : null,
                    Carbon::today()->toDateString()
                ),
                'class' => $this->class,
                'brand' => $this->brand,
                'year' => $this->year,
                'model' => $this->model,
                'bodywork' => $this->bodywork,
                'color' => $this->color,
                'type' => $this->type,
                'affiliated_company' => $this->affiliated_company,
                'condition' => $this->condition,
                'owner_id' => $this->owner_id,
                // "No trabaja" libera al conductor y estampa hoy para contar los dias
                'not_working_since' => $this->not_working ? Carbon::today()->toDateString() : null,
                'driver_id' => $this->not_working ? null : $this->driver_id,
                'fuel' => $this->fuel,
                'soat_date' => $this->soat_date,
                'certificate_date' => $this->certificate_date,
                'technical_review' => $this->technical_review,
                'detail' => $this->detail,
                'seats' => $this->seats,
                'passengers' => $this->passengers,
            ];

            $relinker = app(SupportRecordRelinker::class);
            $costGenerator = app(CostPerPlateGenerator::class);
            $relinked = null;
            $costs = null;
            $moved = 0;

            DB::transaction(function () use ($payload, $relinker, $costGenerator, &$relinked, &$costs, &$moved) {
                $vehicle = Vehicle::create($payload);

                // Los activos van del 1 al último: entra en el orden escrito y los que siguen se corren
                $moved = VehicleOrder::arrange($vehicle, (int) $payload['sort_order']);

                foreach ($this->image_files as $file) {
                    $path = $file->storePublicly('vehicles', 'public');
                    VehicleImage::create([
                        'vehicle_id' => $vehicle->id,
                        'image_path' => $path,
                    ]);
                }

                // Registros que entraron como apoyo antes de existir el vehículo
                $relinked = $relinker->relink($vehicle);

                // Costos del mes en curso (la generación mensual ya corrió sin él)
                $costs = $costGenerator->generateForVehicle($vehicle);

                // Lo escrito nuevo en los selects sale la próxima vez
                VehicleCatalogs::rememberFrom($payload);
            });

            $message = 'Vehículo creado correctamente.'.VehicleOrder::movedMessage($moved);
            if ($relinked && ($summary = $relinker->summaryMessage($relinked))) {
                $message .= ' '.$summary;
            }
            if ($costs && ($costs['monthly'] > 0 || $costs['daily'] > 0)) {
                $message .= ' Se generaron sus costos por placa del mes actual.';
            }

            session()->flash('vehicle_success', $message);
            $this->redirectRoute('settings.vehicles.index');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            session()->flash('vehicle_error', 'Error al guardar: '.$e->getMessage());
            $this->redirectRoute('settings.vehicles.index');
        }
    }

    public function clean()
    {

        $this->reset(['plate', 'headquarter', 'entry_date', 'termination_date', 'class', 'brand', 'year', 'model', 'bodywork', 'color', 'type', 'affiliated_company', 'condition', 'owner_id', 'driver_id', 'not_working', 'fuel', 'soat_date', 'technical_review', 'certificate_date', 'detail', 'sort_order', 'seats', 'passengers', 'new_images', 'image_files', 'autoFilled']);

        $this->mount();
    }

    public function updatedNewImages(): void
    {
        foreach ($this->new_images as $file) {
            $this->image_files[] = $file;
        }
        $this->new_images = [];
    }

    public function removeNewImage(int $index): void
    {
        array_splice($this->image_files, $index, 1);
    }

    public function render()
    {
        return view('livewire.vehicles.create', [
            'catalogOptions' => VehicleCatalogs::forValues($this->only(VehicleCatalogs::TYPES)),
        ]);
    }
}
