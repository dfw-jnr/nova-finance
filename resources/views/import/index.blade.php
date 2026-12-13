@extends('layouts.app')
@section('title', 'Import from CSV')
@section('content')
<form class="card form" method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data">
    @csrf
    <p>Upload a CSV export from your bank. NOVA looks for <code>date</code>, <code>description</code> and either an <code>amount</code> column (negative means spending) or separate <code>debit</code>/<code>credit</code> columns. You'll see a preview with duplicates flagged before anything is saved.</p>
    <label>Into account <select name="account_id">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
    <label>CSV file <input type="file" name="file" accept=".csv,text/csv" required></label>
    <div class="form-actions"><button class="btn primary">Preview import</button></div>
    <details><summary>Example file</summary><pre>date,description,amount
2026-12-01,Salary December,2500.00
2026-12-02,Lidl Mosta,-43.27
2026-12-03,Netflix,-12.99</pre></details>
</form>
@endsection
