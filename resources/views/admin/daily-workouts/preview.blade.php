<x-app-layout>
    <div class="mx-auto max-w-5xl space-y-5 text-slate-900">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a class="text-sm text-indigo-700 hover:underline" href="{{ route('admin.daily-workouts.index', ['view' => $calendarView, 'date' => $calendarDate, 'channel' => $channel]) }}">Volver a Entrenamiento del día</a>
                <h1 class="mt-2 text-2xl font-bold">Vista previa para atleta</h1>
            </div>
            <div class="flex flex-wrap gap-4 text-sm font-semibold text-indigo-700">
                <a class="hover:underline" href="{{ route('admin.daily-workouts.edit', $version->daily_workout_template_id) }}">Editar plantilla</a>
                <a class="hover:underline" href="{{ route('admin.daily-workouts.duplicate', $version) }}">Duplicar v{{ $version->revision }}</a>
            </div>
        </header>
        @include('admin.daily-workouts.messages')
        <div class="grid items-start gap-5 md:grid-cols-3">
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:col-span-2">
                <img src="{{ $workout['cover_url'] }}" class="h-44 w-full object-cover sm:h-56" alt="">
                <div class="space-y-4 p-5">
                    <div class="flex flex-wrap gap-2 text-sm font-medium text-indigo-800">
                        <span class="rounded-full bg-indigo-50 px-3 py-1">{{ $level }}</span>
                        <span class="rounded-full bg-indigo-50 px-3 py-1">{{ $workout['duration_minutes'] }} min</span>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold">{{ $workout['title'] }}</h2>
                        <p class="text-slate-600">{{ $workout['goal'] }}</p>
                    </div>
                    @if ($workout['description'])
                        <p class="whitespace-pre-line text-sm text-slate-700">{{ $workout['description'] }}</p>
                    @endif
                    @if ($workout['equipment'])
                        <p class="text-sm text-slate-600"><strong>Equipo</strong> · {{ implode(', ', array_column($workout['equipment'], 'name')) }}</p>
                    @endif
                    @if (($workout['format'] ?? 'gym') === 'training')
                        @if (!empty($workout['training_mode']))
                            <span class="inline-block rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase text-slate-700">
                                {{ str_replace('_', ' ', $workout['training_mode']) }}
                            </span>
                        @endif
                        <ol class="space-y-3">
                            @foreach ($workout['sections'] as $section)
                                <li class="rounded-xl bg-slate-50 p-4">
                                    <h3 class="font-semibold">{{ $section['name'] }}</h3>
                                    @if ($section['score']['enabled'] ?? false)
                                        <p class="text-xs font-semibold text-indigo-700">Resultado: {{ $section['score']['result_type'] }}{{ !empty($section['score']['unit']) ? ' · '.$section['score']['unit'] : '' }}{{ !empty($section['score']['leaderboard']) ? ' · leaderboard' : '' }}</p>
                                    @endif
                                    <div class="mt-2 whitespace-pre-line text-sm text-slate-700">{!! $section['body_html'] !!}</div>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <ol class="space-y-3">
                            @foreach ($workout['exercises'] as $exercise)
                                <li class="rounded-xl bg-slate-50 p-4">
                                    <h3 class="font-semibold">{{ $exercise['name'] }}</h3>
                                    @if ($exercise['score']['enabled'] ?? false)
                                        <p class="text-xs font-semibold text-indigo-700">Resultado: {{ $exercise['score']['result_type'] }}{{ !empty($exercise['score']['unit']) ? ' · '.$exercise['score']['unit'] : '' }}{{ !empty($exercise['score']['leaderboard']) ? ' · leaderboard' : '' }}</p>
                                    @endif
                                    <p class="text-sm text-slate-700">
                                        {{ $exercise['sets'] }} series · {{ $exercise['reps_min'] === $exercise['reps_max'] ? $exercise['reps_min'] : $exercise['reps_min'].'–'.$exercise['reps_max'] }} reps
                                        · RIR {{ $exercise['target_rir'] }} · {{ $exercise['rest_seconds'] }} s de descanso
                                    </p>
                                    @if ($exercise['notes'])
                                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $exercise['notes'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </article>
            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold">Publicar versión {{ $version->revision }}</h2>
                <form method="POST" action="{{ route('admin.daily-workouts.publish') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    <input type="hidden" name="kind" value="scheduled">
                    <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
                    <input type="hidden" name="calendar_date" value="{{ $calendarDate }}">
                    <input type="hidden" name="channel" value="training">
                    <label class="block text-sm font-semibold">Fecha de publicación
                        <input type="date" name="date" min="{{ $today }}" value="{{ old('date', $publicationDate) }}" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    </label>
                    <p class="text-sm text-slate-600">Puedes publicar varias rutinas en la misma fecha.</p>
                    <button class="w-full rounded-xl bg-indigo-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Programar rutina</button>
                </form>
                <form method="POST" action="{{ route('admin.daily-workouts.publish') }}" class="border-t border-slate-100 pt-4">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    <input type="hidden" name="kind" value="fallback">
                    <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
                    <input type="hidden" name="calendar_date" value="{{ $calendarDate }}">
                    <div class="mb-3"><input type="hidden" name="channel" value="training"></div>
                    <button class="w-full rounded-xl border border-indigo-200 px-3 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Publicar como respaldo</button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
