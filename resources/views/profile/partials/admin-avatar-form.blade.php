<section>
    <h2 class="text-lg font-semibold text-gray-900">Foto de perfil</h2>
    <p class="mt-1 text-sm text-gray-600">Esta foto aparece junto a tu nombre en el panel Master.</p>

    <div class="mt-5 flex items-center gap-4">
        @if ($user->avatar_path)
            <img src="{{ route('profile.avatar') }}" alt="Foto actual de perfil" class="h-20 w-20 rounded-full border border-gray-200 object-cover">
        @else
            <span class="inline-flex h-20 w-20 items-center justify-center rounded-full bg-indigo-100 text-2xl font-bold text-indigo-700" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) ?: '?' }}</span>
        @endif
        <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <label class="block text-sm font-medium text-gray-700">Seleccionar foto
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm">
            </label>
            <p class="text-xs text-gray-500">JPG, PNG o WEBP, máximo 3 MB.</p>
            <x-input-error :messages="$errors->get('avatar')" />
            <x-primary-button>Guardar foto</x-primary-button>
        </form>
    </div>
    @if (session('status') === 'avatar-updated')
        <p class="mt-3 text-sm text-green-700" role="status">Foto actualizada.</p>
    @endif
</section>
