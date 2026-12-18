<?php

namespace Database\Factories;

use App\Models\Resource;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resource>
 */
class ResourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'title' => fake()->sentence(3),
            'type' => fake()->randomElement(['link', 'video', 'buku', 'kursus', 'artikel']),
            'url' => fake()->url(),
            'is_done' => false,
        ];
    }
}
