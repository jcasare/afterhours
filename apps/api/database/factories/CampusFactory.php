<?php

namespace Database\Factories;

use App\Domains\Campus\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Campus> */
class CampusFactory extends Factory
{
    protected $model = Campus::class;

    public function definition(): array
    {
        $short = strtoupper(fake()->unique()->lexify('???U'));

        return [
            'slug' => Str::lower($short),
            'name' => fake()->city().' University',
            'short_name' => $short,
            'city' => fake()->city(),
            'is_active' => true,
        ];
    }

    public function withDomain(string $domain): static
    {
        return $this->afterCreating(fn (Campus $campus) => $campus->emailDomains()->create(['domain' => $domain]));
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
