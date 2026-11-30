<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExecuteCodeRequest;
use App\Models\ExecutionHistory;
use App\Services\ExecutionFailedException;
use App\Services\ExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConsoleController extends Controller
{
    public function __construct(
        private readonly ExecutionService $executionService,
    ) {}

    public function index(): View
    {
        return view('console.index');
    }

    public function execute(ExecuteCodeRequest $request): JsonResponse
    {
        try {
            $history = $this->executionService->executeForUser(
                $request->user(),
                $request->validated('code'),
            );
        } catch (ExecutionFailedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'id' => $history->id,
            'share_url' => route('console.share', $history->share_token),
            'stdout' => $history->stdout ?? '',
            'stderr' => $history->stderr ?? '',
            'exit_code' => $history->exit_code,
            'duration_ms' => $history->duration_ms,
            'timed_out' => $history->timed_out,
            'php_version' => $history->php_version,
            'created_at' => $history->created_at?->toIso8601String(),
        ]);
    }

    public function share(string $shareToken): View
    {
        $history = ExecutionHistory::where('share_token', $shareToken)->firstOrFail();

        return view('console.share', [
            'history' => $history,
        ]);
    }

    public function history(Request $request): View
    {
        $histories = $request->user()
            ->executionHistories()
            ->latest()
            ->paginate(15);

        return view('console.history', [
            'histories' => $histories,
        ]);
    }

    public function show(ExecutionHistory $executionHistory): View
    {
        Gate::authorize('view', $executionHistory);

        return view('console.show', [
            'history' => $executionHistory,
        ]);
    }
}
