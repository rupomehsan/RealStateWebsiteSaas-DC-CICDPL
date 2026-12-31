<?php

use App\Support\Accounts\Books;
use App\Support\Accounts\Chart;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Every entry gets a voucher number of its own series per shop (PV-1, RV-1 …), and the ready-made accounts their usual names */
return new class extends Migration
{
    private const RENAMED = [
        'customer_due' => 'Customers owe you', 'courier_due' => 'Courier owes you', 'stock' => 'Goods in stock', 'supplier_due' => 'You owe suppliers', 'loan' => 'Loans', 'vat' => 'VAT to pay',
        'capital' => "Owner's money", 'drawings' => 'Taken by the owner', 'delivery_income' => 'Delivery charge from customers', 'discount' => 'Discount given', 'sales_returns' => 'Returned by customers',
        'cogs' => 'Buying price of sold goods', 'purchase_extra' => 'Transport of bought goods', 'purchase_discount' => 'Discount from suppliers', 'other_cost' => 'Other costs',
        'stock_loss' => 'Lost goods and stock corrections', 'bad_debt' => 'Dues that were not paid', 'wear' => 'Wear of decoration',
    ];

    public function up(): void
    {
        if (Schema::hasColumn('ledger_entries', 'series')) {
            return;
        }
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->string('series', 4)->nullable()->after('kind');
            $table->unsignedInteger('number')->nullable()->after('series');
            $table->unique(['tenant_id', 'series', 'number']);
        });
        $last = [];
        foreach (DB::table('ledger_entries')->orderBy('id')->get(['id', 'tenant_id', 'kind']) as $entry) {
            $series = Books::series((string) $entry->kind);
            $number = $last["$entry->tenant_id|$series"] = ($last["$entry->tenant_id|$series"] ?? 0) + 1;
            DB::table('ledger_entries')->where('id', $entry->id)->update(['series' => $series, 'number' => $number]);
        }
        // only where the shop did not choose a name itself
        foreach (self::RENAMED as $key => $old) {
            DB::table('ledger_accounts')->where('key', $key)->where('name', $old)->update(['name' => Chart::ACCOUNTS[$key][1]]);
            DB::table('monthly_costs')->where('name', $old)->update(['name' => Chart::ACCOUNTS[$key][1]]);
        }
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'series', 'number']);
            $table->dropColumn(['series', 'number']);
        });
    }
};
