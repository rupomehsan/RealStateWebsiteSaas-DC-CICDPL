<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What a customer wears and likes, calls planned by themselves, and the shop's own texts. (The name keeps it after order_zzzzz_crm_columns.) */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['size' => 60, 'height' => 60, 'likes' => 500] as $column => $length) {
            if (!Schema::hasColumn('customers', $column)) {
                Schema::table('customers', fn (Blueprint $t) => $t->string($column, $length)->nullable());
            }
        }
        if (!Schema::hasColumn('customer_next_contact_dates', 'source')) {
            Schema::table('customer_next_contact_dates', function (Blueprint $t) {
                $t->string('source', 60)->nullable();                // planned by itself for: order:12, away:7:2026-12-01
                $t->index(['tenant_id', 'source']);
            });
        }
        if (!Schema::hasTable('crm_settings')) {
            Schema::create('crm_settings', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id')->nullable()->unique();   // SaaS: owning shop, one row each
                $t->json('rules')->nullable();
                $t->json('texts')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_settings');
        Schema::table('customer_next_contact_dates', function (Blueprint $t) {
            $t->dropIndex(['tenant_id', 'source']);
            $t->dropColumn('source');
        });
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['size', 'height', 'likes']));
    }
};
