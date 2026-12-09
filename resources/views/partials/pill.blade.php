
@php
    $v = $v instanceof \BackedEnum ? $v->value : $v;

    $cls = [
        'LOW' => 'lo',
        'MEDIUM' => 'me',
        'HIGH' => 'hi',
    ][$v] ?? 's-' . strtolower($v ?? '');

    $labels = [
        'LOW' => ['Rendah', 'LOW'],
        'MEDIUM' => ['Sedang', 'MEDIUM'],
        'HIGH' => ['Tinggi', 'HIGH'],
        'SEA' => ['Laut', 'Sea'],
        'AIR' => ['Udara', 'Air'],
        'LAND' => ['Darat', 'Land'],
        'OPEN' => ['Terbuka', 'OPEN'],
        'INVESTIGATING' => ['Sedang Diselidiki', 'INVESTIGATING'],
        'RESOLVED' => ['Selesai', 'RESOLVED'],
        'CREATED' => ['Dibuat', 'CREATED'],
        'BOOKED' => ['Dipesan', 'BOOKED'],
        'PICKED_UP' => ['Diambil', 'PICKED UP'],
        'IN_TRANSIT' => ['Dalam Perjalanan', 'IN TRANSIT'],
        'DELIVERED' => ['Terkirim', 'DELIVERED'],
    ];

    $label = $labels[$v] ?? [str_replace('_', ' ', $v ?? ''), str_replace('_', ' ', $v ?? '')];
@endphp

@if ($v)
    <span class="pill {{ $cls }}" data-pill-id="{{ $label[0] }}" data-pill-en="{{ $label[1] }}">{{ app()->getLocale() === 'id' ? $label[0] : $label[1] }}</span>
@else
    <span class="sub">—</span>
@endif
