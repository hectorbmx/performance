<dialog x-ref="newExercise" aria-labelledby="new-exercise-title"
        @if($errors->newExercise->any()) x-init="$el.showModal()" @endif
        class="w-full max-w-md rounded-xl p-5 shadow-xl backdrop:bg-gray-900/60">
    <div class="mb-4 flex items-center justify-between">
        <h2 id="new-exercise-title" class="text-lg font-semibold">Nuevo ejercicio</h2>
        <form method="dialog">
            <button type="submit" aria-label="Cerrar" class="rounded px-2 text-xl text-gray-600 hover:bg-gray-100">×</button>
        </form>
    </div>
    <form method="POST" action="{{ route('admin.workout-catalog.store') }}" class="space-y-4">
        @csrf
        <label class="block text-sm">
            Nombre en español
            <input name="names[es]" required autofocus maxlength="160" value="{{ old('names.es') }}"
                   class="block w-full rounded-md border-gray-300">
            @error('names.es', 'newExercise')<span class="text-red-700">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm">
            Código único
            <input name="code" required maxlength="80" pattern="[a-z][a-z0-9_]*" value="{{ old('code') }}"
                   placeholder="curl_en_polea" aria-describedby="new-exercise-code-help" class="block w-full rounded-md border-gray-300">
            <span id="new-exercise-code-help" class="text-xs text-gray-600">Usa minúsculas, números y guiones bajos. Empieza con una letra.</span>
            @error('code', 'newExercise')<span class="block text-red-700">{{ $message }}</span>@enderror
        </label>
        <p class="text-sm text-gray-600">Se guardará como borrador. Podrás completar la clasificación y agregar el GIF en la ficha.</p>
        <button class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white">Crear borrador</button>
    </form>
</dialog>
