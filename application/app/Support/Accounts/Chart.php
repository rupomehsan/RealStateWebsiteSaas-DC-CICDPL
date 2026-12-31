<?php

namespace App\Support\Accounts;

use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;

/** The accounts every shop starts with. Their names are translated by the panel (plugins/i18n/phrases.js). */
final class Chart
{
    /** key => [code, name, type] */
    public const ACCOUNTS = [
        'cash'            => ['1010', 'Cash in hand', 'asset'],
        'bkash'           => ['1020', 'bKash', 'asset'],
        'nagad'           => ['1030', 'Nagad', 'asset'],
        'rocket'          => ['1040', 'Rocket', 'asset'],
        'bank'            => ['1050', 'Bank', 'asset'],
        'customer_due'    => ['1110', 'Accounts receivable', 'asset'],
        'courier_due'     => ['1120', 'Courier receivable', 'asset'],
        'stock'           => ['1200', 'Inventory', 'asset'],
        'decoration'      => ['1500', 'Decoration and furniture', 'asset'],
        'supplier_due'    => ['2010', 'Accounts payable', 'liability'],
        'loan'            => ['2100', 'Loans payable', 'liability'],
        'vat'             => ['2200', 'VAT payable', 'liability'],
        'capital'         => ['3010', "Owner's capital", 'equity'],
        'drawings'        => ['3020', "Owner's drawings", 'equity'],
        'sales'           => ['4010', 'Sales', 'income'],
        'delivery_income' => ['4020', 'Delivery income', 'income'],
        'discount'        => ['4100', 'Sales discount', 'income'],
        'sales_returns'   => ['4110', 'Sales returns', 'income'],
        'other_income'    => ['4900', 'Other income', 'income'],
        'cogs'            => ['5010', 'Cost of goods sold', 'expense'],
        'purchase_extra'  => ['5020', 'Carriage inward', 'expense'],
        'purchase_discount' => ['5030', 'Purchase discount', 'expense'],
        'rent'            => ['6010', 'Shop rent', 'expense'],
        'staff'           => ['6020', 'Staff salary', 'expense'],
        'power'           => ['6030', 'Electricity', 'expense'],
        'net'             => ['6040', 'Internet', 'expense'],
        'ads'             => ['6050', 'Advertising', 'expense'],
        'packaging'       => ['6060', 'Packaging', 'expense'],
        'transport'       => ['6070', 'Transport', 'expense'],
        'owner_salary'    => ['6080', "Owner's salary", 'expense'],
        'other_cost'      => ['6900', 'Other expenses', 'expense'],
        'courier_charge'  => ['7010', 'Courier charge', 'expense'],
        'return_charge'   => ['7020', 'Charge for returned parcels', 'expense'],
        'damage'          => ['7030', 'Damaged goods', 'expense'],
        'stock_loss'      => ['7040', 'Stock loss and adjustment', 'expense'],
        'cash_short'      => ['7050', 'Cash short or over', 'expense'],
        'bad_debt'        => ['7060', 'Bad debts', 'expense'],
        'wear'            => ['7070', 'Depreciation', 'expense'],
    ];
    public const MONEY = ['cash', 'bkash', 'nagad', 'rocket', 'bank'];
    /** The heads a person can write a cost under; the others are filled by the system */
    public const COST_FROM = '6000';
    public const COST_TO   = '6999';

    /** @return array<string, int> key => id, made the first time */
    public static function ids(): array
    {
        $have = Account::whereNotNull('key')->pluck('id', 'key')->all();
        foreach (array_diff_key(self::ACCOUNTS, $have) as $key => [$code, $name, $type]) {
            $have[$key] = Account::create(['key' => $key, 'code' => $code, 'name' => $name, 'type' => $type, 'is_money' => in_array($key, self::MONEY, true)])->id;
        }

        return $have;
    }

    /** An account added by the shop gets the next free number of its kind */
    public static function add(string $name, string $kind): Account
    {
        [$from, $type] = match ($kind) { 'money' => [1051, 'asset'], 'cost' => [6100, 'expense'], 'asset' => [1510, 'asset'], 'liability' => [2110, 'liability'], 'income' => [4910, 'income'] };
        $to   = ['money' => 1099, 'cost' => 6899, 'asset' => 1999, 'liability' => 2199, 'income' => 4999][$kind];
        $used = Account::whereBetween('code', [(string) $from, (string) $to])->pluck('code')->map(fn ($c) => (int) $c)->all();
        for ($code = $from; in_array($code, $used, true); $code++);
        abort_if($code > $to, 422, 'There are too many accounts of this kind.');

        return Account::create(['code' => (string) $code, 'name' => $name, 'type' => $type, 'is_money' => $kind === 'money']);
    }
}
