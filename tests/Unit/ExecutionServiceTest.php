<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ExecutionFailedException;
use App\Services\ExecutionService;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutionResult;
use App\Services\Executor\ExecutorException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_executes_code_via_fake_executor_and_saves_history(): void
    {
        $fakeExecutor = new class implements CodeExecutor
        {
            public string $receivedCode = '';

            public function execute(string $code): ExecutionResult
            {
                $this->receivedCode = $code;

                return new ExecutionResult(
                    stdout: "42\n",
                    stderr: '',
                    exitCode: 0,
                    durationMs: 18,
                    timedOut: false,
                );
            }
        };

        $user = User::factory()->create();
        $service = new ExecutionService($fakeExecutor);

        $history = $service->executeForUser($user, '<?php echo 6 * 7;');

        $this->assertSame('<?php echo 6 * 7;', $fakeExecutor->receivedCode);
        $this->assertSame($user->id, $history->user_id);
        $this->assertSame("42\n", $history->stdout);
        $this->assertNull($history->stderr);
        $this->assertSame(0, $history->exit_code);
        $this->assertSame(18, $history->duration_ms);
        $this->assertFalse($history->timed_out);
        $this->assertDatabaseHas('execution_histories', [
            'id' => $history->id,
            'user_id' => $user->id,
            'exit_code' => 0,
        ]);
    }

    public function test_translates_executor_exception_into_execution_failed_exception(): void
    {
        $failingExecutor = new class implements CodeExecutor
        {
            public function execute(string $code): ExecutionResult
            {
                throw new ExecutorException('Sandbox process failed to start');
            }
        };

        $user = User::factory()->create();
        $service = new ExecutionService($failingExecutor);

        $this->expectException(ExecutionFailedException::class);

        try {
            $service->executeForUser($user, '<?php echo 1;');
        } finally {
            $this->assertDatabaseCount('execution_histories', 0);
        }
    }
}
