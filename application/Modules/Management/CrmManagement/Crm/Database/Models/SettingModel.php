<?php

namespace Modules\Management\CrmManagement\Crm\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;

/** One row per shop: when a call is planned by itself, and ready WhatsApp texts */
class SettingModel extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'crm_settings';
    protected $guarded = [];
    protected $casts = ['rules' => 'array', 'texts' => 'array'];
}
