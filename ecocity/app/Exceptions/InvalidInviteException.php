<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

/** Недействительный, просроченный, отозванный или исчерпанный токен — одно сообщение и код 404 (без раскрытия причины). */
class InvalidInviteException extends Exception
{
    public function render(Request $request)
    {
        return response()->view('invite.invalid', ['message' => trans('ecocity.invite_invalid')], 404);
    }
}
