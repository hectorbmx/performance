@if (!$publication->withdrawn_at)
    <div class="inline-flex items-center gap-1" aria-label="Acciones de {{ $content['title'] }}">
        <button type="button" title="Copiar a otra fecha" aria-label="Copiar {{ $content['title'] }} a otra fecha"
                @click="copyPublicationId = @js($publication->id); copyTitle = @js($content['title']); copyDate = @js(\Illuminate\Support\Carbon::parse(max($today, $date))->addDay()->toDateString()); $refs.copyRoutine.showModal()"
                class="rounded p-1.5 text-indigo-700 hover:bg-indigo-100">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>
            </svg>
        </button>
        <form method="POST" action="{{ route('admin.daily-workouts.withdraw', $date) }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
            <input type="hidden" name="calendar_date" value="{{ $calendarDate }}">
            <input type="hidden" name="publication_id" value="{{ $publication->id }}">
            <button type="submit" title="Quitar del calendario" aria-label="Quitar {{ $content['title'] }} del {{ $date }}"
                    onclick="return confirm('¿Quitar este entrenamiento del calendario? Se conservarán el borrador y los resultados registrados.')"
                    class="rounded p-1.5 text-red-700 hover:bg-red-100">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>
    </div>
@endif
