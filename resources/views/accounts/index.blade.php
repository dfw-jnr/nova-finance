@extends('layouts.app')
@section('title', 'Accounts')
@section('actions')<a class="btn primary" href="{{ route('accounts.create') }}">+ Add account</a>@endsection
@section('content')
<section class="card">
<div class="table-wrap"><table class="table">
    <thead><tr><th>Name</th><th>Type</th><th class="num">Balance</th><th></th></tr></thead>
    <tbody>@foreach ($accounts as $a)
        <tr @class(['muted' => $a->archived])>
            <td>{{ $a->name }} @if ($a->archived)<span class="tag">archived</span>@endif</td>
            <td>{{ \App\Models\Account::TYPES[$a->type] }}</td>
            <td class="num">@money($a->balance())</td>
            <td class="row-actions"><a href="{{ route('transactions.index', ['account' => $a->id]) }}">Activity</a><a href="{{ route('accounts.edit', $a) }}">Edit</a>
                <form method="POST" action="{{ route('accounts.destroy', $a) }}" onsubmit="return confirm('Delete this account?')">@csrf @method('DELETE')<button class="link neg">Delete</button></form></td>
        </tr>
    @endforeach</tbody>
</table></div>
</section>
@endsection
