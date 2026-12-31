<?php

use App\Support\ShopCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New shops used to start with invented phone, WhatsApp and e-mail addresses, and a customer's order could go there.
 * Only those exact examples are cleared; a phone number that was one becomes the owner's.
 */
return new class extends Migration
{
    private const EXAMPLES = [
        'phone_number'  => ['1234567789', '123454566767'],
        'phone_numbers' => ['1234567789', '123454566767'],
        'whatsapp'      => ['12342354345'],
        'emails'        => ['support@gmail.com'],
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('con_setting_title', 'tenant_id') || !Schema::hasTable('tenants')) {
            return;                                // a new installation: nothing to clear yet
        }

        foreach (self::EXAMPLES as $title => $values) {
            $rows = DB::table('con_setting_title_values as v')->join('con_setting_title as t', 't.id', '=', 'v.setting_title_id')
                ->where('t.title', $title)->whereIn('v.value', $values)->get(['v.id', 't.tenant_id']);

            foreach ($rows as $row) {
                $new = $title === 'phone_number' ? DB::table('tenants')->where('id', $row->tenant_id)->value('owner_phone') : null;
                DB::table('con_setting_title_values')->where('id', $row->id)->update(['value' => $new ?? '']);
                ShopCache::bump($row->tenant_id);
            }
        }
    }

    public function down(): void
    {
        // examples are not worth bringing back
    }
};
