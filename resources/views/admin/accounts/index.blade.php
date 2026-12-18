<x-app-layout>
    <section class="mx-auto max-w-7xl space-y-5 p-4 text-slate-900">
        <h1 class="text-2xl font-bold">Registro de cuentas</h1>
        @if (session('success'))<p class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</p>@endif
        <nav class="flex flex-wrap gap-3" aria-label="Tipo de cuenta">
            <a href="{{ route('admin.accounts.index', ['type' => 'athlete', 'search' => $search]) }}"
               class="rounded-xl px-4 py-2 font-semibold {{ $type === 'athlete' ? 'bg-indigo-600 text-white' : 'border border-slate-300' }}">Atletas</a>
            <a href="{{ route('admin.accounts.index', ['type' => 'coach', 'search' => $search]) }}"
               class="rounded-xl px-4 py-2 font-semibold {{ $type === 'coach' ? 'bg-indigo-600 text-white' : 'border border-slate-300' }}">Coaches</a>
        </nav>
        <form method="GET" action="{{ route('admin.accounts.index') }}" class="flex flex-wrap gap-3">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Nombre o correo" maxlength="100" class="rounded-xl border-slate-300" aria-label="Buscar cuenta">
            @if ($type === 'athlete')
                <select name="athlete_type" class="rounded-xl border-slate-300" aria-label="Filtrar tipo de atleta">
                    <option value="">Todos los atletas</option>
                    <option value="general" @selected($athleteType === 'general')>Atletas generales</option>
                    <option value="linked" @selected($athleteType === 'linked')>Atletas con coach</option>
                </select>
            @endif
            <button class="rounded-xl bg-indigo-600 px-4 py-2 text-white">Buscar</button>
        </form>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    <th class="p-4">Nombre y correo</th><th class="p-4">Tipo</th><th class="p-4">Registro</th><th class="p-4">Estatus</th>
                    <th class="p-4 text-right">Acciones</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @if ($coaches)
                        @forelse ($coaches as $coach)
                            <tr>
                                <td class="p-4"><p class="font-semibold">{{ $coach->name }}</p><p class="text-slate-600">{{ $coach->email }}</p></td>
                                <td class="p-4">Coach</td>
                                <td class="p-4">{{ $coach->created_at?->format('d/m/Y') }}<p class="text-slate-600">{{ $coach->coachProfile?->created_by ? 'Creado por Master' : 'Registro propio' }}</p></td>
                                <td class="p-4">{{ $coach->coachProfile?->status ?? 'Sin perfil' }}</td>
                                <td class="p-4 text-right">
                                    <a class="block text-indigo-700 hover:underline" href="{{ route('admin.coaches.edit', $coach) }}">Editar</a>
                                    <a class="block text-indigo-700 hover:underline" href="{{ route('admin.coaches.account-action', ['coach' => $coach, 'mode' => 'convert']) }}">Convertir a atleta</a>
                                    <a class="block text-red-700 hover:underline" href="{{ route('admin.coaches.account-action', ['coach' => $coach, 'mode' => 'delete']) }}">Eliminar coach</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-5 text-slate-600">No hay coaches para mostrar.</td></tr>
                        @endforelse
                    @else
                        @forelse ($athletes as $athlete)
                            <tr>
                                <td class="p-4"><p class="font-semibold">{{ trim(($athlete->athleteProfile?->first_name ?? $athlete->client?->first_name ?? '').' '.($athlete->athleteProfile?->last_name ?? $athlete->client?->last_name ?? '')) ?: 'Atleta' }}</p><p class="text-slate-600">{{ $athlete->email }}</p></td>
                                <td class="p-4">
                                    @if ($athlete->client_id)
                                        <span class="font-medium">Atleta con coach</span>
                                        <p class="text-slate-600">{{ $athlete->client?->coach?->name ?? 'Vínculo no disponible' }}</p>
                                    @else
                                        <span class="font-medium text-emerald-700">Atleta general</span>
                                    @endif
                                </td>
                                <td class="p-4">{{ $athlete->created_at?->format('d/m/Y') }}<p class="text-slate-600">{{ $athlete->self_registered_at ? 'Registro propio' : 'Alta por coach' }}</p></td>
                                <td class="p-4">{{ $athlete->is_active ? ($athlete->self_registered_at && !$athlete->email_verified_at ? 'Pendiente de verificación' : 'Activo') : 'Inactivo' }}</td>
                                <td class="p-4 text-right">
                                    <a class="block font-medium text-indigo-700 hover:underline" href="{{ route('admin.accounts.athletes.edit', $athlete) }}">Gestionar cuenta</a>
                                    <a class="block text-red-700 hover:underline" href="{{ route('admin.accounts.athletes.edit', $athlete) }}#delete-account">Eliminar</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-5 text-slate-600">No hay atletas para mostrar.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
        {{ ($coaches ?? $athletes)->links() }}
    </section>
</x-app-layout>
