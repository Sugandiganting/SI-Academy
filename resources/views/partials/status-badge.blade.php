@php $colors = $colors ?? \App\Models\Invoice::STATUS_COLORS; @endphp
<span class="badge text-bg-{{ $colors[$status] ?? 'secondary' }} badge-soft">{{ $label ?? $status }}</span>
