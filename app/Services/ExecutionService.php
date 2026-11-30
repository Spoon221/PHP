<?php

namespace App\Services;

use App\Models\ExecutionHistory;
use App\Models\User;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutorException;
use Illuminate\Support\Facades\Log;

class ExecutionService
{
    public function __construct(
        private readonly CodeExecutor $executor,
    ) {}

    /**
     * Execute PHP code for the given user and persist the result in history.
     *
     * @throws ExecutionFailedException
     */
    public function executeForUser(User $user, string $code): ExecutionHistory
    {
        Log::info('Starting PHP code execution', [
            'user_id' => $user->id,
            'code_length' => strlen($code),
        ]);

        try {
            $result = $this->executor->execute($code);
        } catch (ExecutorException $e) {
            Log::error('PHP code execution failed at executor level', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            throw new ExecutionFailedException(
                'Не удалось выполнить код в изолированной среде. Попробуйте позже.',
                0,
                $e
            );
        }

        $history = $user->executionHistories()->create([
            'code' => $code,
            'stdout' => $result->stdout !== '' ? $result->stdout : null,
            'stderr' => $result->stderr !== '' ? $result->stderr : null,
            'exit_code' => $result->exitCode,
            'duration_ms' => $result->durationMs,
            'timed_out' => $result->timedOut,
            'php_version' => (string) config('executor.image', 'php:'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-cli'),
        ]);

        Log::info('Finished PHP code execution', [
            'user_id' => $user->id,
            'history_id' => $history->id,
            'exit_code' => $result->exitCode,
            'duration_ms' => $result->durationMs,
            'timed_out' => $result->timedOut,
        ]);

        return $history;
    }
}
