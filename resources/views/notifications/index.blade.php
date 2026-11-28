@extends('layouts.app')
@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('actions')<form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn alt" type="submit">Mark all as read</button></form>@endsection
@section('content')
<div class="card">
@if ($items->isEmpty())<div class="empty">You have no notifications.</div>@else
<div class="table-wrap"><table>
    @foreach ($items as $n)
    <tr style="{{ $n->read_at ? 'opacity:.65' : '' }}">
        <td style="width:90px"><span class="pill {{ ['delay' => 'me', 'exception' => 'hi', 'status' => 'lo'][$n->type] ?? 's-created' }}">{{ strtoupper($n->type) }}</span></td>
        <td><b>{{ $n->title }}</b>@if($n->message)<div class="sub">{{ \Illuminate\Support\Str::limit($n->message, 160) }}</div>@endif</td>
        <td class="sub" style="white-space:nowrap">{{ $n->created_at->diffForHumans() }}</td>
        <td>@unless($n->read_at)<form method="POST" action="{{ route('notifications.read', $n) }}">@csrf<button class="btn alt sm" type="submit">{{ $n->shipment_id ? 'Open' : 'Mark read' }}</button></form>@elseif($n->shipment_id)<a class="btn alt sm" href="{{ route('shipments.show', $n->shipment_id) }}">Open</a>@endunless</td>
    </tr>
    @endforeach
</table></div>{{ $items->links() }}@endif
</div>
@endsection
