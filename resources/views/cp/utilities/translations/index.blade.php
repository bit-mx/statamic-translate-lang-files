<div class="max-w-page mx-auto">
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-300 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-300 dark:border-gray-700">
            <h2 class="text-[25px] font-medium antialiased">Translation Manager</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Edita <code>lang/{locale}/*.php</code> para el sitio activo del admin.
            </p>
            <p class="text-sm text-gray-700 dark:text-gray-300 mt-2">
                Sitio activo: <strong>{{ $selectedSite }}</strong> · Locale objetivo: <strong>{{ $activeLocale }}</strong>
            </p>

            <div class="flex flex-wrap gap-2 mt-4">
                @foreach($groups as $group)
                    <a
                        href="{{ $indexUrl }}?group={{ urlencode($group) }}"
                        class="cursor-pointer rounded-md px-2 py-1 text-sm border border-gray-300 dark:border-gray-700 {{ $group === $activeGroup ? 'bg-gray-100 dark:bg-gray-800 font-medium text-gray-900 dark:text-gray-200' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-700 dark:text-gray-300' }}"
                    >
                        {{ $group }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="p-4 border-b border-gray-300 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-gray-700 dark:text-gray-300">
                Grupo activo: <strong>{{ $activeGroup }}</strong> · {{ count($translations) }} llaves cargadas
            </p>

            <form method="POST" action="{{ $syncUrl }}">
                @csrf
                <input type="hidden" name="group" value="{{ $activeGroup }}">
                <ui-button type="submit" size="sm" text="Completar llaves faltantes"></ui-button>
            </form>
        </div>

        <form method="POST" action="{{ $saveUrl }}" class="p-4">
            @csrf
            <input type="hidden" name="group" value="{{ $activeGroup }}">

            <div class="overflow-x-auto">
                <table class="w-full [&_th]:text-left [&_th]:text-sm [&_th]:font-medium [&_th]:pb-2 [&_td]:align-top [&_td]:py-2 [&_td]:pe-3">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Referencia ({{ $referenceLocale }})</th>
                            <th>Traducción ({{ $activeLocale }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($referenceTranslations as $key => $referenceValue)
                            <tr class="border-t border-gray-300 dark:border-gray-700">
                                <td class="w-[28%]"><code>{{ $key }}</code></td>
                                <td class="w-[34%] text-gray-600 dark:text-gray-400">{{ $referenceValue }}</td>
                                <td class="w-[38%]">
                                    <ui-textarea
                                        name="translations[{{ $key }}]"
                                        model-value="{{ $translations[$key] ?? '' }}"
                                        rows="2"
                                    ></ui-textarea>
                                </td>
                            </tr>
                        @empty
                            @foreach($translations as $key => $targetValue)
                                <tr class="border-t border-gray-300 dark:border-gray-700">
                                    <td class="w-[28%]"><code>{{ $key }}</code></td>
                                    <td class="w-[34%] text-gray-600 dark:text-gray-400">—</td>
                                    <td class="w-[38%]">
                                        <ui-textarea
                                            name="translations[{{ $key }}]"
                                            model-value="{{ $targetValue }}"
                                            rows="2"
                                        ></ui-textarea>
                                    </td>
                                </tr>
                            @endforeach
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <ui-button type="submit" variant="primary" text="Guardar traducciones"></ui-button>
            </div>
        </form>
    </div>
</div>
