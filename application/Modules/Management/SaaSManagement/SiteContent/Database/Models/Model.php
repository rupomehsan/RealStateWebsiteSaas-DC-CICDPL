<?php

namespace Modules\Management\SaaSManagement\SiteContent\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;

/** Central model (not tenant-scoped). Read it through App\Support\SiteContent, which caches it. */
class Model extends EloquentModel
{
    protected $table = 'site_contents';
    protected $guarded = [];
    protected $casts = ['value' => 'array'];
}
