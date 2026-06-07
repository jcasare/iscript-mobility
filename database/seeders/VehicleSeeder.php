<?php

namespace Database\Seeders;

use App\Enums\VehicleBodyType;
use App\Enums\VehicleCondition;
use App\Enums\VehicleFuelType;
use App\Enums\VehicleStatus;
use App\Enums\VehicleTransmission;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VehicleSeeder extends Seeder
{
    /**
     * Seed real-world vehicles iScript Autos has in stock. Replaces the
     * old config/inventory.php static list. Idempotent so dev refresh and
     * production seeding are both safe.
     */
    public function run(): void
    {
        $eado = Vehicle::updateOrCreate(
            ['slug' => 'changan-eado-ev460'],
            [
                'make' => 'Changan',
                'model' => 'Eado EV460',
                'year_made' => 2024,
                'trim' => null,
                'vin' => null,
                'color' => 'Pearl White',
                'mileage_km' => 0,
                'condition' => VehicleCondition::New->value,
                'body_type' => VehicleBodyType::Sedan->value,
                'fuel_type' => VehicleFuelType::Electric->value,
                'transmission' => VehicleTransmission::SingleSpeed->value,
                'seats' => 5,
                'price_minor' => 21_000_000,
                'work_and_pay_price_minor' => 23_600_000,
                'currency_code' => 'GHS',
                'status' => VehicleStatus::Available->value,
                'description' => 'Long-range electric sedan with 460km range, fast-charge capable. Comprehensive 1-year insurance bundled with every Work & Pay deal. Outright purchase includes 1-year warranty.',
                'features' => [
                    '460km battery range',
                    'Fast DC charging',
                    'Bluetooth + Android Auto / CarPlay',
                    'Reverse camera + parking sensors',
                    'Cruise control',
                    'Power windows + locks',
                    'Climate control',
                ],
                'listed_at' => now(),
            ],
        );

        $this->seedPhotosFromPublic($eado, [
            'images/inventory/eado-ev460/front.jpg' => ['alt' => 'Changan Eado EV460 front', 'primary' => true],
            'images/inventory/eado-ev460/exterior.jpg' => ['alt' => 'Changan Eado EV460 exterior', 'primary' => false],
            'images/inventory/eado-ev460/interior.jpg' => ['alt' => 'Changan Eado EV460 interior', 'primary' => false],
        ]);
    }

    /**
     * @param  array<string, array{alt:string, primary:bool}>  $photos
     */
    private function seedPhotosFromPublic(Vehicle $vehicle, array $photos): void
    {
        $disk = (string) config('uploads.documents_disk', 'local');
        $vehicle->photos()->delete();

        $i = 1;
        foreach ($photos as $publicPath => $meta) {
            $absolute = public_path($publicPath);
            if (! is_file($absolute)) {
                continue;
            }

            $ext = pathinfo($absolute, PATHINFO_EXTENSION) ?: 'jpg';
            $filename = Str::ulid()->toBase32().'.'.$ext;
            $stored = Storage::disk($disk)->putFileAs(
                "vehicles/{$vehicle->id}",
                new File($absolute),
                $filename,
            );

            VehiclePhoto::create([
                'vehicle_id' => $vehicle->id,
                'disk' => $disk,
                'path' => $stored,
                'mime' => mime_content_type($absolute) ?: null,
                'size_bytes' => filesize($absolute) ?: null,
                'alt_text' => $meta['alt'],
                'sort_order' => $i,
                'is_primary' => $meta['primary'],
            ]);
            $i++;
        }
    }
}
