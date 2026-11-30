<?php

namespace Database\Factories;

use App\Models\ExecutionHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExecutionHistory>
 */
class ExecutionHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code' => "<?php\necho 'Hello, World!';",
            'stdout' => 'Hello, World!',
            'stderr' => null,
            'exit_code' => 0,
            'duration_ms' => fake()->numberBetween(10, 250),
            'timed_out' => false,
            'php_version' => 'php:'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-cli',
        ];
    }

    public function timedOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'stdout' => null,
            'stderr' => 'Execution timed out.',
            'exit_code' => 124,
            'duration_ms' => 5000,
            'timed_out' => true,
        ]);
    }
}
