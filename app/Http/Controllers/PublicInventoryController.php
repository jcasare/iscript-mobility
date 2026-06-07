<?php

namespace App\Http\Controllers;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicInventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $body = $request->string('body')->toString();
        $fuel = $request->string('fuel')->toString();

        $vehicles = Vehicle::query()
            ->with(['photos' => fn ($q) => $q->where('is_primary', true)->limit(1)])
            ->where('status', VehicleStatus::Available->value)
            ->when($body !== '', fn ($q) => $q->where('body_type', $body))
            ->when($fuel !== '', fn ($q) => $q->where('fuel_type', $fuel))
            ->latest('listed_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Inventory/Index', [
            'vehicles' => $vehicles,
            'filters' => ['body' => $body, 'fuel' => $fuel],
            'options' => [
                'body_types' => collect(VehicleBodyType::cases())
                    ->map(fn ($b) => ['value' => $b->value, 'label' => $b->label()])
                    ->values()
                    ->all(),
                'fuel_types' => collect(VehicleFuelType::cases())
                    ->map(fn ($f) => ['value' => $f->value, 'label' => $f->label()])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function show(Vehicle $vehicle): Response
    {
        abort_unless(
            in_array($vehicle->status, [VehicleStatus::Available, VehicleStatus::Reserved], true),
            404,
        );

        $vehicle->load('photos');

        return Inertia::render('Inventory/Show', [
            'vehicle' => $vehicle,
        ]);
    }
}
