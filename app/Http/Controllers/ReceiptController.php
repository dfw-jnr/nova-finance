<?php

namespace App\Http\Controllers;

use App\Services\ReceiptParser;
use App\Support\Money;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function show()
    {
        return view('receipts.scan');
    }

    /** Receives OCR text from the browser and returns the fields to pre-fill. */
    public function parse(Request $request, ReceiptParser $parser)
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:20000']]);
        $parsed = $parser->parse($data['text']);

        return response()->json([
            'merchant' => $parsed['merchant'],
            'date' => $parsed['date'],
            'total' => $parsed['total'] !== null ? Money::input($parsed['total']) : null,
            'create_url' => route('transactions.create', array_filter([
                'type' => 'expense',
                'description' => $parsed['merchant'],
                'date' => $parsed['date'],
                'amount' => $parsed['total'] !== null ? Money::input($parsed['total']) : null,
            ])),
        ]);
    }
}
