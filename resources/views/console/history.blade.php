<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                История запусков
            </h2>
            <a href="{{ route('console.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                ← Вернуться в консоль
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                @if ($histories->isEmpty())
                    <div class="p-8 text-center text-gray-500">
                        <p class="mb-4">У вас пока нет выполненных запусков.</p>
                        <a href="{{ route('console.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                            Перейти в консоль
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Код</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Статус</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exit code</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Время</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Дата</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Действие</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200 text-sm">
                                @foreach ($histories as $history)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-500 font-mono">
                                            {{ $history->id }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-xs text-gray-800 max-w-md truncate">
                                            {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $history->code), 70) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if ($history->timed_out)
                                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Таймаут</span>
                                            @elseif ($history->exit_code === 0)
                                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Успешно</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">Ошибка</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap font-mono text-gray-700">
                                            {{ $history->exit_code }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap font-mono text-gray-700">
                                            {{ $history->duration_ms }} мс
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                            {{ $history->created_at->format('d.m.Y H:i:s') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            <a href="{{ route('console.show', $history) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">
                                                Открыть
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 border-t border-gray-200">
                        {{ $histories->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
