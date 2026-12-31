<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** No shop shows a "Powered by" line any more, so plans have no option to take it away. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('plans')->whereNotNull('limits')->get(['id', 'limits']) as $plan) {
            $limits = json_decode($plan->limits, true) ?: [];
            unset($limits['remove_branding']);
            DB::table('plans')->where('id', $plan->id)->update(['limits' => json_encode($limits)]);
        }
    }

    public function down(): void
    {
        // Nothing to bring back: no code reads this option
    }
};
