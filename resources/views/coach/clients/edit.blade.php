<x-app-layout>
    @php
        $activeClientTab = old('_tab', session('active_client_tab', 'datos_generales'));
        $validClientTabs = ['datos_generales', 'membresias', 'grupos', 'progreso', 'rendimiento', 'metricas'];

        if (! in_array($activeClientTab, $validClientTabs, true)) {
            $activeClientTab = 'datos_generales';
        }

        $liftingExerciseTrendsByKey = collect($liftingPerformance['trends_by_exercise'] ?? [])
            ->keyBy('exercise_key')
            ->all();
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div class="py-8">
        <div class="max-w-9xl mx-auto sm:px-6 lg:px-8"
             x-data="{
                activeTab: @js($activeClientTab),
                liftingSelectedExerciseKey: null,
                liftingSelectedExerciseName: null,
                liftingTrendMode: 'weekly',
                liftingTrendsByExercise: @js($liftingExerciseTrendsByKey),
                selectedLiftingTrend() {
                    return this.liftingSelectedExerciseKey
                        ? (this.liftingTrendsByExercise[this.liftingSelectedExerciseKey] || null)
                        : null;
                },
                selectedLiftingBuckets() {
                    const trend = this.selectedLiftingTrend();
                    return trend ? (trend[this.liftingTrendMode] || []) : [];
                },
                maxSelectedLiftingReps() {
                    return Math.max(1, ...this.selectedLiftingBuckets().map((bucket) => Number(bucket.reps_executed || 0)));
                },
                liftingBarHeight(bucket) {
                    return `${Math.max(8, (Number(bucket.reps_executed || 0) / this.maxSelectedLiftingReps()) * 100)}%`;
                }
             }">

            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold">Editar cliente</h1>
                <a href="{{ route('coach.clients.index') }}"
                   class="text-sm text-gray-600 hover:text-gray-900">
                    Volver
                </a>
            </div>

            <div class="mb-6 border-b border-slate-200">
                <nav class="-mb-px flex flex-wrap gap-2" aria-label="Secciones del cliente">
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'datos_generales'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'datos_generales'"
                            @click="activeTab = 'datos_generales'">
                        Datos generales
                    </button>
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'membresias'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'membresias'"
                            @click="activeTab = 'membresias'">
                        Membresías
                    </button>
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'grupos'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'grupos'"
                            @click="activeTab = 'grupos'">
                        Grupos
                    </button>
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'progreso'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'progreso'"
                            @click="activeTab = 'progreso'">
                        Progreso
                    </button>
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'rendimiento'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'rendimiento'"
                            @click="activeTab = 'rendimiento'">
                        Rendimiento
                    </button>
                    <button type="button"
                            class="rounded-t-lg border px-4 py-2 text-sm font-medium transition"
                            :class="activeTab === 'metricas'
                                ? 'border-slate-200 border-b-white bg-white text-indigo-700'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-white hover:text-slate-900'"
                            :aria-selected="activeTab === 'metricas'"
                            @click="activeTab = 'metricas'">
                        Métricas
                    </button>
                </nav>
            </div>

            <section x-show="activeTab === 'datos_generales'" x-cloak class="space-y-6">
                @if($client->userApp?->is_active && filled($client->userApp->email))
                    <div class="rounded-lg border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-semibold text-gray-900">Acceso a la app</h2>
                        <p class="mt-1 text-sm text-gray-600">
                            Envía un código al correo del atleta para que cree o recupere su contraseña desde el enlace del correo.
                        </p>
                        <form method="POST" action="{{ route('coach.clients.password-recovery', $client) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                                Enviar correo para recuperar contraseña
                            </button>
                        </form>
                    </div>
                @endif
         @if($client->userApp && is_null($client->userApp->password))
    <form method="POST"
          action="{{ route('coach.clients.resendActivationCode', $client) }}"
          class="mb-4">
        @csrf
        <input type="hidden" name="_tab" value="datos_generales">
        <button type="submit"
                class="px-4 py-2 rounded-lg bg-gray-900 text-white hover:bg-black">
            Reenviar enlace para crear contrasena
        </button>
    </form>
@endif
@if (session('setup_password_url'))
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
        <div class="font-semibold text-amber-900">Enlace para crear contrasena</div>
        <div class="mt-2 rounded bg-white border border-amber-200 px-3 py-2 text-sm text-gray-800 break-all">
            {{ session('setup_password_url') }}
        </div>
        <div class="mt-2 text-sm text-amber-800">
            Copia este enlace y envialo al atleta por WhatsApp. El enlace expira en 24 horas.
        </div>
    </div>
@endif

@if ($errors->has('activation_code'))
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-900">
        {{ $errors->first('activation_code') }}
    </div>
@endif

            <form method="POST"
      action="{{ route('coach.clients.update', $client) }}"
      class="space-y-6">
    @csrf
    @method('PUT')
    <input type="hidden" name="_tab" value="datos_generales">

    <div class="bg-white shadow rounded-lg">
        <div class="px-5 py-4 border-b">
            <h2 class="text-base font-semibold text-gray-900">Datos generales</h2>
            <p class="text-sm text-gray-600">Identidad, contacto y perfil básico del cliente.</p>
        </div>
    <div class="grid grid-cols-12 gap-4 items-end p-5">

        {{-- Nombre --}}
        <div class="col-span-12 lg:col-span-2">
            <label class="block text-xs font-medium text-gray-600">Nombre *</label>
            <input name="first_name"
                   value="{{ old('first_name', $client->first_name) }}"
                   required
                   class="mt-1 w-full rounded-md border-gray-300 text-sm">
        </div>

        {{-- Apellido --}}
        <div class="col-span-12 lg:col-span-2">
            <label class="block text-xs font-medium text-gray-600">Apellido</label>
            <input name="last_name"
                   value="{{ old('last_name', $client->last_name) }}"
                   class="mt-1 w-full rounded-md border-gray-300 text-sm">
        </div>

        {{-- Email --}}
        <div class="col-span-12 lg:col-span-3">
            <label class="block text-xs font-medium text-gray-600">Email</label>
            <div class="relative mt-1">
                <span class="absolute inset-y-0 left-3 flex items-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M2 6.75A2.75 2.75 0 014.75 4h14.5A2.75 2.75 0 0122 6.75v10.5A2.75 2.75 0 0119.25 20H4.75A2.75 2.75 0 012 17.25V6.75zm2.75-1.25c-.3 0-.57.1-.78.27l7.35 5.14c.41.29.95.29 1.36 0l7.35-5.14a1.24 1.24 0 00-.78-.27H4.75zm15.75 2.03l-6.96 4.87a2.75 2.75 0 01-3.08 0L3.5 7.53v9.72c0 .69.56 1.25 1.25 1.25h14.5c.69 0 1.25-.56 1.25-1.25V7.53z"/>
                    </svg>
                </span>
                <input name="email"
                       type="email"
                       value="{{ old('email', $client->email) }}"
                       data-validate="email"
                       pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$"
                       class="w-full rounded-md border-gray-300 text-sm pl-9">
            </div>
            <p class="mt-1 hidden text-xs" data-feedback-for="email"></p>
            @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Teléfono --}}
        <div class="col-span-12 lg:col-span-2">
            <label class="block text-xs font-medium text-gray-600">Teléfono</label>
            <div class="relative mt-1">
                <span class="absolute inset-y-0 left-3 flex items-center text-emerald-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M20.52 3.48A11.84 11.84 0 0012.08 0C5.52 0 .18 5.34.18 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.88 11.88 0 005.78 1.47h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.47-8.44zM12.09 21.8h-.01a9.9 9.9 0 01-5.05-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.86 9.86 0 01-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 012.9 7c0 5.45-4.44 9.88-9.89 9.88zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.39-1.47a8.95 8.95 0 01-1.65-2.05c-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.05 1.02-1.05 2.5s1.07 2.9 1.22 3.1c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35z"/>
                    </svg>
                </span>
                <input name="phone"
                       value="{{ old('phone', $client->phone) }}"
                       data-validate="phone"
                       pattern="^(?:\+52\s?)?(?:\d{10}|(?:\d{2}\s?){5})$"
                       class="w-full rounded-md border-gray-300 text-sm pl-9">
            </div>
            <p class="mt-1 hidden text-xs" data-feedback-for="phone"></p>
            @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Activo --}}
        <div class="col-span-6 lg:col-span-1 flex items-center gap-2 pb-1">
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   {{ old('is_active', $client->is_active) ? 'checked' : '' }}>
            <span class="text-sm text-gray-700">Activo</span>
        </div>

    @php $hp = $client->healthProfile; @endphp

        <div class="col-span-12 mt-5 border-t pt-5 grid grid-cols-12 gap-4 items-end">

            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Estado</label>
                <select name="state"
                        class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    @php $selectedState = old('state', $hp?->state); @endphp
                    <option value="">Selecciona estado</option>
                    @foreach($mexicoStates as $state)
                        <option value="{{ $state }}" {{ $selectedState === $state ? 'selected' : '' }}>
                            {{ $state }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Ciudad</label>
                <input name="city"
                       value="{{ old('city', $hp?->city) }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm">
            </div>

            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Código postal</label>
                <input name="zip_code"
                       value="{{ old('zip_code', $hp?->zip_code) }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm">
            </div>

            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Nacimiento</label>
                <input type="date"
                       name="birth_date"
                       value="{{ old('birth_date', optional($hp?->birth_date)->format('Y-m-d')) }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm">
            </div>

            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Género</label>
                <select name="gender"
                        class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    @php $g = old('gender', $hp?->gender); @endphp
                    <option value="">—</option>
                    <option value="male"   {{ $g === 'male' ? 'selected' : '' }}>Hombre</option>
                    <option value="female" {{ $g === 'female' ? 'selected' : '' }}>Mujer</option>
                    <option value="other"  {{ $g === 'other' ? 'selected' : '' }}>otro</option>
                </select>
            </div>

            <div class="col-span-12 lg:col-span-1">
                <label class="block text-xs font-medium text-gray-600">Estatura (cm)</label>
                <input name="height_cm"
                       type="number"
                       min="50"
                       max="260"
                       value="{{ old('height_cm', $hp?->height_cm) }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm">
            </div>

        </div>

        {{-- Errores inline (opcional pero útil) --}}
        @if ($errors->any())
            <div class="col-span-12 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                <ul class="list-disc ml-5">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
</div>
</div>

    <div class="flex justify-end">
        <button class="h-10 px-5 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
            Guardar
        </button>
    </div>
</form>
</section>


{{-- PERFIL DEL CLIENTE --}}
{{-- <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6"> --}}
    <div class="mt-6 space-y-6">

    {{-- Membresías --}}
    <section x-show="activeTab === 'membresias'" x-cloak class="space-y-6">
    @if (session('stripe_payment_link'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
            <div class="font-semibold text-emerald-900">Link de pago Stripe</div>
            <div class="mt-2 rounded bg-white border border-emerald-200 px-3 py-2 text-sm text-gray-800 break-all">
                {{ session('stripe_payment_link') }}
            </div>
            <div class="mt-2 text-sm text-emerald-800">
                Copia este enlace y envialo al cliente para que pague su membresia.
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border shadow-sm">
        <div class="px-5 py-4 border-b flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Membresías</h2>
                <p class="text-sm text-gray-600">Historial de planes y vigencias.</p>
            </div>
            <a href="{{ route('coach.client-memberships.create', $client) }}"
               class="text-sm px-3 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                Agregar membresía
            </a>
        </div>

       <div class="p-5 overflow-x-auto">
    @if($client->memberships->isEmpty())
        <p class="text-sm text-gray-600">Este cliente aún no tiene membresías.</p>
    @else
        <table class="min-w-full text-sm">
            <thead class="text-xs uppercase text-gray-500">
                <tr class="border-b">
                    <th class="py-2 text-left">Plan</th>
                    <th class="py-2 text-left">Precio</th>
                    <th class="py-2 text-left">Vigencia</th>
                    <th class="py-2 text-left">Pago</th>
                    <th class="py-2 text-left">Método</th>
                    <th class="py-2 text-left">Importe pagado</th>
                    <th class="py-2 text-left">Cobro</th>
                    <th class="py-2 text-center">Acciones</th>
                </tr>
            </thead>

            <tbody class="divide-y">
                @foreach($client->memberships as $m)
                    @php
                        // Como payments vienen ordenados DESC por payment_date
                        $lastPayment = $m->payments->first();

                        $billing = strtoupper((string) $m->billing_status);
                        $billingBadge = $billing === 'PAID'
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-amber-100 text-amber-800';

                        $payStatus = strtolower((string) ($lastPayment?->status));
                        $payBadge = (str_contains($payStatus,'paid') || str_contains($payStatus,'complete') || str_contains($payStatus,'ok'))
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-slate-100 text-slate-800';
                        $paymentProvider = $m->coachClientPlan?->payment_provider ?? ($m->stripe_subscription_id ? 'stripe' : 'manual');
                        $isUnpaid = $m->billing_status !== 'paid';
                    @endphp

                    <tr>
                        {{-- PLAN --}}
                        <td class="py-3">
                            <div class="font-medium text-gray-900">{{ $m->plan_name_snapshot }}</div>
                            <div class="text-xs text-gray-500">ID: {{ $m->id }}</div>
                        </td>

                        {{-- PRECIO --}}
                        <td class="py-3">
                            ${{ number_format((float)$m->price_snapshot, 2) }}
                        </td>

                        {{-- VIGENCIA --}}
                        <td class="py-3">
                            <div class="text-gray-900">Inicio: {{ optional($m->starts_at)->format('d/m/Y') ?? '—' }}</div>
                            <div class="text-gray-600">Fin: {{ optional($m->ends_at)->format('d/m/Y') ?? '—' }}</div>
                        </td>

                        {{-- PAGO (estatus del último pago) --}}
                        <td class="py-3">
                            @if($lastPayment)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs {{ $payBadge }}">
                                    {{ $lastPayment->status ?? '—' }}
                                </span>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ optional($lastPayment->payment_date)->format('d/m/Y') ?? '—' }}
                                </div>
                            @else
                                <span class="text-gray-500">—</span>
                            @endif
                        </td>

                        {{-- MÉTODO --}}
                        <td class="py-3">
                            {{ $lastPayment?->payment_method ?? '—' }}
                        </td>

                        {{-- IMPORTE PAGADO --}}
                        <td class="py-3">
                            @if($lastPayment)
                                ${{ number_format((float)$lastPayment->final_amount, 2) }}
                                @if((float)$lastPayment->discount > 0)
                                    <div class="text-xs text-gray-500">
                                        Desc: ${{ number_format((float)$lastPayment->discount, 2) }}
                                    </div>
                                @endif
                            @else
                                —
                            @endif
                        </td>

                        {{-- COBRO (billing_status + paid_at como ya lo tenías) --}}
                        <td class="py-3">
                            <div class="flex flex-col gap-1">
                                @if($billing)
                                    <span class="inline-flex w-fit items-center px-2 py-1 rounded-full text-xs {{ $billingBadge }}">
                                        {{ $billing }}
                                    </span>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif

                                <span class="text-xs text-gray-500">
                                    Pagado: {{ optional($m->paid_at)->format('d/m/Y') ?? '—' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-2">
                            <div class="flex flex-wrap items-center justify-center gap-2">
                                @if($isUnpaid)
                                    @if($paymentProvider === 'stripe')
                                        <form method="POST" action="{{ route('coach.client-memberships.stripe-checkout', $m) }}">
                                            @csrf
                                            <input type="hidden" name="return_link" value="1">
                                            <input type="hidden" name="_tab" value="membresias">
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1 rounded bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                                                Generar link
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('coach.client-payments.create', $m) }}"
                                           class="inline-flex items-center px-3 py-1 rounded bg-green-600 text-white text-xs font-medium hover:bg-green-700">
                                            Pagar
                                        </a>
                                    @endif
                                @endif

                            <form method="POST"
                                action="{{ route('coach.client-memberships.destroy', $m) }}"
                                onsubmit="return confirm('¿Eliminar esta membresía? Se anularán los pagos asociados.');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_tab" value="membresias">
                                <button type="submit"
                                        class="inline-flex items-center px-3 py-1 rounded bg-red-600 text-white text-xs font-medium hover:bg-red-700">
                                    Eliminar
                                </button>
                            </form>
                            </div>
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

        </div>
    </section>
{{-- PROGRESO --}}
<section x-show="activeTab === 'grupos'" x-cloak class="space-y-6">
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Grupos del atleta ({{ $client->groups->count() }})</h2>
        @forelse($client->groups as $group)
            <div class="flex items-center justify-between gap-4 border-t py-3">
                <a href="{{ route('coach.groups.show', $group) }}" class="font-medium text-indigo-700 hover:underline">{{ $group->name }}</a>
                <form method="POST" action="{{ route('coach.groups.clients.destroy', [$group, $client]) }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="_tab" value="grupos">
                    <button type="submit" class="text-sm text-red-600 hover:text-red-800">Quitar del grupo</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-gray-500">Este atleta todavía no pertenece a ningún grupo.</p>
        @endforelse
    </div>
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Agregar a un grupo</h2>
        @forelse($availableGroups as $group)
            <div class="flex items-center justify-between gap-4 border-t py-3">
                <span class="text-gray-800">{{ $group->name }} @unless($group->is_active)<span class="text-xs text-gray-500">(inactivo)</span>@endunless</span>
                <form method="POST" action="{{ route('coach.groups.clients.store', $group) }}">
                    @csrf
                    <input type="hidden" name="_tab" value="grupos">
                    <input type="hidden" name="client_ids[]" value="{{ $client->id }}">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">Agregar</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-gray-500">No hay más grupos disponibles.</p>
        @endforelse
    </div>
</section>
<section x-show="activeTab === 'progreso'" x-cloak>
    <div class="bg-white rounded-xl border shadow-sm">
        <div class="px-5 py-4 border-b">
            <h2 class="text-base font-semibold text-gray-900">Progreso</h2>
            <p class="text-sm text-gray-600">Dashboard de peso, métricas e historial del atleta.</p>
        </div>
        <div class="p-5">
            @php
                $currentWeight = $weightSummary['current'] ?? null;
                $previousWeight = $weightSummary['previous'] ?? null;
                $weightChange = $weightSummary['change_kg'] ?? null;
                $lastMetric = $latestProgressMetricRecord ?? null;
                $lastMetricName = $lastMetric?->trainingMetric?->name ?? 'Sin métricas';
                $lastMetricUnit = $lastMetric?->trainingMetric?->unit;
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs font-semibold uppercase text-slate-500">Peso actual</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900">
                        @if($currentWeight?->weight_kg)
                            {{ number_format((float) $currentWeight->weight_kg, 2) }} kg
                        @else
                            —
                        @endif
                    </div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $currentWeight?->recorded_at ? $currentWeight->recorded_at->format('d/m/Y') : 'Sin registros de peso' }}
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs font-semibold uppercase text-slate-500">Cambio de peso</div>
                    <div class="mt-2 text-2xl font-bold {{ $weightChange === null ? 'text-slate-900' : ($weightChange > 0 ? 'text-amber-700' : ($weightChange < 0 ? 'text-emerald-700' : 'text-slate-900')) }}">
                        @if($weightChange !== null)
                            {{ $weightChange > 0 ? '+' : '' }}{{ number_format((float) $weightChange, 2) }} kg
                        @else
                            —
                        @endif
                    </div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $previousWeight ? 'Vs. registro anterior' : 'Se necesitan 2 registros' }}
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs font-semibold uppercase text-slate-500">Métricas registradas</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900">
                        {{ $metricSummaries->count() }}
                    </div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $progressMetricRecords->count() }} registros recientes
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs font-semibold uppercase text-slate-500">Última métrica</div>
                    <div class="mt-2 text-lg font-bold text-slate-900 truncate">
                        {{ $lastMetricName }}
                    </div>
                    <div class="mt-1 text-xs text-slate-500">
                        @if($lastMetric)
                            {{ number_format((float) $lastMetric->value, 2) }}{{ $lastMetricUnit ? ' ' . $lastMetricUnit : '' }}
                            · {{ optional($lastMetric->recorded_at)->format('d/m/Y') ?? 'Sin fecha' }}
                        @else
                            Sin registros todavía
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-6 border-t pt-5">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Historial de peso</h3>
                        <p class="text-sm text-gray-600">Últimos registros capturados desde la app o por el coach.</p>
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $bodyRecords->count() }} registros recientes
                    </div>
                </div>

                @if($bodyRecords->isEmpty())
                    <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                        Todavía no hay registros de peso para este atleta.
                    </div>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr class="border-b">
                                    <th class="py-2 text-left">Fecha</th>
                                    <th class="py-2 text-left">Peso</th>
                                    <th class="py-2 text-left">Cambio</th>
                                    <th class="py-2 text-left">Origen</th>
                                    <th class="py-2 text-left">Notas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($bodyRecords->values() as $index => $record)
                                    @php
                                        $previousRecord = $bodyRecords->values()->get($index + 1);
                                        $recordChange = ($record->weight_kg !== null && $previousRecord?->weight_kg !== null)
                                            ? round((float) $record->weight_kg - (float) $previousRecord->weight_kg, 2)
                                            : null;
                                        $recordChangeClass = $recordChange === null
                                            ? 'text-gray-500'
                                            : ($recordChange > 0 ? 'text-amber-700' : ($recordChange < 0 ? 'text-emerald-700' : 'text-gray-700'));
                                    @endphp
                                    <tr>
                                        <td class="py-3 text-gray-900">
                                            {{ optional($record->recorded_at)->format('d/m/Y') ?? 'Sin fecha' }}
                                        </td>
                                        <td class="py-3 font-medium text-gray-900">
                                            @if($record->weight_kg !== null)
                                                {{ number_format((float) $record->weight_kg, 2) }} kg
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="py-3 font-medium {{ $recordChangeClass }}">
                                            @if($recordChange !== null)
                                                {{ $recordChange > 0 ? '+' : '' }}{{ number_format((float) $recordChange, 2) }} kg
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="py-3 text-gray-700">
                                            {{ ucfirst((string) ($record->source ?: 'manual')) }}
                                        </td>
                                        <td class="py-3 text-gray-600">
                                            {{ $record->notes ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="mt-6 border-t pt-5">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Historial de métricas</h3>
                        <p class="text-sm text-gray-600">Resumen y registros recientes de las mediciones del atleta.</p>
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $progressMetricRecords->count() }} registros recientes
                    </div>
                </div>

                @if($metricSummaries->isEmpty())
                    <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                        Todavía no hay métricas registradas para este atleta.
                    </div>
                @else
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($metricSummaries as $summary)
                            @php
                                $metric = $summary['metric'];
                                $latestRecord = $summary['latest_record'];
                                $metricUnit = $metric?->unit;
                            @endphp
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-semibold text-gray-900">
                                            {{ $metric?->name ?? 'Métrica sin nombre' }}
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500">
                                            {{ $summary['records_count'] }} registros
                                        </div>
                                    </div>
                                    @if($metricUnit)
                                        <span class="shrink-0 rounded-full bg-white px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-slate-200">
                                            {{ $metricUnit }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-4 grid grid-cols-3 gap-3 text-xs">
                                    <div>
                                        <div class="font-medium uppercase text-gray-500">Última</div>
                                        <div class="mt-1 text-sm font-semibold text-gray-900">
                                            {{ number_format((float) $latestRecord->value, 2) }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-medium uppercase text-gray-500">Máx.</div>
                                        <div class="mt-1 text-sm font-semibold text-gray-900">
                                            {{ number_format((float) $summary['max_value'], 2) }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-medium uppercase text-gray-500">Mín.</div>
                                        <div class="mt-1 text-sm font-semibold text-gray-900">
                                            {{ number_format((float) $summary['min_value'], 2) }}
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 text-xs text-gray-500">
                                    Última captura: {{ optional($latestRecord->recorded_at)->format('d/m/Y') ?? 'Sin fecha' }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr class="border-b">
                                    <th class="py-2 text-left">Fecha</th>
                                    <th class="py-2 text-left">Métrica</th>
                                    <th class="py-2 text-left">Valor</th>
                                    <th class="py-2 text-left">Origen</th>
                                    <th class="py-2 text-left">Notas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($progressMetricRecords as $record)
                                    @php
                                        $metric = $record->trainingMetric;
                                        $unit = $metric?->unit;
                                    @endphp
                                    <tr>
                                        <td class="py-3 text-gray-900">
                                            {{ optional($record->recorded_at)->format('d/m/Y') ?? 'Sin fecha' }}
                                        </td>
                                        <td class="py-3 font-medium text-gray-900">
                                            {{ $metric?->name ?? 'Métrica sin nombre' }}
                                        </td>
                                        <td class="py-3 text-gray-900">
                                            {{ number_format((float) $record->value, 2) }}{{ $unit ? ' ' . $unit : '' }}
                                        </td>
                                        <td class="py-3 text-gray-700">
                                            {{ ucfirst((string) ($record->source ?: 'manual')) }}
                                        </td>
                                        <td class="py-3 text-gray-600">
                                            {{ $record->notes ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
{{-- RENDIMIENTO LIFTING --}}
<section x-show="activeTab === 'rendimiento'" x-cloak>
    <div class="bg-white rounded-xl border shadow-sm">
        <div class="px-5 py-4 border-b">
            <h2 class="text-base font-semibold text-gray-900">Rendimiento lifting</h2>
            <p class="text-sm text-gray-600">Resumen de reps, sets, zonas e intensidad a partir de entrenamientos con bloques lifting.</p>
        </div>
        <div class="p-5">
            @if(empty($liftingPerformance['has_data']))
                <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-600">
                    Todavía no hay entrenamientos lifting registrados para este atleta.
                </div>
            @else
                @php
                    $liftingSummary = $liftingPerformance['summary'] ?? [];
                    $liftingZones = collect($liftingPerformance['zones'] ?? [])->filter(fn ($zone) => ($zone['prescribed_reps'] ?? 0) > 0 || ($zone['executed_reps'] ?? 0) > 0);
                    $liftingExercises = collect($liftingPerformance['by_exercise'] ?? [])->take(8);
                    $recentLiftingAssignments = collect($liftingPerformance['recent_assignments'] ?? []);
                    $missingMaxMetrics = collect($liftingSummary['missing_max_metrics'] ?? []);
                    $unmappedExercises = collect($liftingSummary['unmapped_exercises'] ?? []);
                    $metricLabels = [
                        'back_squat_1rm' => 'Back Squat 1RM',
                        'front_squat_1rm' => 'Front Squat 1RM',
                        'snatch_1rm' => 'Snatch 1RM',
                        'clean_1rm' => 'Clean 1RM',
                        'jerk_1rm' => 'Jerk 1RM',
                    ];
                    $maxZoneReps = max(1, (int) $liftingZones->max('prescribed_reps'));
                @endphp

                @if($missingMaxMetrics->isNotEmpty() || $unmappedExercises->isNotEmpty())
                    <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <div class="font-semibold">Tonelaje estimado incompleto</div>
                        <div class="mt-1 text-amber-800">
                            Algunos ejercicios no tienen máximo registrado o no se pudieron asociar a una métrica.
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            @foreach($missingMaxMetrics as $metricCode)
                                <span class="rounded-full bg-white px-2 py-1 font-medium text-amber-800 ring-1 ring-amber-200">
                                    Falta máximo: {{ $metricLabels[$metricCode] ?? $metricCode }}
                                </span>
                            @endforeach
                            @foreach($unmappedExercises->take(8) as $exerciseName)
                                <span class="rounded-full bg-white px-2 py-1 font-medium text-amber-800 ring-1 ring-amber-200">
                                    Ejercicio sin métrica: {{ $exerciseName }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="grid gap-2 overflow-x-auto"
                     style="grid-template-columns: repeat(5, minmax(155px, 1fr));">
                    <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Sesiones</div>
                        <div class="text-lg font-bold leading-tight text-slate-900">
                            {{ $liftingSummary['assignments_count'] ?? 0 }}
                        </div>
                        <div class="text-[11px] leading-tight text-slate-500">Registros analizados</div>
                    </div>

                    <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Reps realizadas</div>
                        <div class="text-lg font-bold leading-tight text-slate-900">
                            {{ $liftingSummary['reps_executed'] ?? 0 }} / {{ $liftingSummary['reps_prescribed'] ?? 0 }}
                        </div>
                        <div class="text-[11px] leading-tight text-slate-500">Vs programadas</div>
                    </div>

                    <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Tonelaje</div>
                        <div class="text-lg font-bold leading-tight text-slate-900">
                            {{ number_format((float) ($liftingSummary['estimated_tonnage'] ?? 0), 0) }} kg
                        </div>
                        <div class="text-[11px] leading-tight text-slate-500">Desde máximos</div>
                    </div>

                    <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Intensidad media</div>
                        <div class="text-lg font-bold leading-tight text-slate-900">
                            {{ ($liftingSummary['average_intensity_pct'] ?? null) !== null ? number_format((float) $liftingSummary['average_intensity_pct'], 1) . '%' : '—' }}
                        </div>
                        <div class="text-[11px] leading-tight text-slate-500">Ponderada por reps</div>
                    </div>

                    <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5">
                        <div class="text-[11px] font-semibold uppercase text-slate-500">Adherencia</div>
                        <div class="text-lg font-bold leading-tight text-slate-900">
                            {{ $liftingSummary['rep_adherence_pct'] ?? 0 }}%
                        </div>
                        <div class="mt-1 h-1 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-indigo-600"
                                 style="width: {{ min(100, max(0, (int) ($liftingSummary['rep_adherence_pct'] ?? 0))) }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 xl:grid-cols-3 gap-5">
                    <div class="rounded-lg border border-slate-200 bg-white p-4 xl:col-span-1">
                        <h3 class="text-sm font-semibold text-gray-900">Sets</h3>
                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-md bg-emerald-50 p-3">
                                <div class="text-xs uppercase text-emerald-700">Completados</div>
                                <div class="mt-1 text-xl font-bold text-emerald-900">{{ $liftingSummary['sets_completed'] ?? 0 }}</div>
                            </div>
                            <div class="rounded-md bg-amber-50 p-3">
                                <div class="text-xs uppercase text-amber-700">Fallados</div>
                                <div class="mt-1 text-xl font-bold text-amber-900">{{ $liftingSummary['sets_failed'] ?? 0 }}</div>
                            </div>
                            <div class="rounded-md bg-slate-100 p-3">
                                <div class="text-xs uppercase text-slate-600">Saltados</div>
                                <div class="mt-1 text-xl font-bold text-slate-900">{{ $liftingSummary['sets_skipped'] ?? 0 }}</div>
                            </div>
                            <div class="rounded-md bg-indigo-50 p-3">
                                <div class="text-xs uppercase text-indigo-700">Pendientes</div>
                                <div class="mt-1 text-xl font-bold text-indigo-900">{{ $liftingSummary['sets_pending'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-white p-4 xl:col-span-2">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900">Zonas de intensidad</h3>
                            <span class="text-xs text-slate-500">Reps programadas vs realizadas</span>
                        </div>

                        @if($liftingZones->isEmpty())
                            <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                                Sin zonas con reps registradas.
                            </div>
                        @else
                            <div class="mt-4 space-y-3">
                                @foreach($liftingZones as $zone)
                                    @php
                                        $zonePrescribed = (int) ($zone['prescribed_reps'] ?? 0);
                                        $zoneExecuted = (int) ($zone['executed_reps'] ?? 0);
                                        $zoneWidth = ($zoneExecuted / $maxZoneReps) * 100;
                                    @endphp
                                    <div>
                                        <div class="mb-1 grid grid-cols-12 items-center gap-2 text-xs">
                                            <span class="font-medium text-slate-700">{{ $zone['label'] }}</span>
                                            <span class="col-span-5 text-right text-slate-500">
                                                {{ $zoneExecuted }} / {{ $zonePrescribed }} reps
                                            </span>
                                            <span class="col-span-3 text-right text-slate-500">
                                                {{ $zone['adherence_pct'] ?? 0 }}% adh.
                                            </span>
                                            <span class="col-span-3 text-right font-medium text-slate-700">
                                                {{ $zone['distribution_pct'] ?? 0 }}% del total
                                            </span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-indigo-500"
                                                 style="width: {{ max(4, min(100, $zoneWidth)) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-5">
                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900">Ejercicios trabajados</h3>
                            <span class="text-xs text-slate-500">{{ $liftingExercises->count() }} ejercicios</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Haz click en un ejercicio para preparar su gráfica.
                        </p>

                        @if($liftingExercises->isEmpty())
                            <div class="mt-4 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">
                                Sin ejercicios agrupados todavía.
                            </div>
                        @else
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-xs uppercase text-gray-500">
                                        <tr class="border-b">
                                            <th class="py-2 text-left">Ejercicio</th>
                                            <th class="py-2 text-right">Reps</th>
                                            <th class="py-2 text-right">Tonelaje</th>
                                            <th class="py-2 text-right">Int.</th>
                                            <th class="py-2 text-right">Adh.</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        @foreach($liftingExercises as $exercise)
                                            @php
                                                $exerciseName = $exercise['exercise_name'] ?? 'Sin ejercicio';
                                                $exerciseKey = $exercise['exercise_key']
                                                    ?? trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($exerciseName))), '_');
                                            @endphp
                                            <tr role="button"
                                                tabindex="0"
                                                class="cursor-pointer transition"
                                                :class="liftingSelectedExerciseKey === @js($exerciseKey) ? 'bg-indigo-50' : 'hover:bg-slate-50'"
                                                @click="liftingSelectedExerciseKey = @js($exerciseKey); liftingSelectedExerciseName = @js($exerciseName)"
                                                @keydown.enter.prevent="liftingSelectedExerciseKey = @js($exerciseKey); liftingSelectedExerciseName = @js($exerciseName)"
                                                @keydown.space.prevent="liftingSelectedExerciseKey = @js($exerciseKey); liftingSelectedExerciseName = @js($exerciseName)">
                                                <td class="py-3 font-medium text-gray-900">
                                                    <span class="inline-flex items-center gap-2">
                                                        <span>{{ $exerciseName }}</span>
                                                        <span x-cloak
                                                              x-show="liftingSelectedExerciseKey === @js($exerciseKey)"
                                                              class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                                            Seleccionado
                                                        </span>
                                                    </span>
                                                </td>
                                                <td class="py-3 text-right text-gray-700">{{ $exercise['reps_executed'] }} / {{ $exercise['reps_prescribed'] }}</td>
                                                <td class="py-3 text-right text-gray-700">{{ number_format((float) ($exercise['estimated_tonnage'] ?? 0), 0) }} kg</td>
                                                <td class="py-3 text-right text-gray-700">{{ ($exercise['average_intensity_pct'] ?? null) !== null ? number_format((float) $exercise['average_intensity_pct'], 1) . '%' : '—' }}</td>
                                                <td class="py-3 text-right text-gray-700">{{ $exercise['rep_adherence_pct'] }}%</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div x-cloak
                                 x-show="liftingSelectedExerciseKey"
                                 class="mt-4 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h4 class="text-sm font-semibold text-indigo-950" x-text="liftingSelectedExerciseName"></h4>
                                        <p class="mt-1 text-xs text-indigo-700">Reps ejecutadas agrupadas por periodo.</p>
                                    </div>

                                    <div class="inline-flex rounded-lg border border-indigo-200 bg-white p-1 text-xs font-semibold">
                                        <button type="button"
                                                class="rounded-md px-3 py-1 transition"
                                                :class="liftingTrendMode === 'weekly' ? 'bg-indigo-600 text-white shadow-sm' : 'text-indigo-700 hover:bg-indigo-50'"
                                                @click="liftingTrendMode = 'weekly'">
                                            Semana
                                        </button>
                                        <button type="button"
                                                class="rounded-md px-3 py-1 transition"
                                                :class="liftingTrendMode === 'monthly' ? 'bg-indigo-600 text-white shadow-sm' : 'text-indigo-700 hover:bg-indigo-50'"
                                                @click="liftingTrendMode = 'monthly'">
                                            Mes
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-4 rounded-lg border border-indigo-100 bg-white p-3">
                                    <div class="flex h-44 items-end gap-3 overflow-x-auto pb-8 pt-3">
                                        <template x-if="selectedLiftingBuckets().length === 0">
                                            <div class="flex h-full min-w-full items-center justify-center text-center text-sm text-slate-500">
                                                Sin datos suficientes para graficar este ejercicio.
                                            </div>
                                        </template>

                                        <template x-for="bucket in selectedLiftingBuckets()" :key="bucket.key">
                                            <div class="flex h-full min-w-[58px] flex-col items-center justify-end gap-2">
                                                <div class="text-[11px] font-semibold text-slate-600" x-text="bucket.reps_executed"></div>
                                                <div class="relative flex w-full flex-1 items-end justify-center">
                                                    <div class="w-8 rounded-t-md bg-indigo-500 shadow-sm"
                                                         :style="{ height: liftingBarHeight(bucket) }"></div>
                                                </div>
                                                <div class="h-7 text-center text-[10px] font-semibold leading-tight text-slate-500" x-text="bucket.label"></div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-xs">
                                        <div class="rounded-md bg-slate-50 p-2">
                                            <span class="block font-semibold uppercase text-slate-500">Realizadas</span>
                                            <strong class="mt-1 block text-sm text-slate-900"
                                                    x-text="selectedLiftingTrend()?.totals?.reps_executed ?? 0"></strong>
                                        </div>
                                        <div class="rounded-md bg-slate-50 p-2">
                                            <span class="block font-semibold uppercase text-slate-500">Programadas</span>
                                            <strong class="mt-1 block text-sm text-slate-900"
                                                    x-text="selectedLiftingTrend()?.totals?.reps_prescribed ?? 0"></strong>
                                        </div>
                                        <div class="rounded-md bg-slate-50 p-2">
                                            <span class="block font-semibold uppercase text-slate-500">Kg</span>
                                            <strong class="mt-1 block text-sm text-slate-900"
                                                    x-text="Number(selectedLiftingTrend()?.totals?.estimated_tonnage ?? 0).toLocaleString('es-MX', { maximumFractionDigits: 0 })"></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900">Últimos entrenamientos lifting</h3>
                            <span class="text-xs text-slate-500">{{ $recentLiftingAssignments->count() }} registros</span>
                        </div>

                        <div class="mt-4 space-y-3">
                            @foreach($recentLiftingAssignments as $item)
                                @php $itemSummary = $item['summary']; @endphp
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="truncate text-sm font-semibold text-gray-900">{{ $item['title'] }}</div>
                                            <div class="mt-1 text-xs text-slate-500">
                                                {{ $item['scheduled_for'] ?? 'Sin fecha' }} · {{ $item['status'] ?? 'sin estado' }}
                                            </div>
                                        </div>
                                        <div class="shrink-0 text-right text-sm font-semibold text-indigo-700">
                                            {{ $itemSummary['rep_adherence_pct'] ?? 0 }}%
                                        </div>
                                    </div>
                                    <div class="mt-3 grid grid-cols-3 gap-2 text-xs text-slate-600">
                                        <div>Reps: <span class="font-medium text-slate-900">{{ $itemSummary['reps_executed'] ?? 0 }}/{{ $itemSummary['reps_prescribed'] ?? 0 }}</span></div>
                                        <div>Sets: <span class="font-medium text-slate-900">{{ $itemSummary['sets_executed'] ?? 0 }}/{{ $itemSummary['sets_prescribed'] ?? 0 }}</span></div>
                                        <div>Kg: <span class="font-medium text-slate-900">{{ number_format((float) ($itemSummary['estimated_tonnage'] ?? 0), 0) }}</span></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
{{-- MÉTRICAS (INLINE) --}}
<section x-show="activeTab === 'metricas'" x-cloak>
<div class="bg-white rounded-xl border shadow-sm">
    <div class="px-5 py-4 border-b">
        <h2 class="text-base font-semibold text-gray-900">Métricas</h2>
        <p class="text-sm text-gray-600">Registra mediciones usando tu catálogo de métricas.</p>
    </div>

    {{-- FORM INLINE --}}
    <form method="POST"
          action="{{ route('coach.clients.metric-records.store', $client) }}"
          class="p-5">
        @csrf
        <input type="hidden" name="_tab" value="metricas">

        <div class="grid grid-cols-12 gap-4 items-end">

            {{-- Métrica --}}
            <div class="col-span-12 lg:col-span-4">
                <label class="block text-xs font-medium text-gray-600">Métrica</label>
                <select name="training_metric_id"
                        class="mt-1 w-full rounded-md border-gray-300 text-sm"
                        required>
                    <option value="">— Selecciona —</option>
                    @foreach($metrics as $m)
                        <option value="{{ $m->id }}"
                            {{ (string)old('training_metric_id') === (string)$m->id ? 'selected' : '' }}>
                            {{ $m->name }} @if($m->unit) ({{ $m->unit }}) @endif
                        </option>
                    @endforeach
                </select>
                @error('training_metric_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Valor --}}
            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Valor</label>
                <input type="number"
                       step="0.01"
                       min="0"
                       name="value"
                       value="{{ old('value') }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm"
                       required>
                @error('value') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Fecha --}}
            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Fecha</label>
                <input type="date"
                       name="recorded_at"
                       value="{{ old('recorded_at', now()->format('Y-m-d')) }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm"
                       required>
                @error('recorded_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Source --}}
            <div class="col-span-12 lg:col-span-2">
                <label class="block text-xs font-medium text-gray-600">Source</label>
                <select name="source"
                        class="mt-1 w-full rounded-md border-gray-300 text-sm">
                    @php $src = old('source','manual'); @endphp
                    <option value="manual" {{ $src==='manual' ? 'selected' : '' }}>manual</option>
                    <option value="device" {{ $src==='device' ? 'selected' : '' }}>device</option>
                    <option value="coach"  {{ $src==='coach'  ? 'selected' : '' }}>coach</option>
                </select>
            </div>

            {{-- Notas --}}
            <div class="col-span-12 lg:col-span-1">
                <label class="block text-xs font-medium text-gray-600">Notas</label>
                <input name="notes"
                       value="{{ old('notes') }}"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm"
                       placeholder="Opcional">
            </div>

            {{-- Guardar --}}
            <div class="col-span-12 lg:col-span-1 flex justify-end">
                <button class="h-10 px-5 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    Guardar
                </button>
            </div>
        </div>
    </form>

    {{-- HISTORIAL --}}
    <div class="px-5 pb-5 overflow-x-auto">
        @if($client->metricRecords->isEmpty())
            <div class="text-sm text-gray-600">Aún no hay métricas registradas.</div>
        @else
            <table class="min-w-full text-sm">
                <thead class="text-xs uppercase text-gray-500">
                    <tr class="border-b">
                        <th class="py-2 text-left">Fecha</th>
                        <th class="py-2 text-left">Métrica</th>
                        <th class="py-2 text-left">Valor</th>
                        <th class="py-2 text-left">Source</th>
                        <th class="py-2 text-left">Notas</th>
                        <th class="py-2 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($client->metricRecords as $r)
                        <tr>
                            <td class="py-3">{{ optional($r->recorded_at)->format('d/m/Y') ?? '—' }}</td>
                            <td class="py-3">
                                {{ $r->trainingMetric?->name ?? '—' }}
                                @if($r->trainingMetric?->unit)
                                    <span class="text-gray-500">({{ $r->trainingMetric->unit }})</span>
                                @endif
                            </td>
                            <td class="py-3">
                                {{ $r->value }}
                            </td>
                            <td class="py-3">{{ $r->source ?? '—' }}</td>
                            <td class="py-3 text-gray-600">{{ $r->notes ?: '—' }}</td>
                            <td class="py-3 text-right">
                                <form method="POST"
                                      action="{{ route('coach.clients.metric-records.destroy', [$client, $r]) }}"
                                      onsubmit="return confirm('¿Eliminar esta métrica?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="_tab" value="metricas">
                                    <button class="text-sm text-red-600 hover:text-red-800">
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
</section>

    </div>
        </div>
    </div>

    @include('coach.clients.partials.contact-validation')
</x-app-layout>
