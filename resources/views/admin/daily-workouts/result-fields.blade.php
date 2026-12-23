<div class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-3 space-y-3">
    <label class="flex items-center gap-2 text-sm font-semibold text-slate-800">
        <input type="checkbox" value="1" :name="`{{ $scoreKind }}[${index}][score][enabled]`"
               x-model="row.score.enabled" :disabled="format !== '{{ $scoreKind === 'sections' ? 'training' : 'gym' }}'"
               class="rounded border-slate-300 text-indigo-600">
        Requiere resultado del atleta
    </label>
    <div x-show="row.score.enabled" class="grid gap-3 sm:grid-cols-2">
        <label class="text-sm font-medium">Tipo de resultado
            <select :name="`{{ $scoreKind }}[${index}][score][result_type]`" x-model="row.score.result_type"
                    :disabled="format !== '{{ $scoreKind === 'sections' ? 'training' : 'gym' }}' || !row.score.enabled"
                    :required="row.score.enabled" class="{{ $inputClass }}">
                <option value="">Selecciona un tipo</option>
                <option value="time">Tiempo</option>
                <option value="weight">Peso</option>
                <option value="distance">Distancia</option>
                <option value="reps">Repeticiones</option>
                <option value="rounds">Rondas</option>
                <option value="sets">Series</option>
                <option value="calories">Calorías</option>
                <option value="points">Puntos</option>
                <option value="note">Nota</option>
            </select>
        </label>
        <label class="text-sm font-medium" x-show="row.score.result_type && row.score.result_type !== 'note'">Unidad
            <select :name="`{{ $scoreKind }}[${index}][score][unit_id]`" x-model="row.score.unit_id"
                    :disabled="format !== '{{ $scoreKind === 'sections' ? 'training' : 'gym' }}' || !row.score.enabled || row.score.result_type === 'note'"
                    :required="row.score.enabled && row.score.result_type !== 'note'" class="{{ $inputClass }}">
                <option value="">Selecciona una unidad</option>
                <template x-for="unit in scoreUnits.filter(item => item.result_type === row.score.result_type)" :key="unit.id">
                    <option :value="unit.id" x-text="`${unit.name} (${unit.symbol})`"></option>
                </template>
            </select>
        </label>
    </div>
    <label x-show="row.score.enabled && row.score.result_type !== 'note'" class="flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" value="1" :name="`{{ $scoreKind }}[${index}][score][leaderboard]`"
               x-model="row.score.leaderboard" :disabled="format !== '{{ $scoreKind === 'sections' ? 'training' : 'gym' }}' || !row.score.enabled || row.score.result_type === 'note'"
               class="rounded border-slate-300 text-indigo-600">
        Esta parte cuenta para el leaderboard
    </label>
</div>
