<?php

namespace App\Http\Controllers;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Enums\VehicleTransmission;
use App\Http\Requests\StoreVehiclePhotoRequest;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();
        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->string('direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';

        $allowedSort = ['created_at', 'make', 'model', 'year_made', 'price_minor', 'status'];
        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'created_at';
        }

        $vehicles = Vehicle::query()
            ->with(['photos' => fn ($q) => $q->where('is_primary', true)->limit(1)])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($w) use ($q) {
                    $w->where('make', 'ilike', "%{$q}%")
                        ->orWhere('model', 'ilike', "%{$q}%")
                        ->orWhere('vin', 'ilike', "%{$q}%")
                        ->orWhere('registration_number', 'ilike', "%{$q}%");
                });
            })
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Vehicles/Index', [
            'vehicles' => $vehicles,
            'filters' => ['status' => $status, 'q' => $q, 'sort' => $sort, 'direction' => $direction],
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Vehicles/Create', [
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $vehicle = Vehicle::create([
            ...$data,
            'slug' => $this->generateSlug($data['make'], $data['model']),
            'currency_code' => $data['currency_code'] ?? (string) config('branding.default_currency', 'GHS'),
            'created_by_user_id' => $request->user()?->getKey(),
            'listed_at' => ($data['status'] ?? null) === VehicleStatus::Available->value ? now() : null,
        ]);

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Vehicle added.');
    }

    public function show(Vehicle $vehicle): Response
    {
        $vehicle->load(['photos', 'createdBy:id,name']);

        return Inertia::render('Vehicles/Show', [
            'vehicle' => $vehicle,
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function edit(Vehicle $vehicle): Response
    {
        return Inertia::render('Vehicles/Edit', [
            'vehicle' => $vehicle,
            'options' => $this->formOptions(),
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();
        $wasListed = $vehicle->listed_at !== null;
        $becameAvailable = ($data['status'] ?? null) === VehicleStatus::Available->value;

        $vehicle->update([
            ...$data,
            'currency_code' => $data['currency_code'] ?? $vehicle->currency_code,
            'listed_at' => $becameAvailable && ! $wasListed ? now() : $vehicle->listed_at,
        ]);

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Vehicle updated.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        foreach ($vehicle->photos as $photo) {
            Storage::disk($photo->disk)->delete($photo->path);
        }
        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', 'Vehicle removed.');
    }

    /**
     * Clone an existing vehicle 1..50 times. Each copy inherits all spec
     * fields and a fresh independent set of photo files, but the unique
     * per-unit fields (VIN, registration_number, listed_at) are blanked
     * and status is reset to draft so staff can fill in the missing
     * details before listing.
     */
    public function duplicate(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $request->validate([
            'count' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $count = max(1, min(50, (int) $request->integer('count', 1)));
        $vehicle->loadMissing('photos');

        $created = [];

        for ($i = 0; $i < $count; $i++) {
            /** @var Vehicle $clone */
            $clone = $vehicle->replicate(['vin', 'registration_number', 'listed_at']);
            $clone->slug = $this->generateSlug($vehicle->make, $vehicle->model);
            $clone->status = VehicleStatus::Draft;
            $clone->created_by_user_id = $request->user()?->getKey();
            $clone->listed_at = null;
            $clone->save();

            foreach ($vehicle->photos as $photo) {
                $ext = pathinfo($photo->path, PATHINFO_EXTENSION) ?: 'bin';
                $newFilename = Str::ulid()->toBase32().'.'.$ext;
                $newPath = "vehicles/{$clone->id}/{$newFilename}";

                try {
                    Storage::disk($photo->disk)->copy($photo->path, $newPath);
                } catch (\Throwable) {
                    continue;
                }

                VehiclePhoto::create([
                    'vehicle_id' => $clone->id,
                    'disk' => $photo->disk,
                    'path' => $newPath,
                    'mime' => $photo->mime,
                    'size_bytes' => $photo->size_bytes,
                    'alt_text' => $photo->alt_text,
                    'sort_order' => $photo->sort_order,
                    'is_primary' => $photo->is_primary,
                ]);
            }

            $created[] = $clone;
        }

        if ($count === 1) {
            return redirect()
                ->route('vehicles.edit', $created[0])
                ->with('success', 'Vehicle duplicated. Fill in VIN, registration, color, mileage, then save.');
        }

        return redirect()
            ->route('vehicles.index', ['status' => 'draft'])
            ->with('success', "Created {$count} drafts. Open each to add VIN, registration, and any unit-specific details.");
    }

    public function uploadPhotos(StoreVehiclePhotoRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $disk = (string) config('uploads.documents_disk', 'local');
        $nextSort = (int) $vehicle->photos()->max('sort_order') + 1;

        foreach ($request->file('photos', []) as $file) {
            $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
            $filename = Str::ulid()->toBase32().'.'.$ext;
            $path = Storage::disk($disk)->putFileAs("vehicles/{$vehicle->id}", $file, $filename);

            VehiclePhoto::create([
                'vehicle_id' => $vehicle->id,
                'disk' => $disk,
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'alt_text' => $request->string('alt_text')->toString() ?: null,
                'sort_order' => $nextSort++,
                'is_primary' => ! $vehicle->photos()->where('is_primary', true)->exists(),
            ]);
        }

        return back()->with('success', 'Photos added.');
    }

    public function deletePhoto(Vehicle $vehicle, VehiclePhoto $photo): RedirectResponse
    {
        abort_if($photo->vehicle_id !== $vehicle->id, 404);
        Storage::disk($photo->disk)->delete($photo->path);
        $photo->delete();

        return back()->with('success', 'Photo removed.');
    }

    public function makePrimary(Vehicle $vehicle, VehiclePhoto $photo): RedirectResponse
    {
        abort_if($photo->vehicle_id !== $vehicle->id, 404);
        $vehicle->photos()->update(['is_primary' => false]);
        $photo->update(['is_primary' => true]);

        return back();
    }

    public function viewPhoto(VehiclePhoto $photo): StreamedResponse
    {
        return Storage::disk($photo->disk)->response(
            $photo->path,
            $photo->path,
            ['Content-Type' => $photo->mime ?: 'application/octet-stream'],
        );
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function statusOptions(): array
    {
        return collect(VehicleStatus::cases())
            ->map(fn (VehicleStatus $s) => ['value' => $s->value, 'label' => $s->label()])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<int, array{value:string,label:string}>>
     */
    private function formOptions(): array
    {
        return [
            'statuses' => $this->statusOptions(),
            'conditions' => collect(VehicleCondition::cases())
                ->map(fn (VehicleCondition $c) => ['value' => $c->value, 'label' => $c->label()])
                ->values()
                ->all(),
            'body_types' => collect(VehicleBodyType::cases())
                ->map(fn (VehicleBodyType $b) => ['value' => $b->value, 'label' => $b->label()])
                ->values()
                ->all(),
            'fuel_types' => collect(VehicleFuelType::cases())
                ->map(fn (VehicleFuelType $f) => ['value' => $f->value, 'label' => $f->label()])
                ->values()
                ->all(),
            'transmissions' => collect(VehicleTransmission::cases())
                ->map(fn (VehicleTransmission $t) => ['value' => $t->value, 'label' => $t->label()])
                ->values()
                ->all(),
        ];
    }

    private function generateSlug(string $make, string $model): string
    {
        $base = Str::slug("{$make}-{$model}");
        $slug = $base;
        $i = 2;
        while (Vehicle::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
