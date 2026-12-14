<?php

namespace Database\Factories;

use App\Models\QaBugReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QaBugReport>
 */
class QaBugReportFactory extends Factory
{
    protected $model = QaBugReport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'test_case_id' => 'TC-'.strtoupper(fake()->bothify('???-###')),
            'module_feature' => fake()->randomElement([
                'Authentication / Session Management',
                'Checkout / Payment',
                'Header / Logo Navigation',
                'Product Category Pages',
                'My Account > Shopping Lists',
            ]),
            'description' => fake()->paragraph(),
            'status' => 'Failed',
            'page_link' => 'https://www.plumbersstock.com/'.fake()->slug(),
            'test_procedure' => "1. Open the page.\n2. Perform the action.\n3. Observe the result.",
            'expected_result' => fake()->sentence(),
            'actual_result' => fake()->sentence(),
            'conclusion' => 'Defect confirmed. '.fake()->sentence(),
            'environment' => fake()->randomElement(['Live', 'Dev', 'Live, Dev']),
            'tester' => 'Doer',
            'test_date' => now()->toDateString(),
            'remarks' => fake()->sentence(),
            'sent_at' => null,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (): array => [
            'sent_at' => now(),
        ]);
    }
}
