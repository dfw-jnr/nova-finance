@extends('layouts.app')
@section('title', 'Scan a receipt')
@section('content')
<section class="card form">
    <p>Take a photo of a receipt. The text is read <b>on your device</b> (the image is never uploaded), then NOVA picks out the shop, date and total and fills in a new expense for you to check.</p>
    <label class="drop" id="drop">
        <input type="file" id="receipt" accept="image/*" capture="environment">
        <span id="drop-text">Tap to take a photo or choose an image</span>
    </label>
    <img id="preview" alt="" hidden>
    <div id="progress" class="muted" hidden></div>
    <div id="result" hidden>
        <div class="grid three">
            <div class="card kpi"><small>Shop</small><b id="r-merchant">-</b></div>
            <div class="card kpi"><small>Date</small><b id="r-date">-</b></div>
            <div class="card kpi"><small>Total</small><b id="r-total">-</b></div>
        </div>
        <div class="form-actions"><a class="btn primary" id="r-create" href="#">Create expense</a></div>
        <details><summary>Text found on the receipt</summary><pre id="r-text"></pre></details>
    </div>
</section>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js" defer></script>
<script src="/js/receipt.js" defer></script>
@endpush
