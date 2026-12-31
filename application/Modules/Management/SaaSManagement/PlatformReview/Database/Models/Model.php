<?php

namespace Modules\Management\SaaSManagement\PlatformReview\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;

/** Central model (not tenant-scoped): a shop owner's review of the platform. */
class Model extends EloquentModel
{
    protected $table = 'platform_reviews';
    protected $guarded = [];
    protected $casts = ['text' => 'array', 'is_published' => 'boolean', 'rating' => 'integer'];

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /** Published reviews of one package, with those written for every package */
    public function scopeForPlan($q, int $planId)
    {
        return $q->where('is_published', true)
            ->where(fn ($q) => $q->where('plan_id', $planId)->orWhereNull('plan_id'))
            ->orderBy('sort_order')->orderByDesc('id');
    }
}
