<?php

namespace App\Services\Executor;

interface CodeExecutor
{
    /**
     * Execute arbitrary PHP code in an isolated environment.
     *
     * @throws ExecutorException
     */
    public function execute(string $code): ExecutionResult;
}
