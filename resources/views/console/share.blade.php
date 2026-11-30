<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PHP-консоль — Публичный результат #{{ $history->id }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100 text-gray-900">
    <div class="min-h-screen">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="font-semibold text-lg text-gray-800">PHP-консоль</span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700 font-medium">Публичная ссылка</span>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    @auth
                        <a href="{{ route('console.index') }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Открыть консоль</a>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">Войти</a>
                        <a href="{{ route('register') }}" class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-700">Регистрация</a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Share URL Bar -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 shrink-0">Ссылка:</span>
                        <input
                            id="public-share-url"
                            type="text"
                            readonly
                            value="{{ route('console.share', $history->share_token) }}"
                            class="w-full font-mono text-xs bg-gray-50 border border-gray-200 rounded-md px-3 py-1.5 text-gray-700"
                        >
                    </div>
                    <button
                        id="public-copy-url-btn"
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
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Исходный PHP-код</h3>
                        <button
                            id="public-copy-code-btn"
                            type="button"
                            class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-50 transition"
                        >
                            Скопировать код
                        </button>
                    </div>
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
        </main>
    </div>

    <script>
        (function () {
            const shareUrl = @json(route('console.share', $history->share_token));
            const codeText = @json($history->code);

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

            document.getElementById('public-copy-url-btn').addEventListener('click', function () {
                copyText(shareUrl, this);
            });

            document.getElementById('public-copy-code-btn').addEventListener('click', function () {
                copyText(codeText, this);
            });
        })();
    </script>
</body>
</html>
