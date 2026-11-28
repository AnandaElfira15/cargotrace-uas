@php($v = $v instanceof \BackedEnum ? $v->value : $v)
@if ($v)
@php($cls = ['LOW'=>'lo','MEDIUM'=>'me','HIGH'=>'hi'][$v] ?? 's-'.strtolower($v))
@php($label = ['SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land'][$v] ?? str_replace('_', ' ', $v))
<span class="pill {{ $cls }}">{{ $label }}</span>
@else
<span class="sub">—</span>
@endif
