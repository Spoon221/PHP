<?php

namespace App\Providers;

use App\Services\Executor\CodeExecutor;
use App\Services\Executor\DockerExecutor;
use App\Services\Executor\LocalPhpExecutor;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CodeExecutor::class, function (): CodeExecutor {
            if (config('executor.driver') === 'docker') {
                return new DockerExecutor(
                    image: (string) config('executor.image'),
                    timeoutSeconds: (int) config('executor.timeout', 5),
                    memoryLimit: (string) config('executor.memory', '128m'),
                    cpuLimit: (string) config('executor.cpu', '0.5'),
                    maxOutputBytes: (int) config('executor.max_output', 65536),
                );
            }

            return new LocalPhpExecutor(
                phpBinary: (string) config('executor.php_binary', PHP_BINARY),
                timeoutSeconds: (int) config('executor.timeout', 5),
                memoryLimit: (string) config('executor.memory', '128M'),
                maxOutputBytes: (int) config('executor.max_output', 65536),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
