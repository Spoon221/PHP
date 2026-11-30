<?php

namespace App\Services\Executor;

use Throwable;

class LocalPhpExecutor implements CodeExecutor
{
    private const DISABLED_FUNCTIONS = [
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'popen',
        'proc_open',
        'pcntl_exec',
        'pcntl_fork',
        'curl_exec',
        'curl_multi_exec',
        'fsockopen',
        'pfsockopen',
        'stream_socket_client',
        'stream_socket_server',
        'mail',
        'putenv',
        'dl',
        'ini_set',
        'ini_alter',
        'ini_restore',
    ];

    public function __construct(
        private readonly string $phpBinary,
        private readonly int $timeoutSeconds,
        private readonly string $memoryLimit,
        private readonly int $maxOutputBytes,
    ) {}

    public function execute(string $code): ExecutionResult
    {
        $sandboxDir = $this->createSandboxDirectory();
        $scriptPath = $sandboxDir.DIRECTORY_SEPARATOR.'script.php';

        $pipes = [];
        $process = null;

        try {
            $normalizedCode = $this->normalizeCode($code);

            if (file_put_contents($scriptPath, $normalizedCode) === false) {
                throw new ExecutorException('Failed to write temporary PHP script.');
            }

            $command = [
                $this->phpBinary,
                '-n',
                '-d', 'memory_limit='.$this->memoryLimit,
                '-d', 'max_execution_time='.$this->timeoutSeconds,
                '-d', 'display_errors=0',
                '-d', 'log_errors=1',
                '-d', 'error_log=php://stderr',
                '-d', 'allow_url_fopen=0',
                '-d', 'allow_url_include=0',
                '-d', 'open_basedir='.$sandboxDir,
                '-d', 'disable_functions='.implode(',', self::DISABLED_FUNCTIONS),
                $scriptPath,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $startNs = hrtime(true);
            $process = @proc_open($command, $descriptors, $pipes, $sandboxDir, ['PATH' => '']);

            if (! is_resource($process)) {
                throw new ExecutorException('Failed to start PHP CLI process.');
            }

            fclose($pipes[0]);
            unset($pipes[0]);

            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $stdout = '';
            $stderr = '';
            $stdoutTruncated = false;
            $stderrTruncated = false;
            $timedOut = false;
            $deadlineNs = $startNs + ($this->timeoutSeconds * 1_000_000_000);

            while (isset($pipes[1]) || isset($pipes[2])) {
                $nowNs = hrtime(true);

                if ($nowNs >= $deadlineNs) {
                    $timedOut = true;
                    @proc_terminate($process, 9);
                    break;
                }

                $read = [];
                if (isset($pipes[1])) {
                    $read[] = $pipes[1];
                }
                if (isset($pipes[2])) {
                    $read[] = $pipes[2];
                }

                $remainingUs = (int) max(1, min(50_000, ($deadlineNs - $nowNs) / 1000));
                $write = null;
                $except = null;

                $ready = @stream_select($read, $write, $except, 0, $remainingUs);

                if ($ready === false) {
                    break;
                }

                foreach ($read as $stream) {
                    $chunk = fread($stream, 8192);

                    if ($chunk === '' || $chunk === false) {
                        if (feof($stream)) {
                            $index = ($stream === ($pipes[1] ?? null)) ? 1 : 2;
                            fclose($pipes[$index]);
                            unset($pipes[$index]);
                        }

                        continue;
                    }

                    if ($stream === ($pipes[1] ?? null)) {
                        $this->appendWithLimit($stdout, $chunk, $stdoutTruncated);
                    } else {
                        $this->appendWithLimit($stderr, $chunk, $stderrTruncated);
                    }
                }
            }

            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }
            $pipes = [];

            $exitCode = proc_close($process);
            $process = null;

            $durationMs = (int) round((hrtime(true) - $startNs) / 1_000_000);

            if ($timedOut) {
                $exitCode = 124;
                if ($stderr === '') {
                    $stderr = "Execution timed out after {$this->timeoutSeconds}s.";
                }
            }

            return new ExecutionResult(
                stdout: $stdout,
                stderr: $stderr,
                exitCode: $exitCode,
                durationMs: $durationMs,
                timedOut: $timedOut,
            );
        } catch (ExecutorException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ExecutorException('Unexpected error while executing PHP code: '.$e->getMessage(), 0, $e);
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

            $this->cleanupSandboxDirectory($sandboxDir);
        }
    }

    private function normalizeCode(string $code): string
    {
        $trimmed = ltrim($code);

        if (str_starts_with($trimmed, '<?php') || str_starts_with($trimmed, '<?=')) {
            return $code;
        }

        return "<?php\n".$code;
    }

    private function appendWithLimit(string &$buffer, string $chunk, bool &$truncated): void
    {
        if ($truncated) {
            return;
        }

        $remaining = $this->maxOutputBytes - strlen($buffer);

        if ($remaining <= 0) {
            $truncated = true;
            $buffer .= "\n...[output truncated]";

            return;
        }

        if (strlen($chunk) <= $remaining) {
            $buffer .= $chunk;
        } else {
            $buffer .= substr($chunk, 0, $remaining)."\n...[output truncated]";
            $truncated = true;
        }
    }

    private function createSandboxDirectory(): string
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'php_console_'.bin2hex(random_bytes(8));

        if (! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new ExecutorException('Failed to create temporary sandbox directory.');
        }

        return realpath($dir) ?: $dir;
    }

    private function cleanupSandboxDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = @scandir($dir);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }

                $path = $dir.DIRECTORY_SEPARATOR.$item;
                if (is_dir($path)) {
                    $this->cleanupSandboxDirectory($path);
                } else {
                    @unlink($path);
                }
            }
        }

        @rmdir($dir);
    }
}
