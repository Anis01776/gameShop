<?php

namespace Database\Factories;

use App\Models\Jeu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jeu>
 */
class JeuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reduction = fake()->randomElement([0, 0, 10, 25, 50, 75]);

        return [
            'nomJeu' => fake()->unique()->text(30),
            'prix' => fake()->numberBetween(0, 100),
            'description' => fake()->text(200),
            'reduction' => $reduction,
            'date_limite_reduction' => $reduction > 0
                ? today()->addDays(fake()->numberBetween(1, 30))
                : null,
            'categorie' => fake()->randomElement(['Horreur', 'Action', 'Aventure', 'RPG']),
            'published_at' => now(),
        ];
    }

    public function nonPublie(): static
    {
        return $this->state(fn() => ['published_at' => null]);
    }
}
