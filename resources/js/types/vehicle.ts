export type VehicleStatus = 'draft' | 'available' | 'reserved' | 'assigned' | 'sold' | 'rented' | 'maintenance' | 'retired';
export type VehicleCondition = 'new' | 'used' | 'certified_preowned';
export type VehicleBodyType = 'sedan' | 'suv' | 'hatchback' | 'crossover' | 'pickup' | 'van' | 'coupe' | 'wagon';
export type VehicleFuelType = 'petrol' | 'diesel' | 'electric' | 'hybrid' | 'plugin_hybrid';
export type VehicleTransmission = 'automatic' | 'manual' | 'cvt' | 'single_speed';

export interface VehiclePhoto {
    id: number;
    ulid: string;
    vehicle_id: number;
    disk: string;
    path: string;
    mime: string | null;
    size_bytes: number | null;
    alt_text: string | null;
    sort_order: number;
    is_primary: boolean;
}

export interface Vehicle {
    id: number;
    ulid: string;
    slug: string;
    make: string;
    model: string;
    year_made: number;
    trim: string | null;
    vin: string | null;
    registration_number: string | null;
    color: string | null;
    mileage_km: number;
    condition: VehicleCondition;
    body_type: VehicleBodyType | null;
    fuel_type: VehicleFuelType | null;
    transmission: VehicleTransmission | null;
    seats: number | null;
    price_minor: number | null;
    work_and_pay_price_minor: number | null;
    currency_code: string;
    status: VehicleStatus;
    description: string | null;
    features: string[] | null;
    display_name: string;
    listed_at: string | null;
    created_at: string;
    updated_at: string;
    photos?: VehiclePhoto[];
    created_by?: { id: number; name: string } | null;
}
