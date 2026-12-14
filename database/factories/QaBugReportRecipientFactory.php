<?php

namespace Database\Factories;

use App\Models\QaBugReportRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QaBugReportRecipient>
 */
class QaBugReportRecipientFactory extends Factory
{
    protected $model = QaBugReportRecipient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'active' => true,
        ];
    }
}
