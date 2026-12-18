<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'body' => fake()->paragraphs(2, true),
        ];
    }
}
