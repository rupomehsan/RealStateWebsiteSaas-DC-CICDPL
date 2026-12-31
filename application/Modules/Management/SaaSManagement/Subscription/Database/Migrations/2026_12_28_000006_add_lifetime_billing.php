<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lifetime: paid once, no end date, never billed again. A plan without a lifetime price does not sell it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', fn (Blueprint $table) => $table->decimal('price_lifetime', 10, 2)->nullable()->after('price_yearly'));

        foreach (['subscriptions', 'invoices'] as $table) {
            DB::statement("ALTER TABLE {$table} MODIFY billing_cycle ENUM('monthly','yearly','lifetime') NOT NULL DEFAULT 'monthly'");
        }
    }

    public function down(): void
    {
        foreach (['subscriptions', 'invoices'] as $table) {
            if (DB::table($table)->where('billing_cycle', 'lifetime')->exists()) {
                throw new RuntimeException("Some {$table} are lifetime: change them first.");
            }
            DB::statement("ALTER TABLE {$table} MODIFY billing_cycle ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly'");
        }
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('price_lifetime'));
    }
};
