<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Shops used to start with a "Manager" and a "Staff" role. Now an owner makes their own.
// Only ones nobody has and nobody changed are removed.
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('users') || !Schema::hasTable('role_permission')) {
            return;
        }
        $rows = DB::table('roles')->whereNotNull('tenant_id')->whereNull('creator')->whereColumn('created_at', 'updated_at')
            ->where(fn ($q) => $q->where(['name' => 'Manager', 'serial_no' => 2])->orWhere(fn ($q) => $q->where(['name' => 'Staff', 'serial_no' => 3])))
            ->whereNotIn('id', DB::table('users')->whereNotNull('role_id')->select('role_id'))->get(['id', 'tenant_id']);
        $ids = $rows->pluck('id');
        DB::table('role_permission')->whereIn('role_id', $ids)->delete();
        DB::table('roles')->whereIn('id', $ids)->delete();
        $rows->pluck('tenant_id')->unique()->each(fn ($id) => \App\Support\ShopCache::bump((int) $id));
    }

    public function down(): void
    {
    }
};
