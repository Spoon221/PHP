<?php

namespace App\Services\Executor;

use Throwable;

class DockerExecutor implements CodeExecutor
{
    public function __construct(
        private readonly string $image,
        private readonly int $timeoutSeconds,
        private readonly string $memoryLimit,
        private readonly string $cpuLimit,
        private readonly int $maxOutputBytes,
    ) {}

    public function execute(string $code): ExecutionResult
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'php_exec_');

        if ($tempFile === false) {
            throw new ExecutorException('Failed to create temporary file.');
        }

        $pipes = [];
        $process = null;

        try {
            $trimmed = ltrim($code);
            $normalizedCode = (str_starts_with($trimmed, '<?php') || str_starts_with($trimmed, '<?='))
                ? $code
                : "<?php\n".$code;

            if (file_put_contents($tempFile, $normalizedCode) === false) {
                throw new ExecutorException('Failed to write code to temporary file.');
            }

            $command = [
                'docker',
                'run',
                '--rm',
                '--network=none',
                '--memory='.$this->memoryLimit,
                '--cpus='.$this->cpuLimit,
                '--pids-limit=64',
                '--read-only',
                '-v', $tempFile.':/code/script.php:ro',
                $this->image,
                'timeout', (string) $this->timeoutSeconds,
                'php', '/code/script.php',
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $startNs = hrtime(true);
            $process = @proc_open($command, $descriptors, $pipes);

            if (! is_resource($process)) {
                throw new ExecutorException('Failed to start Docker container process.');
            }

            fclose($pipes[0]);
            unset($pipes[0]);

            $stdout = (string) stream_get_contents($pipes[1], $this->maxOutputBytes + 1);
            $stderr = (string) stream_get_contents($pipes[2], $this->maxOutputBytes + 1);

            fclose($pipes[1]);
            fclose($pipes[2]);
            $pipes = [];

            $exitCode = proc_close($process);
            $process = null;

            $durationMs = (int) round((hrtime(true) - $startNs) / 1_000_000);

            if (strlen($stdout) > $this->maxOutputBytes) {
                $stdout = substr($stdout, 0, $this->maxOutputBytes)."\n...[output truncated]";
            }

            if (strlen($stderr) > $this->maxOutputBytes) {
                $stderr = substr($stderr, 0, $this->maxOutputBytes)."\n...[output truncated]";
            }

            return new ExecutionResult(
                stdout: $stdout,
                stderr: $stderr,
                exitCode: $exitCode,
                durationMs: $durationMs,
                timedOut: $exitCode === 124,
            );
        } catch (ExecutorException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ExecutorException('Docker execution failed: '.$e->getMessage(), 0, $e);
        } finally {
            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    @fclose($pipe);
                }
            }

            if (is_resource($process)) {
                @proc_terminate($process, 9);
                @proc_close($process);
            }

            @unlink($tempFile);
        }
    }
}
