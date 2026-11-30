<x-app-layout>
    <section class="mx-auto max-w-7xl space-y-4"
             x-data="{
                 selected: [],
                 pageIds: @js($exercises->getCollection()->modelKeys()),
                 bodyView: 'frente',
                 filterMuscle(value) {
                     this.$refs.muscleFilter.value = value;
                     this.$refs.catalogFilters.requestSubmit();
                 }
             }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold">Catálogo GYM de plataforma</h1>
                <button type="button" aria-haspopup="dialog" @click="$refs.newExercise.showModal()"
                        class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white">Nuevo ejercicio</button>
            </div>
            <form method="GET" action="{{ route('admin.workout-catalog.index') }}" x-ref="catalogFilters" class="flex flex-wrap items-end gap-2 text-sm">
                @if(isset($filters['per_page']))
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                @endif
                <input type="hidden" name="muscle" value="{{ $filters['muscle'] ?? '' }}" x-ref="muscleFilter">
                <button type="button" @click="$refs.muscleDialog.showModal()" aria-haspopup="dialog"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 font-medium text-indigo-700">
                    <i class="fas fa-male mr-1" aria-hidden="true"></i> Filtrar por músculo
                </button>
                @if($muscle)
                    <button type="button" @click="filterMuscle('')" aria-label="Quitar filtro de {{ $muscle[0] }}"
                            class="rounded-full bg-indigo-100 px-3 py-2 font-medium text-indigo-800">{{ $muscle[0] }} ×</button>
                @endif
                <label>
                    Buscar ejercicio
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="160"
                           placeholder="Nombre o código" class="block w-full rounded-md border-gray-300">
                </label>
                <label>
                    Región
                    <select name="region" class="block w-full rounded-md border-gray-300">
                        <option value="">Todas</option>
                        @foreach($regions as $region)
                            <option value="{{ $region->code }}" @selected(($filters['region'] ?? '') === $region->code)>{{ $region->names['es'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Estado
                    <select name="status" class="block w-full rounded-md border-gray-300">
                        <option value="">Todos</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Activos</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactivos</option>
                    </select>
                </label>
                <button class="rounded-md bg-indigo-600 px-3 py-2 text-white">Filtrar</button>
                @if(array_filter(\Illuminate\Support\Arr::except($filters, 'per_page')))
                    <a href="{{ route('admin.workout-catalog.index', \Illuminate\Support\Arr::only($filters, 'per_page')) }}" class="px-2 py-2 text-indigo-700">Limpiar</a>
                @endif
            </form>
        </div>

        @include('admin.workout-catalog.muscle-dialog')
        @include('admin.workout-catalog.new-exercise-dialog')

        @if($exercises->isNotEmpty())
            <form id="gym-bulk-activation" method="POST" action="{{ route('admin.workout-catalog.activation') }}"
                  class="flex flex-wrap items-center gap-2 text-sm" @submit="if (!selected.length) $event.preventDefault()">
                @csrf
                @method('PATCH')
                <span class="text-gray-600" aria-live="polite" x-text="selected.length + ' seleccionados'">0 seleccionados</span>
                <button name="is_active" value="1" disabled :disabled="!selected.length"
                        class="rounded-md border bg-white px-3 py-2 text-indigo-700 disabled:opacity-50">Activar seleccionados</button>
                <button name="is_active" value="0" disabled :disabled="!selected.length"
                        class="rounded-md border bg-white px-3 py-2 text-gray-700 disabled:opacity-50">Desactivar seleccionados</button>
            </form>
        @endif

        @if($errors->any())
            <ul role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-800">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="overflow-x-auto rounded-xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gray-50 text-gray-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Ejercicio</th>
                        <th scope="col" class="px-4 py-3">Región</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3">Visibilidad en GYM</th>
                        <th scope="col" class="px-4 py-3">GIF</th>
                        <th scope="col" class="px-4 py-3">Acciones</th>
                        <th scope="col" class="px-4 py-3 text-center">
                            @if($exercises->isNotEmpty())
                                <input type="checkbox" class="rounded border-gray-300 text-indigo-600"
                                       aria-label="Seleccionar todos los ejercicios de esta página"
                                       :checked="selected.length === pageIds.length"
                                       x-effect="$el.indeterminate = selected.length > 0 && selected.length < pageIds.length"
                                       @change="selected = $event.target.checked ? pageIds.map(String) : []">
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($exercises as $exercise)
                        @php($published = $exercise->is_active && $exercise->review_status === 'reviewed')
                        <tr class="align-top">
                            <th scope="row" class="px-4 py-3 font-semibold">
                                {{ $exercise->names['es'] }}
                                <span class="block break-all text-xs font-normal text-gray-500">{{ $exercise->code }}</span>
                            </th>
                            <td class="px-4 py-3">{{ $exercise->terms->where('kind', 'region')->pluck('names.es')->implode(', ') ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.workout-catalog.activation') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="ids[]" value="{{ $exercise->id }}">
                                    <button type="submit" role="switch" aria-checked="{{ $exercise->is_active ? 'true' : 'false' }}"
                                            aria-label="Activación de {{ $exercise->names['es'] }}"
                                            name="is_active" value="{{ $exercise->is_active ? '0' : '1' }}"
                                            class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-1 py-1 text-xs font-medium">
                                        <span aria-hidden="true" class="flex h-5 w-9 items-center rounded-full px-0.5 {{ $exercise->is_active ? 'justify-end bg-emerald-600' : 'justify-start bg-gray-400' }}">
                                            <span class="h-4 w-4 rounded-full bg-white"></span>
                                        </span>
                                        {{ $exercise->is_active ? 'Activo' : 'Inactivo' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                {{ $published ? 'Publicado' : ($exercise->review_status === 'reviewed' ? 'Oculto' : 'Pendiente de revisión') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $exercise->demo_gif_path ? 'Asignado' : 'Sin asignar' }}</td>
                            <td class="px-4 py-3">
                                <a class="font-medium text-indigo-700 hover:underline" href="{{ route('admin.workout-catalog.edit', $exercise) }}">Ver detalles</a>
                                @unless($published)
                                    <details class="mt-2">
                                        <summary class="cursor-pointer font-medium text-indigo-700">{{ $exercise->is_active ? 'Publicar' : 'Activar y publicar' }}</summary>
                                        <form class="mt-2 space-y-2" method="POST" action="{{ route('admin.workout-catalog.publish', $exercise) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="fingerprint" value="{{ $catalog->fingerprint($exercise) }}">
                                            <label class="block">
                                                Motivo
                                                <input class="block w-full rounded border-gray-300" name="reason" required minlength="5" maxlength="2000">
                                            </label>
                                            <label class="block">
                                                <input type="checkbox" name="review_confirmed" value="1" required>
                                                Confirmo que revisé clasificación, equipo, modalidad y cobertura.
                                            </label>
                                            <button class="rounded bg-indigo-600 px-3 py-2 text-white">Confirmar publicación</button>
                                        </form>
                                    </details>
                                @endunless
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" name="ids[]" value="{{ $exercise->id }}" form="gym-bulk-activation"
                                       x-model="selected" class="rounded border-gray-300 text-indigo-600"
                                       aria-label="Seleccionar {{ $exercise->names['es'] }}">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-gray-600">No hay ejercicios que coincidan con la búsqueda y los filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <form method="GET" action="{{ route('admin.workout-catalog.index') }}" class="flex flex-wrap items-center gap-3">
                @foreach(\Illuminate\Support\Arr::except($filters, 'per_page') as $name => $value)
                    @if($value !== null)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label class="flex items-center gap-2">
                    Ejercicios por página
                    <select name="per_page" class="rounded-md border-gray-300 text-sm" @change="$el.form.requestSubmit()">
                        @foreach($pageSizes as $size)
                            <option value="{{ $size }}" @selected($exercises->perPage() === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript><button type="submit" class="text-indigo-700">Aplicar</button></noscript>
                <span class="text-gray-600">
                    @if($exercises->count())
                        {{ $exercises->firstItem() }}–{{ $exercises->lastItem() }} de {{ $exercises->total() }} ejercicios
                    @else
                        {{ $exercises->total() }} ejercicios
                    @endif
                </span>
            </form>
            {{ $exercises->onEachSide(1)->links('admin.workout-catalog.pagination') }}
        </div>
    </section>
</x-app-layout>
