<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// How the order was sent: courier = 'steadfast' or 'self' (the shop delivers it), empty = not sent yet
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'courier')) {
            return;
        }
        Schema::table('orders', function (Blueprint $t) {
            $t->string('courier', 20)->nullable()->index();
            $t->string('courier_consignment_id', 60)->nullable();
            $t->string('courier_tracking_code', 60)->nullable();
            $t->string('courier_status', 60)->nullable();
            $t->decimal('courier_cod', 12, 2)->nullable();
            $t->string('courier_person', 150)->nullable();
            $t->timestamp('courier_sent_at')->nullable();
            $t->timestamp('courier_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['courier', 'courier_consignment_id', 'courier_tracking_code', 'courier_status', 'courier_cod', 'courier_person', 'courier_sent_at', 'courier_checked_at']));
    }
};
