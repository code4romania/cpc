<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\OrganizationLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationLocation>
 */
class OrganizationLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => null,
            'address' => fake()->address(),
            'phones' => [fake()->phoneNumber()],
            'emails' => [fake()->companyEmail()],
            'sort_order' => 0,
        ];
    }
}
