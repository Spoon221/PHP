<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Запуск #{{ $history->id }}
            </h2>
            <a href="{{ route('console.history') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                ← К списку истории
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Metadata -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 text-sm">
                    <div>
                        <div class="text-xs text-gray-500 uppercase">Статус</div>
                        <div class="mt-1">
                            @if ($history->timed_out)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Таймаут</span>
                            @elseif ($history->exit_code === 0)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Успешно</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">Ошибка</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 uppercase">Exit code</div>
                        <div class="mt-1 font-mono font-semibold text-gray-800">{{ $history->exit_code }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 uppercase">Время выполнения</div>
                        <div class="mt-1 font-mono font-semibold text-gray-800">{{ $history->duration_ms }} мс</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 uppercase">Среда</div>
                        <div class="mt-1 font-mono text-gray-800">{{ $history->php_version }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 uppercase">Дата</div>
                        <div class="mt-1 text-gray-800">{{ $history->created_at->format('d.m.Y H:i:s') }}</div>
                    </div>
                </div>
            </div>

            <!-- Source Code -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Исходный код</h3>
                <pre class="bg-slate-900 text-slate-100 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words">{{ $history->code }}</pre>
            </div>

            <!-- Output -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-2">stdout</h3>
                    <pre class="bg-slate-900 text-emerald-300 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words">{{ $history->stdout ?? '(пустой вывод)' }}</pre>
                </div>

                @if ($history->stderr)
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-red-600 mb-2">stderr</h3>
                        <pre class="bg-red-950 text-red-200 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words">{{ $history->stderr }}</pre>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
