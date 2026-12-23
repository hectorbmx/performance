<x-app-layout>
    @php
        $calendarAnchor = \Illuminate\Support\Carbon::parse($calendarDate)->locale('es');
        $calendarTitle = $calendarView === 'week'
            ? $calendarStart->copy()->locale('es')->isoFormat('D MMM YYYY').' – '.$calendarEnd->copy()->locale('es')->isoFormat('D MMM YYYY')
            : ucfirst($calendarAnchor->isoFormat('MMMM [de] YYYY'));
        $calendarQuery = ['view' => $calendarView, 'date' => $calendarDate, 'channel' => $channel];
        $previewQuery = ['calendar_view' => $calendarView, 'calendar_date' => $calendarDate, 'channel' => $channel];
        $reopenCreate = $openCreateDialog || old('_calendar_create');
        $reopenAi = old('_ai_generate');
    @endphp
    <div class="mx-auto max-w-7xl space-y-6 text-slate-900" x-data="{ createDate: @js(old('calendar_date', $newRoutineDate)), copyPublicationId: @js(old('source_publication_id')), copyTitle: '', copyDate: @js(old('date', $today)) }">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">WOD del día</h1>
                <p class="mt-1 text-sm text-slate-500">Programa el WOD diario de Master para todos los atletas registrados.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" aria-haspopup="dialog" @click="$refs.generateRoutine.showModal()"
                        class="inline-flex items-center gap-2 rounded-lg border border-indigo-300 bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                    Generar con IA
                </button>
                <button type="button" aria-haspopup="dialog" @click="createDate = @js($newRoutineDate); $refs.createRoutine.showModal()"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                    Crear rutina
                </button>
            </div>
        </header>

        @unless(($reopenCreate || $reopenAi) && $errors->any())
            @include('admin.daily-workouts.messages')
        @endunless

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="space-y-4 border-b border-slate-200 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex overflow-hidden rounded-lg border border-slate-200 bg-white">
                            <a aria-label="{{ $calendarView === 'week' ? 'Semana anterior' : 'Mes anterior' }}" href="{{ route('admin.daily-workouts.index', array_replace($calendarQuery, ['date' => $previousDate])) }}"
                               class="flex h-9 w-9 items-center justify-center text-slate-600 hover:bg-slate-50">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <a aria-label="{{ $calendarView === 'week' ? 'Semana siguiente' : 'Mes siguiente' }}" href="{{ route('admin.daily-workouts.index', array_replace($calendarQuery, ['date' => $nextDate])) }}"
                               class="flex h-9 w-9 items-center justify-center border-l border-slate-200 text-slate-600 hover:bg-slate-50">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </div>
                        <a href="{{ route('admin.daily-workouts.index', array_replace($calendarQuery, ['date' => $today])) }}"
                           class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Hoy</a>
                        <h2 class="ml-1 text-lg font-semibold text-slate-900 sm:text-xl">{{ $calendarTitle }}</h2>
                    </div>
                    <nav aria-label="Vista del calendario" class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 text-sm font-semibold">
                        @foreach (['month' => 'Mes', 'week' => 'Semana', 'list' => 'Lista'] as $mode => $label)
                            <a href="{{ route('admin.daily-workouts.index', array_replace($calendarQuery, ['view' => $mode])) }}"
                               @if($calendarView === $mode) aria-current="page" @endif
                               class="rounded-md px-3 py-1.5 {{ $calendarView === $mode ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" action="{{ route('admin.daily-workouts.index') }}" class="flex flex-wrap items-end gap-2 text-sm">
                        <input type="hidden" name="view" value="{{ $calendarView }}">
                        @if ($calendarView === 'week')
                            <label class="font-medium text-slate-600">Fecha
                                <input type="date" name="date" value="{{ $calendarDate }}" required class="mt-1 block rounded-lg border-slate-300 text-sm">
                            </label>
                        @else
                            <label class="font-medium text-slate-600">Mes
                                <input type="month" name="month" value="{{ $month }}" required class="mt-1 block rounded-lg border-slate-300 text-sm">
                            </label>
                        @endif
                        <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Ir</button>
                    </form>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500" aria-label="Estados de las publicaciones">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> Publicada</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-indigo-500"></span> Programada</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Requiere revisión</span>
                    </div>
                </div>
            </div>

            @if ($calendarView === 'list')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Fecha</th>
                                <th scope="col" class="px-5 py-3">Entrenamiento</th>
                                <th scope="col" class="px-5 py-3">Duración</th>
                                <th scope="col" class="px-5 py-3">Nivel</th>
                                <th scope="col" class="px-5 py-3">Estado</th>
                                <th scope="col" class="px-5 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($publications as $publication)
                                @php
                                    $date = $channel === 'gym' ? substr($publication->slot, 2) : $publication->slot;
                                    $content = $publication->version->content;
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-700">
                                        <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('es')->isoFormat('ddd D MMM') }}</time>
                                    </td>
                                    <td class="min-w-[180px] px-5 py-4">
                                        <a class="font-semibold text-slate-900 hover:text-indigo-700 hover:underline"
                                           href="{{ route('admin.daily-workouts.preview', ['version' => $publication->version, 'calendar_date' => $date] + $previewQuery) }}">{{ $content['title'] }}</a>
                                        <p class="mt-0.5 text-xs text-slate-500">v{{ $publication->version->revision }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $content['duration_minutes'] }} min</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $levels[$content['level']] }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">@include('admin.daily-workouts.publication-status')</td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('admin.daily-workouts.preview', ['version' => $publication->version, 'calendar_date' => $date] + $previewQuery) }}" class="whitespace-nowrap font-semibold text-indigo-700 hover:underline">Ver</a>
                                            @include('admin.daily-workouts.publication-actions')
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Sin publicaciones para este mes.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="overflow-x-auto">
                    <div class="min-w-[720px]" role="group" aria-label="{{ $calendarView === 'week' ? 'Calendario semanal' : 'Calendario mensual' }}">
                        <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
                            @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)
                                <div class="px-2 py-3">{{ $weekday }}</div>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-7">
                            @foreach ($calendarDays as $day)
                                @php
                                    $date = $day->toDateString();
                                    $publicationsForDay = $publicationsBySlot->get($channel === 'gym' ? 'g:'.$date : $date, collect());
                                    $isToday = $date === $today;
                                    $outsideMonth = $calendarView === 'month' && $day->format('Y-m') !== $month;
                                @endphp
                                <article class="min-w-0 border-b border-r border-slate-200 p-2.5 last:border-r-0 {{ $calendarView === 'week' ? 'min-h-[260px]' : 'min-h-[132px]' }} {{ $outsideMonth ? 'bg-slate-50' : 'bg-white' }}"
                                         aria-label="{{ $day->copy()->locale('es')->isoFormat('dddd D [de] MMMM') }}">
                                    <div class="mb-2 flex items-center justify-between gap-1">
                                        <time datetime="{{ $date }}" @if($isToday) aria-current="date" @endif
                                              class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-full px-1.5 text-sm font-semibold {{ $isToday ? 'bg-indigo-600 text-white' : ($outsideMonth ? 'text-slate-400' : 'text-slate-700') }}">
                                            {{ $day->day }}
                                        </time>
                                        @if ($date >= $today)
                                            <button type="button" aria-haspopup="dialog" aria-label="Crear rutina para {{ $date }}"
                                                    @click="createDate = @js($date); $refs.createRoutine.showModal()"
                                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-indigo-50 hover:text-indigo-700">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                    @if ($publicationsForDay->isNotEmpty())
                                        <div class="space-y-1.5">
                                            @foreach ($publicationsForDay as $publication)
                                                @php($content = $publication->version->content)
                                                <div class="rounded-lg border p-2.5 {{ $publication->withdrawn_at ? 'border-slate-200 bg-slate-50' : (in_array($publication->id, $unavailablePublicationIds, true) ? 'border-amber-200 bg-amber-50' : 'border-indigo-100 bg-indigo-50') }}">
                                                    <a href="{{ route('admin.daily-workouts.preview', ['version' => $publication->version, 'calendar_date' => $date] + $previewQuery) }}"
                                                       class="block break-words text-xs font-semibold leading-snug text-slate-900 hover:text-indigo-700 hover:underline sm:text-sm">
                                                        {{ $content['title'] }}
                                                    </a>
                                                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-1.5">
                                                        @include('admin.daily-workouts.publication-status')
                                                        @include('admin.daily-workouts.publication-actions')
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs text-slate-500">
                <span>Zona horaria: Ciudad de México · Cambio de rutina a medianoche.</span>
            </div>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Borradores</h2>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Sin publicar</span>
                </div>
                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($templates as $template)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ $template->latestVersion->content['title'] }}</p>
                                <p class="text-xs text-slate-500">Versión {{ $template->latestVersion->revision }} · {{ $template->latestVersion->content['duration_minutes'] }} min</p>
                            </div>
                            <a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.daily-workouts.edit', $template) }}">Editar borrador</a>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">No hay borradores pendientes de publicar.</li>
                    @endforelse
                </ul>
                {{ $templates->links() }}
            </section>
        </div>

        <dialog x-ref="copyRoutine" aria-labelledby="copy-routine-title" @if(old('_calendar_copy') && $errors->any()) x-init="$el.showModal()" @endif
                class="w-[calc(100%_-_2rem)] max-w-md rounded-2xl bg-white p-5 shadow-xl backdrop:bg-slate-950/60">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="copy-routine-title" class="text-lg font-bold text-slate-900">Copiar entrenamiento</h2>
                    <p class="mt-1 text-sm text-slate-600" x-text="copyTitle"></p>
                </div>
                <form method="dialog"><button type="submit" aria-label="Cerrar" class="text-xl text-slate-500">×</button></form>
            </div>
            @if(old('_calendar_copy') && $errors->any())
                <div class="mt-4">@include('admin.daily-workouts.messages')</div>
            @endif
            <form method="POST" action="{{ route('admin.daily-workouts.copy') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_calendar_copy" value="1">
                <input type="hidden" name="source_publication_id" :value="copyPublicationId">
                <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
                <label class="block text-sm font-semibold text-slate-700">Nueva fecha
                    <input type="date" name="date" min="{{ $today }}" x-model="copyDate" required
                           class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$refs.copyRoutine.close()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Copiar</button>
                </div>
            </form>
        </dialog>

        <dialog x-ref="generateRoutine" aria-labelledby="generate-routine-title" @if($reopenAi) x-init="$el.showModal()" @endif
                class="w-[min(94vw,42rem)] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/60">
            <div class="flex items-center justify-between border-b border-slate-200 p-5">
                <div>
                    <h2 id="generate-routine-title" class="text-xl font-bold">Generar borrador CrossFit con IA</h2>
                    <p class="text-sm text-slate-500">Revisa y edita el resultado antes de publicarlo.</p>
                </div>
                <form method="dialog"><button type="submit" aria-label="Cerrar" class="text-xl text-slate-500">×</button></form>
            </div>
            <form method="POST" action="{{ route('admin.daily-workouts.generate') }}" class="space-y-4 p-5 text-sm">
                @csrf
                <input type="hidden" name="_ai_generate" value="1">
                <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
                <input type="hidden" name="calendar_date" :value="createDate">
                @if($reopenAi && $errors->any()) @include('admin.daily-workouts.messages') @endif
                <label class="block font-medium">Qué quieres trabajar
                    <textarea name="brief" rows="4" minlength="10" maxlength="1000" required placeholder="Ejemplo: trabajo de piernas y capacidad aeróbica, sin barra olímpica" class="mt-1 block w-full rounded-lg border-slate-300">{{ old('brief') }}</textarea>
                </label>
                <p class="text-xs text-slate-500">Describe el entrenamiento sin incluir nombres ni datos personales de atletas.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block font-medium">Formato
                        <select name="training_mode" class="mt-1 block w-full rounded-lg border-slate-300">
                            @foreach(['amrap' => 'AMRAP', 'emom' => 'EMOM', 'for_time' => 'For Time', 'rft' => 'RFT', 'custom' => 'Personalizado'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('training_mode', 'amrap') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block font-medium">Nivel
                        <select name="level" class="mt-1 block w-full rounded-lg border-slate-300">
                            @foreach($levels as $value => $label)
                                <option value="{{ $value }}" @selected(old('level', 'beginner') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block font-medium">Duración (min)
                        <input name="duration_minutes" type="number" min="5" max="180" value="{{ old('duration_minutes', 30) }}" required class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                    <label class="block font-medium">Portada
                        <select name="cover" class="mt-1 block w-full rounded-lg border-slate-300">
                            @foreach($covers as $value => $label)
                                <option value="{{ $value }}" @selected(old('cover', 'back-squat') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <button class="w-full rounded-xl bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Generar borrador</button>
            </form>
        </dialog>

        <dialog x-ref="createRoutine" aria-labelledby="create-routine-title" @if($reopenCreate) x-init="$el.showModal()" @endif
                class="max-h-[90vh] w-[calc(100%_-_2rem)] max-w-4xl overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-slate-950/60">
            <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-6">
                <div>
                    <h2 id="create-routine-title" class="text-lg font-bold text-slate-900">Crear rutina</h2>
                    <p class="mt-1 text-sm text-slate-500">Fecha propuesta: <span class="font-semibold text-slate-700" x-text="createDate"></span> · WOD de Master</p>
                </div>
                <form method="dialog">
                    <button type="submit" aria-label="Cerrar" class="flex h-9 w-9 items-center justify-center rounded-lg text-xl text-slate-500 hover:bg-slate-100">×</button>
                </form>
            </div>
            <div class="space-y-4 px-5 py-5 sm:px-6">
                @if ($reopenCreate && $errors->any())
                    @include('admin.daily-workouts.messages')
                @endif
                @include('admin.daily-workouts.form', ['content' => [], 'template' => null, 'calendarModal' => true])
            </div>
        </dialog>
    </div>
</x-app-layout>
