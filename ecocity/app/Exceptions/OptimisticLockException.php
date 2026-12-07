<?php

namespace App\Exceptions;

use Illuminate\Http\Request;

/** Оптимистическая блокировка: запись изменена после открытия формы. Форма показывается повторно с введёнными значениями. */
class OptimisticLockException extends BusinessRuleException
{
    public function __construct(public int $currentVersion)
    {
        parent::__construct(trans('ecocity.optimistic_lock'));
    }

    public function render(Request $request)
    {
        // версия в форме обновляется: сохранение после ознакомления с сообщением — осознанное решение
        return redirect()->back()
            ->withInput(array_merge($request->except(['image', '_token', '_method']), ['version' => $this->currentVersion]))
            ->with('error', $this->getMessage());
    }
}
