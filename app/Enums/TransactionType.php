<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return __(match ($this) {
            self::Income => 'Income',
            self::Expense => 'Expense',
        });
    }
}
