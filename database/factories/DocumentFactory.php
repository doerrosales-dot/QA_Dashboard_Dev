<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'original_name' => 'qa-notes.txt',
            'stored_path' => 'documents/'.fake()->uuid().'.txt',
            'mime_type' => 'text/plain',
            'extension' => 'txt',
            'size_bytes' => 512,
            'extracted_text' => fake()->paragraphs(3, true),
        ];
    }
}
