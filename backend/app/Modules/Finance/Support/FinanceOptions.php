<?php

namespace App\Modules\Finance\Support;

final class FinanceOptions
{
    /**
     * @var list<string>
     */
    public const INCOME_TYPES = [
        'salary',
        'freelance',
        'business',
        'investment',
        'passive',
        'other',
    ];

    /**
     * @var list<string>
     */
    public const INCOME_FREQUENCIES = [
        'weekly',
        'biweekly',
        'semimonthly',
        'monthly',
        'quarterly',
        'yearly',
        'one_time',
    ];

    /**
     * @var list<string>
     */
    public const PAYMENT_METHODS = [
        'direct_deposit',
        'bank_transfer',
        'cash',
        'card',
        'ewallet',
        'check',
        'other',
    ];

    /**
     * @var list<string>
     */
    public const EXPENSE_CATEGORIES = [
        'housing',
        'food',
        'transport',
        'utilities',
        'health',
        'entertainment',
        'shopping',
        'education',
        'savings',
        'other',
    ];
}
