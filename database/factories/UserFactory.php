<?php

namespace Database\Factories;

use App\Models\Office;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Kolom wajib di tabel users (enum tanpa default)
            'role' => 'staff',
            'status' => 'approved',
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn(array $attributes) => ['role' => $role]);
    }

    public function kabagPincab(): static
    {
        return $this->role('kabag-pincab');
    }

    public function inOffice(Office|int $office): static
    {
        return $this->state(fn(array $attributes) => [
            'office_id' => $office instanceof Office ? $office->id : $office,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
