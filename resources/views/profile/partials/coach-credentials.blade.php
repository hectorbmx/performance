<section>
    <header>
        <h2 class="text-lg font-semibold text-gray-900">Expediente profesional</h2>
        <p class="mt-1 text-sm text-gray-600">Guarda tus constancias, cursos o certificaciones. Los archivos son privados y no aparecen en el catálogo.</p>
        <p class="mt-2 text-sm text-amber-700">Las constancias quedan pendientes de revisión. Ninguna se presenta como verificada hasta que Master habilite ese proceso.</p>
    </header>

    @if (session('status') === 'credential-uploaded')
        <p class="mt-4 text-sm text-green-700" role="status">Constancia agregada al expediente.</p>
    @elseif (session('status') === 'credential-deleted')
        <p class="mt-4 text-sm text-green-700" role="status">Constancia eliminada.</p>
    @endif

    <form method="POST" action="{{ route('profile.coach.credentials.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-4 md:grid-cols-2">
        @csrf
        <label class="text-sm font-medium text-gray-700">Nombre de la constancia
            <input name="title" required maxlength="150" value="{{ old('title') }}" placeholder="Ej. CrossFit Level 1" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
            <x-input-error class="mt-1" :messages="$errors->get('title')" />
        </label>
        <label class="text-sm font-medium text-gray-700">Institución emisora
            <input name="issuer" maxlength="150" value="{{ old('issuer') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
        </label>
        <label class="text-sm font-medium text-gray-700">Fecha de emisión
            <input type="date" name="issued_on" max="{{ now()->toDateString() }}" value="{{ old('issued_on') }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
        </label>
        <label class="text-sm font-medium text-gray-700">Archivo privado
            <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
            <span class="mt-1 block text-xs text-gray-500">PDF, JPG o PNG, máximo 5 MB.</span>
            <x-input-error class="mt-1" :messages="$errors->get('document')" />
        </label>
        <div class="md:col-span-2"><x-primary-button>Agregar constancia</x-primary-button></div>
    </form>

    <div class="mt-7 border-t border-gray-200 pt-5">
        <h3 class="text-sm font-semibold text-gray-900">Constancias cargadas</h3>
        <ul class="mt-3 divide-y divide-gray-200">
            @forelse ($coachProfile?->credentials ?? [] as $credential)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                    <div>
                        <p class="font-medium text-gray-900">{{ $credential->title }}</p>
                        <p class="text-gray-500">{{ $credential->issuer ?: 'Sin institución' }}{{ $credential->issued_on ? ' · '.$credential->issued_on->format('d/m/Y') : '' }} · Pendiente de revisión</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a class="font-medium text-indigo-700 hover:underline" href="{{ route('profile.coach.credentials.download', $credential) }}">Descargar</a>
                        @if ($credential->review_status === 'pending')
                            <form method="POST" action="{{ route('profile.coach.credentials.destroy', $credential) }}">
                                @csrf
                                @method('DELETE')
                                <button class="font-medium text-red-700 hover:underline">Eliminar</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="py-4 text-sm text-gray-500">Todavía no hay constancias en el expediente.</li>
            @endforelse
        </ul>
    </div>
</section>
