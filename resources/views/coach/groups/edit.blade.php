<x-app-layout>
    <div id="group-members-editor" class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">Editar grupo: {{ $group->name }}</h1>
            <a href="{{ route('coach.groups.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Volver a grupos</a>
        </div>

        @if(session('success'))
            <div class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('coach.groups.update', $group) }}" class="rounded-xl bg-white p-6 shadow-sm space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
                <input id="name" name="name" required maxlength="120" value="{{ old('name', $group->name) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
                <textarea id="description" name="description" maxlength="500" rows="3" class="w-full rounded-lg border-gray-300">{{ old('description', $group->description) }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $group->is_active)) class="rounded border-gray-300 text-indigo-600">
                Grupo activo
            </label>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Guardar cambios</button>
        </form>

        <div id="member-feedback" role="status" aria-live="polite" class="hidden rounded-lg p-3 text-sm"></div>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold mb-4">Participantes (<span id="assigned-count">{{ $group->clients->count() }}</span>)</h2>
            <div id="assigned-clients">
            @forelse($group->clients as $client)
                <div class="flex items-center justify-between gap-3 border-t py-3" data-member-row data-edit-url="{{ route('coach.clients.edit', $client) }}" data-add-url="{{ route('coach.groups.clients.store', $group) }}" data-remove-url="{{ route('coach.groups.clients.destroy', [$group, $client]) }}">
                    <a data-member-name href="{{ route('coach.clients.edit', $client) }}" class="text-indigo-700 hover:underline">{{ $client->full_name }}</a>
                    <form data-member-form method="POST" action="{{ route('coach.groups.clients.destroy', [$group, $client]) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="client_ids[]" value="{{ $client->id }}" disabled>
                        <button type="submit" class="text-sm text-red-600 hover:text-red-800">Quitar</button>
                    </form>
                </div>
            @empty
                <p data-empty class="text-sm text-gray-500">Este grupo no tiene participantes.</p>
            @endforelse
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold mb-4">Agregar participantes</h2>
            <div id="available-clients">
            @forelse($availableClients as $client)
                <div class="flex items-center justify-between gap-3 border-t py-3" data-member-row data-edit-url="{{ route('coach.clients.edit', $client) }}" data-add-url="{{ route('coach.groups.clients.store', $group) }}" data-remove-url="{{ route('coach.groups.clients.destroy', [$group, $client]) }}">
                    <span data-member-name>{{ $client->full_name }}</span>
                    <form data-member-form method="POST" action="{{ route('coach.groups.clients.store', $group) }}">
                        @csrf
                        <input type="hidden" name="client_ids[]" value="{{ $client->id }}">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700">Agregar</button>
                    </form>
                </div>
            @empty
                <p data-empty class="text-sm text-gray-500">Todos tus atletas ya pertenecen a este grupo.</p>
            @endforelse
            </div>
        </section>
    </div>
    @push('scripts')
        <script>
            (() => {
                const editor = document.getElementById('group-members-editor');
                const assigned = document.getElementById('assigned-clients');
                const available = document.getElementById('available-clients');
                const feedback = document.getElementById('member-feedback');
                const count = document.getElementById('assigned-count');

                function showFeedback(message, error = false) {
                    feedback.textContent = message;
                    feedback.className = `rounded-lg p-3 text-sm ${error ? 'bg-red-50 text-red-800' : 'bg-green-50 text-green-800'}`;
                }

                function updateEmpty(container, message) {
                    let empty = container.querySelector('[data-empty]');
                    const hasMembers = container.querySelector('[data-member-row]') !== null;
                    if (hasMembers) {
                        empty?.remove();
                    } else if (!empty) {
                        empty = document.createElement('p');
                        empty.dataset.empty = '';
                        empty.className = 'text-sm text-gray-500';
                        empty.textContent = message;
                        container.appendChild(empty);
                    }
                }

                function moveRow(row, toAssigned) {
                    const form = row.querySelector('[data-member-form]');
                    const method = form.querySelector('input[name="_method"]');
                    const clientId = form.querySelector('input[name="client_ids[]"]');
                    const button = form.querySelector('button');
                    const name = row.querySelector('[data-member-name]');
                    const newName = document.createElement(toAssigned ? 'a' : 'span');
                    newName.dataset.memberName = '';
                    newName.textContent = name.textContent;

                    if (toAssigned) {
                        newName.href = row.dataset.editUrl;
                        newName.className = 'text-indigo-700 hover:underline';
                        method?.remove();
                        clientId.disabled = true;
                        form.action = row.dataset.removeUrl;
                        form.insertAdjacentHTML('afterbegin', '<input type="hidden" name="_method" value="DELETE">');
                        button.textContent = 'Quitar';
                        button.className = 'text-sm text-red-600 hover:text-red-800';
                        assigned.appendChild(row);
                    } else {
                        clientId.disabled = false;
                        method?.remove();
                        form.action = row.dataset.addUrl;
                        button.textContent = 'Agregar';
                        button.className = 'rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700';
                        available.appendChild(row);
                    }
                    name.replaceWith(newName);
                    count.textContent = assigned.querySelectorAll('[data-member-row]').length;
                    updateEmpty(assigned, 'Este grupo no tiene participantes.');
                    updateEmpty(available, 'Todos tus atletas ya pertenecen a este grupo.');
                }

                editor.addEventListener('submit', async (event) => {
                    const form = event.target.closest('[data-member-form]');
                    if (!form) return;
                    event.preventDefault();

                    const button = form.querySelector('button');
                    if (button.disabled) return;
                    const row = form.closest('[data-member-row]');
                    const toAssigned = row.parentElement === available;
                    button.disabled = true;
                    feedback.classList.add('hidden');

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || 'No se pudo actualizar el grupo.');
                        moveRow(row, toAssigned);
                        showFeedback(result.message || 'Participantes actualizados.');
                    } catch (error) {
                        showFeedback(error.message || 'No se pudo actualizar el grupo.', true);
                    } finally {
                        button.disabled = false;
                    }
                });
            })();
        </script>
    @endpush
</x-app-layout>
