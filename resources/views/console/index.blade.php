<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                PHP-консоль
            </h2>
            <a href="{{ route('console.history') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                История запусков →
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Code Editor Card -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form id="console-form" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="code" class="block text-sm font-medium text-gray-700">
                            PHP-код
                        </label>
                        <div class="flex items-center gap-3">
                            <span id="char-counter" class="text-xs text-gray-500">
                                0 / {{ config('executor.max_code_length', 10000) }} символов
                            </span>
                            <button
                                id="copy-code-btn"
                                type="button"
                                class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 transition"
                            >
                                Скопировать код
                            </button>
                        </div>
                    </div>

                    <textarea
                        id="code"
                        name="code"
                        rows="12"
                        maxlength="{{ config('executor.max_code_length', 10000) }}"
                        spellcheck="false"
                        class="w-full font-mono text-sm bg-slate-900 text-slate-100 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-4"
                        placeholder="&lt;?php&#10;&#10;echo 'Hello, World!';"
                    >&lt;?php

echo "Hello, World!\n";
echo "PHP version: " . PHP_VERSION . "\n";</textarea>

                    <div id="error-box" class="hidden rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-700"></div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-500">
                            Лимит времени: {{ config('executor.timeout', 5) }} с · Память: {{ config('executor.memory', '128M') }} · Ctrl+Enter для запуска
                        </span>

                        <button
                            id="run-btn"
                            type="submit"
                            class="inline-flex items-center px-5 py-2.5 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50"
                        >
                            Выполнить
                        </button>
                    </div>
                </form>
            </div>

            <!-- Output Card -->
            <div id="result-card" class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                    <h3 class="text-base font-semibold text-gray-800">Результат выполнения</h3>
                    <div id="result-meta" class="hidden flex flex-wrap items-center gap-3 text-xs">
                        <span id="meta-status" class="px-2.5 py-1 rounded-full font-medium"></span>
                        <span class="text-gray-600">Exit code: <strong id="meta-exit-code" class="font-mono"></strong></span>
                        <span class="text-gray-600">Время: <strong id="meta-duration" class="font-mono"></strong> мс</span>
                        <span class="text-gray-600">Среда: <strong id="meta-version" class="font-mono"></strong></span>
                        <a id="meta-history-link" href="#" class="text-indigo-600 hover:text-indigo-800 font-medium">Детали →</a>
                    </div>
                </div>

                <div id="result-placeholder" class="text-sm text-gray-500 italic">
                    Нажмите «Выполнить», чтобы запустить PHP-скрипт и увидеть вывод.
                </div>

                <div id="result-output" class="hidden space-y-4">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <button
                            id="copy-output-btn"
                            type="button"
                            class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 transition"
                        >
                            Скопировать вывод
                        </button>
                        <button
                            id="copy-all-btn"
                            type="button"
                            class="inline-flex items-center px-3 py-1.5 bg-indigo-50 border border-indigo-200 rounded-md text-xs font-medium text-indigo-700 hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 transition"
                        >
                            Скопировать код и вывод
                        </button>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1">stdout</div>
                        <pre id="stdout-pre" class="bg-slate-900 text-emerald-300 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words min-h-[3rem]"></pre>
                    </div>

                    <div id="stderr-wrapper" class="hidden">
                        <div class="text-xs font-semibold uppercase tracking-wider text-red-600 mb-1">stderr</div>
                        <pre id="stderr-pre" class="bg-red-950 text-red-200 font-mono text-sm p-4 rounded-md overflow-x-auto whitespace-pre-wrap break-words"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('console-form');
            const codeInput = document.getElementById('code');
            const runBtn = document.getElementById('run-btn');
            const charCounter = document.getElementById('char-counter');
            const errorBox = document.getElementById('error-box');
            const resultMeta = document.getElementById('result-meta');
            const resultPlaceholder = document.getElementById('result-placeholder');
            const resultOutput = document.getElementById('result-output');
            const metaStatus = document.getElementById('meta-status');
            const metaExitCode = document.getElementById('meta-exit-code');
            const metaDuration = document.getElementById('meta-duration');
            const metaVersion = document.getElementById('meta-version');
            const metaHistoryLink = document.getElementById('meta-history-link');
            const stdoutPre = document.getElementById('stdout-pre');
            const stderrWrapper = document.getElementById('stderr-wrapper');
            const stderrPre = document.getElementById('stderr-pre');
            const copyCodeBtn = document.getElementById('copy-code-btn');
            const copyOutputBtn = document.getElementById('copy-output-btn');
            const copyAllBtn = document.getElementById('copy-all-btn');
            const maxLen = {{ (int) config('executor.max_code_length', 10000) }};
            const executeUrl = @json(route('console.execute'));
            const historyBaseUrl = @json(url('/history'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            let lastRun = null;

            async function copyText(text, btn) {
                const originalLabel = btn.dataset.originalLabel || btn.textContent.trim();
                btn.dataset.originalLabel = originalLabel;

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
                    setTimeout(() => {
                        btn.textContent = originalLabel;
                    }, 1500);
                } catch (err) {
                    btn.textContent = 'Ошибка копирования';
                    setTimeout(() => {
                        btn.textContent = originalLabel;
                    }, 1500);
                }
            }

            copyCodeBtn.addEventListener('click', () => {
                copyText(codeInput.value, copyCodeBtn);
            });

            copyOutputBtn.addEventListener('click', () => {
                if (!lastRun) return;
                const parts = [];
                if (lastRun.stdout !== '') {
                    parts.push(lastRun.stdout);
                }
                if (lastRun.stderr !== '') {
                    parts.push('--- stderr ---\n' + lastRun.stderr);
                }
                copyText(parts.join('\n') || '(пустой вывод)', copyOutputBtn);
            });

            copyAllBtn.addEventListener('click', () => {
                if (!lastRun) return;
                const lines = [
                    '=== PHP-код ===',
                    lastRun.code,
                    '',
                    '=== Результат терминала ===',
                    `Exit code: ${lastRun.exit_code} | Время: ${lastRun.duration_ms} мс | Среда: ${lastRun.php_version}`,
                    '',
                    '--- stdout ---',
                    lastRun.stdout !== '' ? lastRun.stdout : '(пустой вывод)',
                ];
                if (lastRun.stderr !== '') {
                    lines.push('', '--- stderr ---', lastRun.stderr);
                }
                copyText(lines.join('\n'), copyAllBtn);
            });

            function updateCounter() {
                charCounter.textContent = `${codeInput.value.length} / ${maxLen} символов`;
            }

            updateCounter();
            codeInput.addEventListener('input', updateCounter);

            codeInput.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    form.requestSubmit();
                } else if (e.key === 'Tab') {
                    e.preventDefault();
                    const start = this.selectionStart;
                    const end = this.selectionEnd;
                    this.value = this.value.substring(0, start) + '    ' + this.value.substring(end);
                    this.selectionStart = this.selectionEnd = start + 4;
                    updateCounter();
                }
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                errorBox.classList.add('hidden');
                errorBox.textContent = '';

                runBtn.disabled = true;
                runBtn.textContent = 'Выполняется...';

                try {
                    const response = await fetch(executeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ code: codeInput.value }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const message = data.errors?.code?.[0] || data.message || 'Произошла ошибка при выполнении запроса.';
                        errorBox.textContent = message;
                        errorBox.classList.remove('hidden');
                        return;
                    }

                    lastRun = {
                        code: codeInput.value,
                        stdout: data.stdout ?? '',
                        stderr: data.stderr ?? '',
                        exit_code: data.exit_code,
                        duration_ms: data.duration_ms,
                        php_version: data.php_version,
                    };

                    resultPlaceholder.classList.add('hidden');
                    resultOutput.classList.remove('hidden');
                    resultMeta.classList.remove('hidden');

                    metaExitCode.textContent = data.exit_code;
                    metaDuration.textContent = data.duration_ms;
                    metaVersion.textContent = data.php_version;
                    metaHistoryLink.href = `${historyBaseUrl}/${data.id}`;

                    if (data.timed_out) {
                        metaStatus.textContent = 'Таймаут';
                        metaStatus.className = 'px-2.5 py-1 rounded-full font-medium bg-amber-100 text-amber-800';
                    } else if (data.exit_code === 0) {
                        metaStatus.textContent = 'Успешно';
                        metaStatus.className = 'px-2.5 py-1 rounded-full font-medium bg-emerald-100 text-emerald-800';
                    } else {
                        metaStatus.textContent = 'Ошибка';
                        metaStatus.className = 'px-2.5 py-1 rounded-full font-medium bg-red-100 text-red-800';
                    }

                    stdoutPre.textContent = data.stdout !== '' ? data.stdout : '(пустой вывод)';

                    if (data.stderr && data.stderr !== '') {
                        stderrPre.textContent = data.stderr;
                        stderrWrapper.classList.remove('hidden');
                    } else {
                        stderrPre.textContent = '';
                        stderrWrapper.classList.add('hidden');
                    }
                } catch (err) {
                    errorBox.textContent = 'Не удалось связаться с сервером. Проверьте соединение.';
                    errorBox.classList.remove('hidden');
                } finally {
                    runBtn.disabled = false;
                    runBtn.textContent = 'Выполнить';
                }
            });
        })();
    </script>
</x-app-layout>
