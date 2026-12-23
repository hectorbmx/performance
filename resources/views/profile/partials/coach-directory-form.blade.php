@php
    $specialties = [
        'crossfit' => 'CrossFit',
        'strength' => 'Fuerza',
        'weightlifting' => 'Levantamiento olímpico',
        'conditioning' => 'Acondicionamiento',
        'mobility' => 'Movilidad',
    ];
    $selectedSpecialties = old('specialties', $coachProfile?->specialties ?? []);
    $field = 'mt-1 block w-full rounded-lg border-gray-300 bg-white text-sm text-gray-900';
@endphp

<section>
    <header>
        <h2 class="text-lg font-semibold text-gray-900">Perfil profesional</h2>
        <p class="mt-1 text-sm text-gray-600">Prepara la información que podrán ver los atletas en el futuro catálogo de coaches.</p>
        <p class="mt-2 text-sm text-amber-700">Tu ficha permanece privada mientras el catálogo y su revisión estén en preparación.</p>
    </header>

    <form method="POST" action="{{ route('profile.coach.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
        @csrf
        @method('PATCH')

        <div class="grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Nombre visible
                <input name="display_name" required maxlength="100" value="{{ old('display_name', $coachProfile?->display_name ?? $user->name) }}" class="{{ $field }}">
                <x-input-error class="mt-1" :messages="$errors->get('display_name')" />
            </label>
            <label class="block text-sm font-medium text-gray-700">Título profesional
                <input name="headline" maxlength="120" placeholder="Ej. Coach de CrossFit y fuerza" value="{{ old('headline', $coachProfile?->headline) }}" class="{{ $field }}">
                <x-input-error class="mt-1" :messages="$errors->get('headline')" />
            </label>
            <label class="block text-sm font-medium text-gray-700 md:col-span-2">Acerca de mí
                <textarea name="bio" rows="5" maxlength="3000" placeholder="Cuenta tu experiencia, enfoque y a quién ayudas" class="{{ $field }}">{{ old('bio', $coachProfile?->bio) }}</textarea>
                <x-input-error class="mt-1" :messages="$errors->get('bio')" />
            </label>
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-gray-700">Especialidades (hasta cinco)</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($specialties as $code => $label)
                    <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                        <input type="checkbox" name="specialties[]" value="{{ $code }}" @checked(in_array($code, (array) $selectedSpecialties, true)) class="rounded border-gray-300 text-indigo-600">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-1" :messages="$errors->get('specialties')" />
        </fieldset>

        <div class="grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Ciudad
                <input name="city" maxlength="120" value="{{ old('city', $coachProfile?->city) }}" class="{{ $field }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">Estado o región
                <input name="state" maxlength="120" value="{{ old('state', $coachProfile?->state) }}" class="{{ $field }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">Modalidad de atención
                <select name="service_mode" class="{{ $field }}">
                    <option value="">Selecciona una modalidad</option>
                    <option value="online" @selected(old('service_mode', $coachProfile?->service_mode) === 'online')>En línea</option>
                    <option value="in_person" @selected(old('service_mode', $coachProfile?->service_mode) === 'in_person')>Presencial</option>
                    <option value="both" @selected(old('service_mode', $coachProfile?->service_mode) === 'both')>En línea y presencial</option>
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700">Años de experiencia
                <input type="number" name="years_experience" min="0" max="60" value="{{ old('years_experience', $coachProfile?->years_experience) }}" class="{{ $field }}">
            </label>
            <label class="block text-sm font-medium text-gray-700">Teléfono de contacto
                <input type="tel" name="phone" maxlength="50" value="{{ old('phone', $coachProfile?->phone) }}" class="{{ $field }}">
                <span class="mt-1 block text-xs text-gray-500">Permanece privado por ahora.</span>
            </label>
            <label class="block text-sm font-medium text-gray-700">Foto de perfil
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="{{ $field }}">
                <span class="mt-1 block text-xs text-gray-500">JPG, PNG o WEBP, máximo 3 MB.</span>
                <x-input-error class="mt-1" :messages="$errors->get('photo')" />
            </label>
        </div>

        @if ($coachProfile?->photo_path)
            <img src="{{ route('profile.coach.photo') }}" alt="Foto actual del coach" class="h-24 w-24 rounded-xl object-cover">
        @endif

        <fieldset class="border-t border-gray-200 pt-5">
            <legend class="text-sm font-semibold text-gray-900">Redes sociales</legend>
            <p class="mb-4 mt-1 text-sm text-gray-600">Agrega enlaces completos a tus perfiles. Se usarán en la ficha pública cuando sea aprobada.</p>
            <div class="grid gap-5 md:grid-cols-2">
                <label class="block text-sm font-medium text-gray-700">Facebook
                    <input type="url" name="facebook_url" maxlength="500" inputmode="url" placeholder="https://www.facebook.com/tu-perfil" value="{{ old('facebook_url', $coachProfile?->facebook_url) }}" class="{{ $field }}">
                    <x-input-error class="mt-1" :messages="$errors->get('facebook_url')" />
                </label>
                <label class="block text-sm font-medium text-gray-700">Instagram
                    <input type="url" name="instagram_url" maxlength="500" inputmode="url" placeholder="https://www.instagram.com/tu-perfil" value="{{ old('instagram_url', $coachProfile?->instagram_url) }}" class="{{ $field }}">
                    <x-input-error class="mt-1" :messages="$errors->get('instagram_url')" />
                </label>
                <label class="block text-sm font-medium text-gray-700 md:col-span-2">Canal de YouTube
                    <input type="url" name="youtube_url" maxlength="500" inputmode="url" placeholder="https://www.youtube.com/@tu-canal" value="{{ old('youtube_url', $coachProfile?->youtube_url) }}" class="{{ $field }}">
                    <x-input-error class="mt-1" :messages="$errors->get('youtube_url')" />
                </label>
            </div>
        </fieldset>

        <label class="block text-sm font-medium text-gray-700">WhatsApp para contacto público
            <input type="tel" name="whatsapp_phone" maxlength="20" placeholder="+523312345678" value="{{ old('whatsapp_phone', $coachProfile?->whatsapp_phone) }}" class="{{ $field }}">
            <span class="mt-1 block text-xs text-gray-500">Opcional. Se mostrará en el catálogo solo cuando tu ficha sea aprobada. Usa código de país y solo números, por ejemplo +523312345678.</span>
            <x-input-error class="mt-1" :messages="$errors->get('whatsapp_phone')" />
        </label>

        <label class="flex items-start gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700">
            <input type="hidden" name="wants_directory_listing" value="0">
            <input type="checkbox" name="wants_directory_listing" value="1" @checked(old('wants_directory_listing', $coachProfile?->wants_directory_listing ?? false)) class="mt-0.5 rounded border-gray-300 text-indigo-600">
            <span>Quiero que mi perfil se considere para el catálogo cuando esté disponible.</span>
        </label>

        <div class="flex items-center gap-4">
            <x-primary-button>Guardar perfil profesional</x-primary-button>
            @if (session('status') === 'coach-profile-updated')
                <p class="text-sm text-green-700" role="status">Perfil profesional guardado.</p>
            @endif
        </div>
    </form>
</section>
