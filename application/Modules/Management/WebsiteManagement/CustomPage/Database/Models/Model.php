<?php

namespace Modules\Management\WebsiteManagement\CustomPage\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Model extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    use HasFactory, SoftDeletes;

    protected $table = "custom_pages";
    protected $guarded = [];

    protected static function booted()
    {
        static::created(function ($data) {
            // The address of the page in the shop: /page/return-policy ("faq", "about", "terms" … are pages of their own)
            $base = trim(substr(Str::slug((string) $data->page_title), 0, 40), '-') ?: 'page';
            $slug = $base;
            for ($n = 2; in_array($slug, ['faq', ...\Modules\Controllers\Frontend\BusinessController::INFO_PAGES], true) || static::withTrashed()->where('slug', $slug)->whereKeyNot($data->id)->exists(); $n++) {
                $slug = "$base-$n";
            }
            $data->slug = $slug;
            if (auth()->check()) {
                $data->creator = auth()->user()->id ?? null;
            }
            $data->save();
        });
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeInactive($q)
    {
        return $q->where('status', 'inactive');
    }

}