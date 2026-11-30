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
            <!-- Public Share Link -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-indigo-700 shrink-0">Публичная ссылка:</span>
                    <a
                        href="{{ route('console.share', $history->share_token) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-mono text-xs text-indigo-700 hover:text-indigo-900 underline truncate"
                    >{{ route('console.share', $history->share_token) }}</a>
                </div>
                <button
                    id="show-copy-url-btn"
                    type="button"
                    class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white rounded-md text-xs font-medium hover:bg-indigo-700 transition shrink-0"
                >
                    Скопировать ссылку
                </button>
            </div>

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
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Исходный код</h3>
                    <div class="flex items-center gap-2">
                        <button
                            id="show-copy-code-btn"
                            type="button"
                            class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-50 transition"
                        >
                            Скопировать код
                        </button>
                        <button
                            id="show-copy-all-btn"
                            type="button"
                            class="inline-flex items-center px-3 py-1.5 bg-indigo-50 border border-indigo-200 rounded-md text-xs font-medium text-indigo-700 hover:bg-indigo-100 transition"
                        >
                            Скопировать код и вывод
                        </button>
                    </div>
                </div>
                <pre id="show-code-pre" class="bg-slate-900 text-slate-100 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words">{{ $history->code }}</pre>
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

    <script>
        (function () {
            const shareUrl = @json(route('console.share', $history->share_token));
            const codeText = @json($history->code);
            const stdoutText = @json($history->stdout ?? '');
            const stderrText = @json($history->stderr ?? '');
            const exitCode = @json($history->exit_code);
            const durationMs = @json($history->duration_ms);
            const phpVersion = @json($history->php_version);

            async function copyText(text, btn) {
                const original = btn.dataset.originalLabel || btn.textContent.trim();
                btn.dataset.originalLabel = original;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const tmp = document.createElement('textarea');
                        tmp.value = text;
                        tmp.style.position = 'fixed';
                        tmp.style.opacity = '0';
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        document.body.removeChild(tmp);
                    }
                    btn.textContent = 'Скопировано!';
                    setTimeout(() => btn.textContent = original, 1500);
                } catch (e) {
                    btn.textContent = 'Ошибка копирования';
                    setTimeout(() => btn.textContent = original, 1500);
                }
            }

            document.getElementById('show-copy-url-btn').addEventListener('click', function () {
                copyText(shareUrl, this);
            });

            document.getElementById('show-copy-code-btn').addEventListener('click', function () {
                copyText(codeText, this);
            });

            document.getElementById('show-copy-all-btn').addEventListener('click', function () {
                const lines = [
                    '=== PHP-код ===',
                    codeText,
                    '',
                    '=== Результат терминала ===',
                    `Exit code: ${exitCode} | Время: ${durationMs} мс | Среда: ${phpVersion}`,
                    '',
                    '--- stdout ---',
                    stdoutText !== '' ? stdoutText : '(пустой вывод)',
                ];
                if (stderrText !== '') {
                    lines.push('', '--- stderr ---', stderrText);
                }
                copyText(lines.join('\n'), this);
            });
        })();
    </script>
</x-app-layout>
