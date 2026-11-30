@php
    $silhouette = 'M92 46L92 58L70 62Q50 66 46 98L40 140L38 190L46 196L56 190L66 140L72 120L74 180Q68 200 68 214L70 300L72 330L72 396L86 398L90 340L98 300L99 190Z';
    $arms = [
        'hombro' => 'M72 64Q58 62 52 78Q50 92 56 98L68 96Q72 80 72 64Z',
        'antebrazo' => 'M49 138L63 138Q62 165 58 188L44 186Q45 160 49 138Z',
    ];
    $views = [
        'frente' => $arms + [
            'pecho' => 'M74 68L99 70L99 100Q84 106 72 98Q70 82 74 68Z',
            'biceps' => 'M54 100L67 98Q68 118 64 134L50 134Q50 116 54 100Z',
            'abdomen' => 'M84 104L99 104L99 162Q88 160 84 154Z',
            'oblicuos' => 'M72 102L83 104L83 156Q76 152 73 146Z',
            'cuadriceps' => 'M70 214L98 214L96 300Q88 312 76 304Q68 260 70 214Z',
            'pantorrilla' => 'M74 330L92 330Q90 365 86 392L78 392Q73 360 74 330Z',
        ],
        'espalda' => $arms + [
            'trapecio' => 'M99 54L99 100L80 78L86 58Z',
            'dorsal' => 'M72 98L98 102L98 150Q84 150 74 126Z',
            'triceps' => 'M54 100L67 98Q68 118 64 134L50 134Q50 116 54 100Z',
            'lumbar' => 'M86 152L99 152L99 178L86 176Z',
            'gluteo' => 'M70 182L99 180L99 214Q80 220 70 204Z',
            'isquios' => 'M70 218L98 218L96 304Q86 310 74 302Z',
            'pantorrilla' => 'M72 322L92 322Q92 360 86 386L78 386Q70 360 72 322Z',
        ],
    ];
    $available = fn (string $key) => (bool) array_intersect($muscleGroups[$key][1], $primaryCodes);
@endphp

<dialog x-ref="muscleDialog" aria-labelledby="muscle-dialog-title"
        class="w-full max-w-2xl rounded-xl p-0 shadow-xl backdrop:bg-gray-900/60">
    <div class="space-y-4 p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="muscle-dialog-title" class="text-lg font-semibold">Filtrar por músculo</h2>
                <p class="text-sm text-gray-600">Selecciona un grupo para ver los ejercicios que lo trabajan como músculo principal.</p>
            </div>
            <form method="dialog">
                <button autofocus class="rounded-md px-2 text-xl text-gray-600 hover:bg-gray-100" aria-label="Cerrar">×</button>
            </form>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <div class="flex justify-center gap-2">
                    @foreach(['frente' => 'Frente', 'espalda' => 'Espalda'] as $key => $label)
                        <button type="button" @click="bodyView = @js($key)" :aria-pressed="bodyView === @js($key)"
                                :class="bodyView === @js($key) ? 'bg-indigo-100 text-indigo-800' : 'bg-white text-gray-700'"
                                class="rounded-md px-3 py-1.5 text-sm font-medium">{{ $label }}</button>
                    @endforeach
                </div>
                <svg viewBox="0 0 200 410" class="mx-auto block h-80 max-w-full" aria-hidden="true">
                    <circle cx="100" cy="28" r="18" fill="#e2e8f0"/>
                    <path d="{{ $silhouette }}" fill="#e2e8f0"/>
                    <path d="{{ $silhouette }}" fill="#e2e8f0" transform="matrix(-1 0 0 1 200 0)"/>
                    @foreach($views as $view => $parts)
                        <g x-show="bodyView === @js($view)">
                            @foreach($parts as $key => $path)
                                <g stroke="white" fill="{{ !$available($key) ? '#cbd5e1' : (($filters['muscle'] ?? null) === $key ? '#4f46e5' : '#8794bb') }}"
                                   @if($available($key)) class="cursor-pointer hover:fill-indigo-500" @click="filterMuscle(@js($key))" @endif>
                                    <title>{{ $muscleGroups[$key][0] }}{{ $available($key) ? '' : ' · Sin ejercicios disponibles' }}</title>
                                    <path d="{{ $path }}"/>
                                    <path d="{{ $path }}" transform="matrix(-1 0 0 1 200 0)"/>
                                </g>
                            @endforeach
                        </g>
                    @endforeach
                </svg>
            </div>
            <div class="grid content-start grid-cols-2 gap-1.5" aria-label="Grupos musculares">
                @foreach($muscleGroups as $key => [$label, $codes])
                    <button type="button" @disabled(!$available($key)) @click="filterMuscle(@js($key))"
                            aria-pressed="{{ ($filters['muscle'] ?? null) === $key ? 'true' : 'false' }}"
                            class="rounded-md border px-2 py-1.5 text-left text-sm {{ ($filters['muscle'] ?? null) === $key ? 'border-indigo-300 bg-indigo-50 text-indigo-800' : 'border-gray-200 hover:bg-gray-50' }} disabled:text-gray-500">
                        {{ $label }}
                        @unless($available($key))
                            <span class="block text-xs">Sin ejercicios disponibles</span>
                        @endunless
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</dialog>
