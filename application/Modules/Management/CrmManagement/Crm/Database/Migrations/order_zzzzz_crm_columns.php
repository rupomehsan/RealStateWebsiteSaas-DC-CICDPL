<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One customer per phone number, with their orders, calls and messages (App\Support\Crm). No date in the name: it must run after the undated create_… files. */
return new class extends Migration
{
    public function up(): void
    {
        $add = function (string $table, string $column, Closure $make) {
            if (!Schema::hasColumn($table, $column)) {
                Schema::table($table, $make);
            }
        };
        $add('customers', 'phone_key', function (Blueprint $t) {
            $t->string('phone_key', 20)->nullable();                 // 01712345678, however the number was typed
            $t->index(['tenant_id', 'phone_key']);
        });
        $add('orders', 'customer_id', function (Blueprint $t) {
            $t->unsignedBigInteger('customer_id')->nullable();       // null = not looked at yet, 0 = no usable phone number
            $t->index(['tenant_id', 'customer_id']);
        });
        $add('customer_next_contact_dates', 'note', fn (Blueprint $t) => $t->string('note', 500)->nullable());
        $add('customer_next_contact_dates', 'reminded_at', fn (Blueprint $t) => $t->timestamp('reminded_at')->nullable());
        $add('contact_requests', 'topic', fn (Blueprint $t) => $t->string('topic', 20)->nullable());
        $add('contact_requests', 'admin_note', fn (Blueprint $t) => $t->string('admin_note', 1000)->nullable());
        $add('contact_requests', 'customer_id', fn (Blueprint $t) => $t->unsignedBigInteger('customer_id')->nullable()->index());
        DB::statement("ALTER TABLE contact_requests MODIFY serve_status ENUM('not_served','in_progress','served') NULL");
    }

    public function down(): void
    {
        DB::table('contact_requests')->where('serve_status', 'in_progress')->update(['serve_status' => 'not_served']);
        DB::statement("ALTER TABLE contact_requests MODIFY serve_status ENUM('not_served','served') NULL");
        Schema::table('contact_requests', fn (Blueprint $t) => $t->dropColumn(['topic', 'admin_note', 'customer_id']));
        Schema::table('customer_next_contact_dates', fn (Blueprint $t) => $t->dropColumn(['note', 'reminded_at']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['tenant_id', 'customer_id']);
            $t->dropColumn('customer_id');
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->dropIndex(['tenant_id', 'phone_key']);
            $t->dropColumn('phone_key');
        });
    }
};
