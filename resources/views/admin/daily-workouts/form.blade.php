    @php
        $emptyScore = ['enabled' => false, 'result_type' => '', 'unit_id' => '', 'leaderboard' => false];
        $emptyExercise = ['exercise_id' => '', 'sets' => 3, 'reps_min' => 8, 'reps_max' => 12, 'target_rir' => 2, 'rest_seconds' => 120, 'notes' => '', 'score' => $emptyScore];
        $rows = array_values(array_filter((array) old('exercises', $content['exercises'] ?? [$emptyExercise]), 'is_array'));
        $inferredFormat = !empty($content['exercises']) && empty($content['sections']) ? 'gym' : 'training';
        $initialFormat = old('format', $content['format'] ?? $inferredFormat);
        $emptySection = ['name' => '', 'body_html' => '', 'score' => $emptyScore];
        $sections = array_values(array_filter((array) old('sections', $content['sections'] ?? [
            ['name' => 'Calentamiento', 'body_html' => ''],
            ['name' => 'Workout', 'body_html' => ''],
        ]), 'is_array'));
        $rows = array_map(fn ($row) => array_replace($row, ['score' => array_replace($emptyScore, (array) ($row['score'] ?? []))]), $rows);
        $sections = array_map(fn ($row) => array_replace($row, ['score' => array_replace($emptyScore, (array) ($row['score'] ?? []))]), $sections);
        $inputClass = 'mt-1 block w-full rounded-lg border-slate-300 text-sm';
        $currentGoal = old('goal', $content['goal'] ?? '');
        $gymGoals = ['Fuerza', 'Hipertrofia', 'Resistencia', 'Movilidad', 'Rendimiento deportivo'];
        $crossfitGoals = ['Acondicionamiento mixto', 'Fuerza', 'Gimnástica', 'Resistencia', 'Técnica'];
        if ($currentGoal !== '' && !in_array($currentGoal, $gymGoals, true)) array_unshift($gymGoals, $currentGoal);
        if ($currentGoal !== '' && !in_array($currentGoal, $crossfitGoals, true)) array_unshift($crossfitGoals, $currentGoal);
        $numericFields = [
            'sets' => ['Series', 1, 6, 1],
            'reps_min' => ['Reps mínimas', 1, 30, 1],
            'reps_max' => ['Reps máximas', 1, 30, 1],
            'target_rir' => ['RIR objetivo', 0, 5, 0.1],
            'rest_seconds' => ['Descanso (s)', 15, 600, 1],
        ];
    @endphp
        @if ($exercises->isEmpty())
            <p role="status" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                Publica ejercicios en el <a class="underline" href="{{ route('admin.workout-catalog.index') }}">catálogo de plataforma</a> para armar la rutina.
            </p>
        @endif
        <form method="POST"
              action="{{ $template ? route('admin.daily-workouts.update', $template) : route('admin.daily-workouts.store') }}"
              class="space-y-5"
              x-data="{ format: @js($initialFormat), goal: @js(old('goal', $content['goal'] ?? '')), trainingMode: @js(old('training_mode', $content['training_mode'] ?? 'custom')), scoreUnits: @js($units) }">
            @csrf
            @if ($calendarModal ?? false)
                <input type="hidden" name="_calendar_create" value="1">
                <input type="hidden" name="calendar_view" value="{{ $calendarView }}">
                <input type="hidden" name="calendar_date" :value="createDate">
                <input type="hidden" name="channel" value="{{ $channel }}">
            @endif
            @if ($template)
                @method('PATCH')
            @endif
            <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm shadow-sm sm:grid-cols-2">
                <label class="font-medium sm:col-span-2">Título
                    <input name="title" value="{{ old('title', $content['title'] ?? '') }}" required maxlength="150" class="{{ $inputClass }}">
                </label>
                <label class="font-medium">Tipo de entrenamiento
                    <select name="format" x-model="format" required class="{{ $inputClass }}">
                        <option value="training" @selected($initialFormat === 'training')>CrossFit</option>
                        <option value="gym" @selected($initialFormat === 'gym')>Gym</option>
                    </select>
                </label>
                <label class="font-medium">Objetivo
                    <select name="goal" x-show="format === 'gym'" x-bind:disabled="format !== 'gym'" required class="{{ $inputClass }}">
                        @foreach ($gymGoals as $gymGoal)
                            <option value="{{ $gymGoal }}" @selected(old('goal', $content['goal'] ?? '') === $gymGoal)>{{ $gymGoal }}</option>
                        @endforeach
                    </select>
                    <select name="goal" x-show="format === 'training'" x-bind:disabled="format !== 'training'" required class="{{ $inputClass }}">
                        @foreach ($crossfitGoals as $crossfitGoal)
                            <option value="{{ $crossfitGoal }}" @selected(old('goal', $content['goal'] ?? '') === $crossfitGoal)>{{ $crossfitGoal }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="font-medium" x-show="format === 'training'" x-bind:disabled="format !== 'training'">Formato CrossFit
                    <select name="training_mode" x-model="trainingMode" x-bind:disabled="format !== 'training'" class="{{ $inputClass }}">
                        <option value="amrap">AMRAP</option>
                        <option value="emom">EMOM</option>
                        <option value="for_time">For Time</option>
                        <option value="rft">Rounds For Time (RFT)</option>
                        <option value="custom">Personalizado</option>
                    </select>
                </label>
                <label class="font-medium">Nivel
                    <select name="level" required class="{{ $inputClass }}">
                        @foreach ($levels as $value => $label)
                            <option value="{{ $value }}" @selected(old('level', $content['level'] ?? 'beginner') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="font-medium">Duración estimada (min)
                    <input name="duration_minutes" type="number" min="5" max="180" value="{{ old('duration_minutes', $content['duration_minutes'] ?? 30) }}" required class="{{ $inputClass }}">
                </label>
                <label class="font-medium">Portada
                    <select name="cover" required class="{{ $inputClass }}">
                        @foreach ($covers as $value => $label)
                            <option value="{{ $value }}" @selected(old('cover', $content['cover'] ?? 'back-squat') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="font-medium sm:col-span-2">Instrucciones generales (opcional)
                    <textarea name="description" rows="3" maxlength="1500" class="{{ $inputClass }}">{{ old('description', $content['description'] ?? '') }}</textarea>
                </label>
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                     x-show="format === 'gym'"
                     x-data="{ rows: @js($rows ?: [$emptyExercise]), nextKey: 0 }"
                     x-init="rows.forEach(row => row.key = nextKey++)">
                <h2 class="text-lg font-semibold">Ejercicios</h2>
                <p class="text-sm text-slate-600">El equipo se toma del catálogo según los ejercicios elegidos.</p>
                <noscript><p class="text-sm text-amber-900">Activa JavaScript para editar ejercicios.</p></noscript>
                <template x-for="(row, index) in rows" :key="row.key">
                    <fieldset class="space-y-3 rounded-xl border border-slate-200 p-4 text-sm">
                        <legend class="px-2 font-semibold" x-text="'Ejercicio ' + (index + 1)"></legend>
                        <label class="block font-medium">Ejercicio del catálogo
                            <select :name="`exercises[${index}][exercise_id]`" x-model="row.exercise_id" :disabled="format !== 'gym'" required class="{{ $inputClass }}">
                                <option value="">Seleccionar ejercicio</option>
                                @foreach ($exercises as $exercise)
                                    <option value="{{ $exercise->id }}">{{ $exercise->names['es'] ?? $exercise->code }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5">
                            @foreach ($numericFields as $name => [$label, $min, $max, $step])
                                <label class="font-medium">{{ $label }}
                                    <input type="number" required min="{{ $min }}" max="{{ $max }}" step="{{ $step }}"
                                           :name="`exercises[${index}][{{ $name }}]`" x-model="row.{{ $name }}" :disabled="format !== 'gym'" class="{{ $inputClass }}">
                                </label>
                            @endforeach
                        </div>
                        <label class="block font-medium">Notas (opcional)
                            <textarea :name="`exercises[${index}][notes]`" x-model="row.notes" :disabled="format !== 'gym'" maxlength="500" rows="2" class="{{ $inputClass }}"></textarea>
                        </label>
                        @include('admin.daily-workouts.result-fields', ['scoreKind' => 'exercises'])
                        <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)"
                                class="text-sm font-semibold text-red-700 hover:underline">Quitar ejercicio</button>
                    </fieldset>
                </template>
                <button type="button" :disabled="rows.length >= 6"
                        @click="rows.push({ ...(@js($emptyExercise)), score: { ...(@js($emptyScore)) }, key: nextKey++ })"
                        class="rounded-xl border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50">
                    Agregar ejercicio
                </button>
            </section>
            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                     x-show="format === 'training'"
                     x-data="{
                         rows: @js($sections ?: [$emptySection]),
                         nextKey: 0,
                         initEditor(el, row) {
                             if (!window.Quill || el.dataset.quillInitialized) return;
                             el.dataset.quillInitialized = '1';
                             const quill = new window.Quill(el, {
                                 theme: 'snow',
                                 modules: {
                                     toolbar: [
                                         ['bold', 'italic', 'underline'],
                                         [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                         [{ 'header': [2, 3, false] }],
                                         ['link', 'clean']
                                     ]
                                 }
                             });
                             quill.root.innerHTML = row.body_html || '';
                             quill.on('text-change', () => {
                                 row.body_html = quill.root.innerHTML;
                             });
                         }
                     }"
                     x-init="rows.forEach(row => row.key = nextKey++)">
                <h2 class="text-lg font-semibold">Secciones CrossFit</h2>
                <p class="text-sm text-slate-600">Organiza la rutina como Warm-up, Skill, Strength, Metcon o Cooldown.</p>
                <template x-for="(row, index) in rows" :key="row.key">
                    <fieldset class="space-y-3 rounded-xl border border-slate-200 p-4 text-sm">
                        <legend class="px-2 font-semibold" x-text="'Sección ' + (index + 1)"></legend>
                        <label class="block font-medium">Nombre de sección
                            <input type="text" required maxlength="100"
                                   :name="`sections[${index}][name]`" x-model="row.name" :disabled="format !== 'training'"
                                   placeholder="Ej. Warm-up, Strength, Metcon"
                                   class="{{ $inputClass }}">
                        </label>
                        <label class="block font-medium">Contenido / instrucciones
                            <div class="quill-section mt-1 rounded-lg border border-slate-300"
                                 x-init="initEditor($el, row)"
                                 aria-label="Contenido de la sección"></div>
                            <textarea maxlength="15000" rows="1"
                                      :name="`sections[${index}][body_html]`" x-model="row.body_html"
                                      :disabled="format !== 'training'" hidden></textarea>
                        </label>
                        @include('admin.daily-workouts.result-fields', ['scoreKind' => 'sections'])
                        <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)"
                                class="text-sm font-semibold text-red-700 hover:underline">Quitar sección</button>
                    </fieldset>
                </template>
                <button type="button" :disabled="rows.length >= 8"
                        @click="rows.push({ ...(@js($emptySection)), score: { ...(@js($emptyScore)) }, key: nextKey++ })"
                        class="rounded-xl border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50">
                    Agregar sección
                </button>
            </section>
            <button :disabled="format === 'gym' && @js($exercises->isEmpty())" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                {{ $template ? 'Guardar nueva versión' : 'Guardar borrador' }}
            </button>
        </form>


