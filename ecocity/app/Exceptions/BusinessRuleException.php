<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

/** Операция запрещена бизнес-правилами: ничего не меняем, показываем причину. */
class BusinessRuleException extends Exception
{
    public function render(Request $request)
    {
        return redirect()->back()->withInput()->with('error', $this->getMessage());
    }
}
