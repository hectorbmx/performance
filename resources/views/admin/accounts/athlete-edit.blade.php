<x-app-layout>
    <section class="mx-auto max-w-2xl space-y-5 p-4 text-slate-900">
        <a class="text-sm text-indigo-700 hover:underline" href="{{ route('admin.accounts.index', ['type' => 'athlete']) }}">Volver al registro</a>
        <h1 class="text-2xl font-bold">Gestionar cuenta de atleta</h1>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">{{ trim(($athlete->athleteProfile?->first_name ?? $athlete->client?->first_name ?? '').' '.($athlete->athleteProfile?->last_name ?? $athlete->client?->last_name ?? '')) ?: 'Atleta' }}</h2>
            <p class="text-slate-600">{{ $athlete->email }}</p>
        </div>
        @if ($errors->any())
            <ul class="list-inside list-disc rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('admin.accounts.athletes.update', $athlete) }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5" x-data="{ type: @js(old('account_type', $athlete->client_id ? 'linked' : 'general')) }">
            @csrf @method('PATCH')
            <label class="block text-sm font-semibold">Tipo de cuenta
                <select name="account_type" x-model="type" class="mt-1 block w-full rounded-xl border-slate-300">
                    <option value="general" @selected(old('account_type', $athlete->client_id ? 'linked' : 'general') === 'general')>Atleta general</option>
                    <option value="linked" @selected(old('account_type', $athlete->client_id ? 'linked' : 'general') === 'linked')>Atleta con coach</option>
                    <option value="coach" @selected(old('account_type') === 'coach')>Coach</option>
                </select>
            </label>
            <label x-show="type === 'linked'" class="block text-sm font-semibold">Coach asignado
                <select name="coach_id" class="mt-1 block w-full rounded-xl border-slate-300" :required="type === 'linked'">
                    <option value="">Seleccionar coach</option>
                    @foreach ($availableCoaches as $coach)
                        <option value="{{ $coach->id }}" @selected(old('coach_id', $athlete->client?->coach_id) == $coach->id)>{{ $coach->name }} · {{ $coach->email }}</option>
                    @endforeach
                </select>
            </label>
            <div x-show="type === 'coach'" class="space-y-2 text-sm text-slate-600">
                <p>La cuenta pasa al panel de coaches y conserva su correo e historial personal. Podrás asignarle un plan desde Master.</p>
                @if (!$athlete->password)
                    <label class="block font-semibold">Contraseña inicial
                        <input type="password" name="password" minlength="8" autocomplete="new-password" class="mt-1 block w-full rounded-xl border-slate-300" :required="type === 'coach'">
                    </label>
                @endif
            </div>
            <label class="block text-sm font-semibold">Estatus
                <select name="is_active" class="mt-1 block w-full rounded-xl border-slate-300">
                    <option value="1" @selected(old('is_active', (int) $athlete->is_active) == 1)>Activo</option>
                    <option value="0" @selected(old('is_active', (int) $athlete->is_active) == 0)>Inactivo</option>
                </select>
            </label>
            <button class="rounded-xl bg-indigo-600 px-4 py-2.5 font-semibold text-white">Guardar cambios</button>
        </form>
        <form id="delete-account" method="POST" action="{{ route('admin.accounts.athletes.destroy', $athlete) }}" class="space-y-3 rounded-2xl border border-red-200 bg-white p-5">
            @csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-red-700">Eliminar cuenta</h2>
            <p class="text-sm text-slate-600">Las cuentas generales sin historial se eliminan definitivamente. Si existe un vínculo con coach o historial de entrenamiento, se revoca el acceso y se archiva la cuenta para conservar sus registros.</p>
            <label class="block text-sm font-semibold">Escribe el correo para confirmar
                <input type="email" name="confirm_email" required autocomplete="off" class="mt-1 block w-full rounded-xl border-slate-300">
            </label>
            <button class="rounded-xl bg-red-700 px-4 py-2.5 font-semibold text-white">Eliminar cuenta</button>
        </form>
    </section>
</x-app-layout>
