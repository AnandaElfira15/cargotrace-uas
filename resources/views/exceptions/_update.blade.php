@if ($ex->status->value !== 'RESOLVED' && auth()->user()->isStaff())
<details>
    <summary>Update</summary>
    <form method="POST" action="{{ route('exceptions.update', $ex) }}" style="display:grid;gap:6px;margin-top:6px;min-width:200px">
        @csrf @method('PATCH')
        <select name="status">@foreach ($ex->status->allowedTransitions() as $s)<option value="{{ $s->value }}">{{ $s->value }}</option>@endforeach</select>
        <input name="resolution_note" placeholder="Resolution note (optional)">
        <button class="btn sm" type="submit">Save</button>
    </form>
</details>
@endif
