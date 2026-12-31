<?php

namespace Modules\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;

class AuthController extends Controller
{

    public function LoginPage(Request $request)
    {
        $platform = $request->getHost() === config('tenancy.platform_domain');
        if (!$platform && !tenancy()->check()) {
            return Inertia::location(platform_url('/login'));
        }

        if (!$platform) {
            return Inertia::render('Auth/ShopLogin', ['shop' => $this->shopBrand()]);
        }

        return Inertia::render('Auth/Login', [
            'event' => [
                'title' => 'Login Page',
            ]
        ]);
    }
    /** The shop's own name, colour and logo, for its admin login page. */
    private function shopBrand(): array
    {
        $settings = SettingTitle::whereIn('title', ['site_name', 'header_logo', 'image', 'brand_color', 'default_language'])->with('setting_values')->get()
            ->groupBy('title')
            ->map(fn ($rows) => $rows->flatMap(fn ($row) => $row->setting_values->pluck('value'))->first(fn ($v) => filled($v)));
        $color = (string) $settings->get('brand_color');

        return [
            'name'     => $settings->get('site_name') ?: tenant()->name,
            // the placeholder picture of a new shop is not a logo
            'logo'     => collect([$settings->get('header_logo'), $settings->get('image')])->first(fn ($v) => str_starts_with((string) $v, 'uploads/')),
            'color'    => preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#0f766e',
            'language' => $settings->get('default_language') === 'bn' ? 'bn' : 'en',
        ];
    }

    public function ForgotPassword()
    {
        return tenancy()->check()
            ? Inertia::render('Auth/ShopForgotPassword', ['shop' => $this->shopBrand()])
            : redirect('/login');
    }
}
