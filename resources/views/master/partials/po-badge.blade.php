@php
$labels = \App\Models\PurchaseOrder::STATUS_LABEL;
$label = $labels[$status] ?? ucfirst($status);

$classes = [
'draft' => 'b-gray',
'ordered' => 'b-blue',
'shipping' => 'b-orange',
'partial' => 'b-yellow',
'received' => 'b-green',
'cancelled' => 'b-red',
];

$class = $classes[$status] ?? 'b-gray';
@endphp

<span class="badge {{ $class }}">
    {{ $label }}
</span>