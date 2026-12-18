<x-app-layout>
    <section class="mx-auto max-w-2xl space-y-5 p-4 text-slate-900">
        <a class="text-sm text-indigo-700 hover:underline" href="{{ route('admin.accounts.index', ['type' => 'coach']) }}">Volver al registro</a>
        <h1 class="text-2xl font-bold">{{ $mode === 'convert' ? 'Convertir a atleta' : 'Eliminar coach' }}</h1>
        <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">{{ $coach->name }}</h2>
            <p>{{ $coach->email }}</p>
            <dl class="grid grid-cols-2 gap-2 text-sm">
                @foreach (['clients' => 'Fichas de clientes', 'athletes' => 'Cuentas de atleta vinculadas', 'trainings' => 'Entrenamientos', 'subscriptions' => 'Suscripciones', 'payments' => 'Pagos'] as $key => $label)
                    <dt class="text-slate-600">{{ $label }}</dt><dd class="text-right font-semibold">{{ $summary[$key] }}</dd>
                @endforeach
            </dl>
            @if ($mode === 'convert')
                <p class="text-sm">El correo y la contraseña se conservan en una cuenta de atleta independiente. Los datos propios de coach se eliminan.</p>
                @if ($summary['existing_athlete'])
                    <p class="text-sm text-red-700">Ya existe una cuenta de atleta con ese correo.</p>
                @endif
            @else
                <p class="text-sm text-red-700">Se eliminan definitivamente la cuenta de coach y sus datos, incluidos clientes, entrenamientos, suscripciones y registros asociados. Las cuentas de atleta vinculadas quedan independientes y conservan su historial personal.</p>
            @endif
        </div>
        @if ($errors->any())
            <ul class="list-inside list-disc rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <form method="POST" action="{{ $mode === 'convert' ? route('admin.coaches.convert', $coach) : route('admin.coaches.destroy', $coach) }}" class="space-y-4">
            @csrf
            @if ($mode === 'delete') @method('DELETE') @endif
            <label class="block text-sm font-semibold">Escribe el correo de esta cuenta para confirmar
                <input type="text" name="confirm_email" required autocomplete="off" class="mt-1 block w-full rounded-xl border-slate-300">
            </label>
            <button class="rounded-xl px-4 py-2.5 font-semibold text-white {{ $mode === 'convert' ? 'bg-indigo-600' : 'bg-red-700' }}">
                {{ $mode === 'convert' ? 'Confirmar conversión' : 'Eliminar definitivamente' }}
            </button>
        </form>
    </section>
</x-app-layout>
