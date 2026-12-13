@extends('layouts.app')
@section('title', 'Categories')
@section('content')
<form class="card filters" method="POST" action="{{ route('categories.store') }}">
    @csrf
    <input name="name" placeholder="New category" maxlength="60" required>
    <select name="type"><option value="expense">Expense</option><option value="income">Income</option></select>
    <input type="color" name="color" value="#6366f1" aria-label="Colour">
    <button class="btn primary">Add</button>
</form>
<section class="card">
<div class="table-wrap"><table class="table">
    <thead><tr><th>Name</th><th>Type</th><th>Colour</th><th class="num">Transactions</th><th></th></tr></thead>
    <tbody>@foreach ($categories as $c)
        <tr>
            <td colspan="3">
                <form class="inline" method="POST" action="{{ route('categories.update', $c) }}">@csrf @method('PUT')
                    <input name="name" value="{{ $c->name }}" maxlength="60" required>
                    <select name="type"><option value="expense" @selected($c->type === 'expense')>Expense</option><option value="income" @selected($c->type === 'income')>Income</option></select>
                    <input type="color" name="color" value="{{ $c->color }}"><button class="link">Save</button></form>
            </td>
            <td class="num">{{ $c->transactions_count }}</td>
            <td class="row-actions"><form method="POST" action="{{ route('categories.destroy', $c) }}" onsubmit="return confirm('Delete this category? Its transactions become uncategorised.')">@csrf @method('DELETE')<button class="link neg">Delete</button></form></td>
        </tr>
    @endforeach</tbody>
</table></div>
</section>
@endsection
