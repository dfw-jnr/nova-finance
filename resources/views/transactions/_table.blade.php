@if ($transactions->isEmpty())
    <p class="muted">No transactions yet.</p>
@else
<div class="table-wrap"><table class="table">
    <thead><tr><th>Date</th><th>Description</th><th>Category</th>@unless ($compact ?? false)<th>Account</th>@endunless<th class="num">Amount</th>@unless ($compact ?? false)<th></th>@endunless</tr></thead>
    <tbody>
    @foreach ($transactions as $t)
        <tr>
            <td class="nowrap">{{ $t->date->format('d M') }}</td>
            <td>{{ $t->description }} @if ($t->recurring_rule_id)<span class="tag">recurring</span>@endif @if ($t->isTransfer())<span class="tag">transfer</span>@endif @if ($t->import_hash)<span class="tag">imported</span>@endif</td>
            <td>@if ($t->category)<i class="dot" style="background: {{ $t->category->color }}"></i>{{ $t->category->name }}@else<span class="muted">-</span>@endif</td>
            @unless ($compact ?? false)<td>{{ $t->account->name }}</td>@endunless
            <td class="num {{ $t->signedAmount() < 0 ? 'neg' : 'pos' }}">@money($t->signedAmount())</td>
            @unless ($compact ?? false)
            <td class="row-actions">
                @unless ($t->isTransfer())<a href="{{ route('transactions.edit', $t) }}">Edit</a>@endunless
                <form method="POST" action="{{ route('transactions.destroy', $t) }}" onsubmit="return confirm('Delete this transaction?')">@csrf @method('DELETE')<button class="link neg">Delete</button></form>
            </td>
            @endunless
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
