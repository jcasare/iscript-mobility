<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '+233'.fake()->numerify('#########'),
            'lead_type' => fake()->randomElement(LeadType::cases())->value,
            'status' => LeadStatus::New->value,
            'source' => fake()->randomElement(['web', 'referral', 'walk-in', 'social']),
            'region' => fake()->randomElement(['Greater Accra', 'Ashanti', 'Western', 'Central']),
            'occupation' => fake()->jobTitle(),
            'monthly_income_minor' => fake()->numberBetween(50000, 1500000) * 100,
            'monthly_income_currency' => 'GHS',
            'vehicle_preference' => fake()->randomElement(['Sedan', 'SUV', 'Pickup', 'Hatchback']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
