@php
    if ($publication->withdrawn_at) {
        $statusLabel = 'Retirada';
        $statusClass = 'bg-slate-100 text-slate-600';
    } elseif (in_array($publication->id, $unavailablePublicationIds, true)) {
        $statusLabel = 'Ejercicio despublicado';
        $statusClass = 'bg-amber-100 text-amber-800';
    } elseif ($date === $today) {
        $statusLabel = 'Visible hoy';
        $statusClass = 'bg-emerald-100 text-emerald-800';
    } elseif ($date > $today) {
        $statusLabel = 'Programada';
        $statusClass = 'bg-indigo-100 text-indigo-800';
    } else {
        $statusLabel = 'Publicada';
        $statusClass = 'bg-emerald-100 text-emerald-800';
    }
@endphp
<span class="inline-flex rounded px-1.5 py-1 text-xs font-medium leading-none {{ $statusClass }}">{{ $statusLabel }}</span>
