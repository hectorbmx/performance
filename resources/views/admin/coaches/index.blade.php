<x-app-layout>
    <div class="py-8">
        <div class="w-full max-w-none mx-auto sm:px-4 lg:px-6">

            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold">Coaches</h1>

                <a href="{{ route('admin.coaches.create') }}"
                   class="bg-black text-white px-4 py-2 rounded-md hover:bg-indigo-700">
                    + Nuevo Coach
                </a>
            </div>

            @if (session('success'))
                <div class="mb-4 bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white shadow rounded-lg overflow-x-auto">
                <table class="w-full min-w-[1000px] divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plan y acceso</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estatus operativo</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cuenta</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($coaches as $coach)
                            @php
                                $status = $coach->coachProfile?->status;
                                $sub = $coach->latestSubscription;
                                $access = \App\Support\CoachAccessStatus::for($sub);
                                $statusClass = match ($status) {
                                    'active' => 'bg-green-100 text-green-800',
                                    'inactive' => 'bg-gray-100 text-gray-800',
                                    'suspended' => 'bg-red-100 text-red-800',
                                    default => 'bg-yellow-100 text-yellow-800',
                                };
                            @endphp

                            <tr>
                                <td class="px-5 py-4 font-medium min-w-[170px]">{{ $coach->name }}</td>
                                <td class="px-5 py-4 min-w-[230px] break-all">{{ $coach->email }}</td>
                                <td class="px-5 py-4 min-w-[240px]">
                                    @if($sub)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium">{{ $sub->plan_name_snapshot }}</span>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $access['badge'] }}">{{ $access['label'] }}</span>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            Vence: {{ $sub->ends_at?->format('Y-m-d') }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500">
                                            Cobro: <span class="font-semibold">{{ strtoupper($sub->billing_status ?? 'N/A') }}</span>
                                        </div>
                                        @if(!$access['can_access'])
                                            <div class="mt-1 text-xs text-gray-500">{{ $access['reason'] }}</div>
                                        @endif
                                        @if(!$access['can_access'])
                                            <a href="{{ route('admin.payments.create', ['subscription_id' => $sub->id]) }}"
                                               class="mt-2 inline-block text-sm font-semibold text-emerald-600 hover:text-emerald-900">
                                                Registrar pago
                                            </a>
                                        @endif
                                    @else
                                        <div class="mb-2 text-sm text-gray-500">Sin suscripción</div>
                                        <a href="{{ route('admin.subscriptions.create', ['coach_id' => $coach->id]) }}"
                                        class="inline-flex items-center px-3 py-1 rounded-md bg-indigo-600 text-white text-sm hover:bg-indigo-700">
                                            Asignar plan
                                        </a>
                                    @endif

                                </td>

                                <td class="px-5 py-4 min-w-[145px]">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusClass }}">
                                        {{ $status ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 min-w-[165px]">
                                    <div class="flex flex-col items-start gap-3">
                                        <a href="{{ route('admin.coaches.account-action', ['coach' => $coach, 'mode' => 'convert']) }}" class="text-sm font-semibold text-indigo-700 hover:underline">Convertir a atleta</a>
                                        <form action="{{ route('admin.coaches.toggleStatus', $coach) }}"
                                              method="POST" class="inline-flex items-center gap-2">
                                            @csrf
                                            @php $isActive = $coach->coachProfile?->status === 'active'; @endphp
                                            <button type="submit"
                                                aria-label="{{ $isActive ? 'Desactivar' : 'Activar' }} a {{ $coach->name }}"
                                                class="relative inline-flex h-6 w-11 items-center rounded-full transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 {{ $isActive ? 'bg-green-500' : 'bg-red-500' }}">
                                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $isActive ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                            </button>
                                            <span class="text-xs text-gray-500">{{ $isActive ? 'Desactivar' : 'Activar' }}</span>
                                        </form>
                                    </div>
                                </td>
                                <td class="px-5 py-4 min-w-[110px]">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.coaches.edit', $coach) }}"
                                           title="Editar coach" aria-label="Editar a {{ $coach->name }}"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 hover:bg-indigo-600 hover:text-white transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4L16.5 3.5Z"/></svg>
                                        </a>
                                        <a href="{{ route('admin.coaches.account-action', ['coach' => $coach, 'mode' => 'delete']) }}"
                                           title="Eliminar coach" aria-label="Eliminar a {{ $coach->name }}"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-red-100 text-red-700 hover:bg-red-600 hover:text-white transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 10v6m4-6v6"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    No hay coaches registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $coaches->links() }}
            </div>

        </div>
    </div>
</x-app-layout>
