<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    /** exists-rule that only accepts rows owned by the signed-in user. */
    protected function owned(Request $request, string $table): Exists
    {
        return Rule::exists($table, 'id')->where('user_id', $request->user()->id);
    }
}
