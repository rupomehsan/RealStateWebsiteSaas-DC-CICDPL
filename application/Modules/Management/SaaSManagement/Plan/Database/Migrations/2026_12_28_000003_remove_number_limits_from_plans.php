<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Plans no longer limit products, orders, admin users or storage: only the on/off features stay in "limits". */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('plans')->whereNotNull('limits')->get(['id', 'limits']) as $plan) {
            $limits = array_diff_key(json_decode($plan->limits, true) ?: [], array_flip(['max_products', 'max_orders_per_month', 'max_staff', 'storage_mb']));
            DB::table('plans')->where('id', $plan->id)->update(['limits' => json_encode($limits)]);
        }
    }

    public function down(): void
    {
        // The old numbers are not kept: a missing number always meant "unlimited"
    }
};
