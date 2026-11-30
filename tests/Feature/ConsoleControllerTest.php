<?php

namespace Tests\Feature;

use App\Models\ExecutionHistory;
use App\Models\User;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutionResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_console_and_history(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/history')->assertRedirect('/login');
        $this->postJson('/execute', ['code' => 'echo 1;'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_console_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('PHP-консоль')
            ->assertSee('Выполнить')
            ->assertSee('Скопировать код')
            ->assertSee('Скопировать ссылку')
            ->assertDontSee('Скопировать вывод')
            ->assertDontSee('Скопировать код и вывод');
    }

    public function test_execution_generates_unique_public_share_url_accessible_without_auth(): void
    {
        $user = User::factory()->create();

        $first = $this->actingAs($user)
            ->postJson('/execute', ['code' => '<?php echo "first run";'])
            ->assertOk();

        $second = $this->actingAs($user)
            ->postJson('/execute', ['code' => '<?php echo "second run";'])
            ->assertOk();

        $firstUrl = $first->json('share_url');
        $secondUrl = $second->json('share_url');

        $this->assertNotEmpty($firstUrl);
        $this->assertNotEmpty($secondUrl);
        $this->assertNotSame($firstUrl, $secondUrl);

        // Logout and verify public access without authentication
        auth()->logout();

        $this->get($firstUrl)
            ->assertOk()
            ->assertSee('first run')
            ->assertSee('Публичная ссылка');

        $this->get('/share/non-existent-token')
            ->assertNotFound();
    }

    public function test_login_page_has_register_button_and_register_page_shows_password_hint(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('/register')
            ->assertSee('Регистрация');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Минимальная длина пароля — 8 символов');
    }

    public function test_authenticated_user_can_execute_php_code_and_get_json_result(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/execute', [
                'code' => '<?php echo "Hello " . (2 + 2);',
            ]);

        $response->assertOk()
            ->assertJson([
                'stdout' => 'Hello 4',
                'stderr' => '',
                'exit_code' => 0,
                'timed_out' => false,
            ]);

        $this->assertDatabaseHas('execution_histories', [
            'user_id' => $user->id,
            'stdout' => 'Hello 4',
            'exit_code' => 0,
        ]);
    }

    public function test_validation_rejects_empty_and_too_long_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/execute', ['code' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->actingAs($user)
            ->postJson('/execute', ['code' => str_repeat('a', 10001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_local_executor_enforces_security_limits(): void
    {
        $user = User::factory()->create();

        // Reading /etc/passwd must be blocked by open_basedir
        $readAttempt = $this->actingAs($user)
            ->postJson('/execute', [
                'code' => '<?php echo file_get_contents("/etc/passwd");',
            ]);

        $readAttempt->assertOk();
        $this->assertStringNotContainsString('root:', (string) $readAttempt->json('stdout'));
        $this->assertStringContainsString('open_basedir', (string) $readAttempt->json('stderr'));

        // Executing shell commands must be blocked by disable_functions
        $execAttempt = $this->actingAs($user)
            ->postJson('/execute', [
                'code' => '<?php echo shell_exec("whoami");',
            ]);

        $execAttempt->assertOk();
        $this->assertNotSame(0, $execAttempt->json('exit_code'));
    }

    public function test_local_executor_enforces_timeout(): void
    {
        config(['executor.timeout' => 1]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/execute', [
                'code' => '<?php while (true) {}',
            ]);

        $response->assertOk()
            ->assertJson([
                'exit_code' => 124,
                'timed_out' => true,
            ]);
    }

    public function test_user_can_view_own_history_and_details_but_not_others(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownerHistory = ExecutionHistory::factory()->for($owner)->create([
            'code' => '<?php echo "mine";',
            'stdout' => 'mine',
        ]);
        $otherHistory = ExecutionHistory::factory()->for($other)->create([
            'code' => '<?php echo "secret";',
            'stdout' => 'secret',
        ]);

        $this->actingAs($owner)
            ->get('/history')
            ->assertOk()
            ->assertSee('mine')
            ->assertDontSee('secret');

        $this->actingAs($owner)
            ->get("/history/{$ownerHistory->id}")
            ->assertOk()
            ->assertSee('mine');

        $this->actingAs($owner)
            ->get("/history/{$otherHistory->id}")
            ->assertForbidden();
    }

    public function test_executor_can_be_swapped_via_container_binding(): void
    {
        $this->app->bind(CodeExecutor::class, fn () => new class implements CodeExecutor
        {
            public function execute(string $code): ExecutionResult
            {
                return new ExecutionResult(
                    stdout: 'mocked-output',
                    stderr: '',
                    exitCode: 0,
                    durationMs: 5,
                    timedOut: false,
                );
            }
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/execute', ['code' => '<?php echo "anything";'])
            ->assertOk()
            ->assertJson([
                'stdout' => 'mocked-output',
                'duration_ms' => 5,
            ]);
    }
}
