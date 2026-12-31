<?php

namespace Modules\Management\EstateManagement\Property\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Model extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    use \App\Support\BumpsShopCache;           // the website and the lists are cached
    use HasFactory, SoftDeletes;

    protected $table = "properties";
    protected $guarded = [];

    protected static function booted()
    {
        static::created(function ($data) {
            $random_no = random_int(100, 999) . $data->id . random_int(100, 999);
            $slug = $data->title ?? $data->name ?? 'item';
            $slug = $slug . " " . $random_no;
            $data->slug = Str::slug($slug);
            if (strlen($data->slug) > 50) {
                $data->slug = substr($data->slug, strlen($data->slug) - 50, strlen($data->slug));
            }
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

    public function propertyTypeId()
    {
        return $this->belongsTo(\Modules\Management\EstateManagement\PropertyType\Database\Models\Model::class, 'property_type_id');
    }
    public function projectId()
    {
        return $this->belongsTo(\Modules\Management\EstateManagement\Project\Database\Models\Model::class, 'project_id');
    }
    public function agentId()
    {
        return $this->belongsTo(\Modules\Management\EstateManagement\Agent\Database\Models\Model::class, 'agent_id');
    }
}