<?php

namespace App\Services\Executor;

use JsonSerializable;

final readonly class ExecutionResult implements JsonSerializable
{
    public function __construct(
        public string $stdout,
        public string $stderr,
        public int $exitCode,
        public int $durationMs,
        public bool $timedOut,
    ) {}

    /**
     * @return array{stdout: string, stderr: string, exit_code: int, duration_ms: int, timed_out: bool}
     */
    public function toArray(): array
    {
        return [
            'stdout' => $this->stdout,
            'stderr' => $this->stderr,
            'exit_code' => $this->exitCode,
            'duration_ms' => $this->durationMs,
            'timed_out' => $this->timedOut,
        ];
    }

    /**
     * @return array{stdout: string, stderr: string, exit_code: int, duration_ms: int, timed_out: bool}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
