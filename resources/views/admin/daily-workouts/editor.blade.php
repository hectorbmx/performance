<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-5 text-slate-900">
        <header>
            <a class="text-sm text-indigo-700 hover:underline" href="{{ route('admin.daily-workouts.index') }}">Volver a Entrenamiento del día</a>
            <h1 class="mt-2 text-2xl font-bold">{{ $template ? 'Editar rutina' : 'Crear rutina' }}</h1>
        </header>
        @include('admin.daily-workouts.messages')
        @include('admin.daily-workouts.form')

        @if ($template)
            @php
                $hasPublications = \App\Models\DailyWorkoutVersion::where('daily_workout_template_id', $template->id)
                    ->whereHas('publications')
                    ->exists();
            @endphp
            @unless ($hasPublications)
                <section class="flex justify-end">
                    <form method="POST" action="{{ route('admin.daily-workouts.destroy', $template) }}"
                          onsubmit="return confirm('¿Eliminar este borrador? Esta acción no puede deshacerse.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                            Eliminar borrador
                        </button>
                    </form>
                </section>
            @endunless
        @endif

        @if (count($versions))
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold">Versiones guardadas</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($versions as $version)
                        <li class="py-2">
                            <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.daily-workouts.preview', $version) }}">Vista previa de v{{ $version->revision }}</a>
                            <span class="text-slate-600">· {{ $version->created_at->timezone(\App\Services\DailyWorkoutPublishing::TIMEZONE)->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-app-layout>
