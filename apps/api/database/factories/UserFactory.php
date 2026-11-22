<?php

namespace Database\Factories;

use App\Domains\Campus\Models\Campus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->regexify('[a-z]{4}[0-9]{3}'),
            'display_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
        ];
    }

    public function withoutProfileSetup(): static
    {
        return $this->state(['username' => null, 'display_name' => null]);
    }

    public function staff(): static
    {
        return $this->state(['password' => 'password', 'is_staff' => true]);
    }

    /** Staff who have finished authenticator-app setup. */
    public function withTwoFactor(): static
    {
        return $this->state(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP']);
    }

    public function onCampus(Campus $campus, bool $verified = true): static
    {
        return $this->afterCreating(fn (User $user) => $user->campusMemberships()->create([
            'campus_id' => $campus->id,
            'is_primary' => true,
            'verified_at' => $verified ? now() : null,
        ]));
    }
}
