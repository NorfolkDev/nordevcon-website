<?php

namespace Database\Factories;

use App\Enums\SponsorPackage;
use App\Models\Sponsor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sponsor>
 */
class SponsorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'package' => fake()->randomElement(SponsorPackage::cases()),
            'description' => fake()->paragraph(),
            'website' => fake()->url(),
            'sort' => 0,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
