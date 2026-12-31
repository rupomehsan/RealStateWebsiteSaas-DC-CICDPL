<?php

namespace Modules\Management\UserManagement\User\Database\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class Model extends Authenticatable
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    use \App\Support\BumpsShopCache;      // a change here drops the shop's read cache


    use HasApiTokens, HasFactory, Notifiable;

    use SoftDeletes;

    protected $table = "users";
    protected $guarded = [];
    protected $hidden = ['password'];




    public static $roleModel = \Modules\Management\UserManagement\Role\Database\Models\Model::class;
    static $UserAddressModel = \Modules\Management\UserManagement\User\Database\Models\UserAddressModel::class;
    static $UserLogModel = \Modules\Management\UserManagement\User\Database\Models\UserLogModel::class;
    static $UserSocialLinkModel = \Modules\Management\UserManagement\User\Database\Models\UserSocialLinkModel::class;

    protected static function booted()
    {
        // storefront customers are users with the Customer role: the admin side never sees them
        static::addGlobalScope(new \App\Scopes\ExcludeCustomers());

        // a new password, or a closed account, ends the logins that are open; whoever changes their own stays in
        static::updated(function ($data) {
            if ($data->wasChanged('password') || ($data->wasChanged('status') && $data->status !== 'active')) {
                $mine = $data->status === 'active' && (int) auth('api')->id() === (int) $data->id ? auth('api')->user()->token()?->id : null;
                \Illuminate\Support\Facades\DB::table('oauth_access_tokens')->where('user_id', $data->id)
                    ->when($mine, fn ($q) => $q->where('id', '!=', $mine))->update(['revoked' => 1]);
            }
        });

        static::created(function ($data) {
            $random_no = random_int(100, 999) . $data->id . random_int(100, 999);
            $slug = $data->title . " " . $random_no;
            $data->slug = Str::slug($slug); //use Illuminate\Support\Str;
            if (strlen($data->slug) > 50) {
                $data->slug = substr($data->slug, strlen($data->slug) - 50, strlen($data->slug));
            }
            if (auth()->check()) {
                $data->creator = auth()->user()->id;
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
    public function scopeTrased($q)
    {
        return $q->onlyTrashed();
    }

    /** What the Users page may see and change: everybody but the owner */
    public function scopeManageable($q)
    {
        return $q->where(fn ($q) => $q->whereNull('role_id')->orWhereIn('role_id', self::$roleModel::withTrashed()->manageable()->select('id')));
    }

    public function role()
    {
        return $this->belongsTo(self::$roleModel);
    }

    public function address()
    {
        return $this->hasOne(self::$UserAddressModel, 'user_id', 'id');
    }
    public function logs()
    {
        return $this->hasMany(self::$UserLogModel, 'user_id', 'id');
    }
    public function socialLinks()
    {
        return $this->hasMany(self::$UserSocialLinkModel, 'user_id', 'id');
    }
    public function social_links()
    {
        return $this->hasMany(self::$UserSocialLinkModel, 'user_id', 'id');
    }
}
