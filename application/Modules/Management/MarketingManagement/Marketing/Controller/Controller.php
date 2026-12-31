<?php

namespace Modules\Management\MarketingManagement\Marketing\Controller;

use App\Http\Controllers\Controller as Base;
use App\Support\Crm;
use App\Support\CurrentPackage;
use Illuminate\Http\Request;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Config;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Lead;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;

class Controller extends Base
{
    /** Admin: read settings. Secrets are never returned, only whether they are set. */
    public function show()
    {
        $cfg = Config::current();
        $secrets = $cfg->secretValues();
        return response()->json(['status' => 'success', 'data' => [
            'settings'   => (object) ($cfg->data ?? []),
            'secrets_set' => collect(array_keys(array_filter(Config::FIELDS, fn ($t) => $t === 'secret')))
                ->mapWithKeys(fn ($k) => [$k => !empty($secrets[$k])])->all(),
        ]]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'settings'    => 'required|array',
            'secrets'     => 'nullable|array',
            'settings.head_script' => 'nullable|string|max:5000',
            'settings.body_script' => 'nullable|string|max:5000',
        ]);

        $cfg = Config::current();
        $data = $cfg->data ?? [];
        foreach ($request->input('settings') as $k => $v) {
            if (($t = Config::FIELDS[$k] ?? null) === 'public') {
                $data[$k] = is_string($v) ? trim($v) : $v;
            }
        }
        $secrets = $cfg->secretValues();
        foreach ((array) $request->input('secrets', []) as $k => $v) {
            if ((Config::FIELDS[$k] ?? null) !== 'secret') continue;
            if ($v === null || $v === '') continue;          // blank = keep the saved one
            $secrets[$k] = $v === '__clear__' ? null : trim($v);
        }
        $cfg->data = $data;
        $cfg->secrets = encrypt(json_encode(array_filter($secrets)));
        $cfg->save();

        return $this->show();
    }

    /** Public: only non-secret values the storefront needs. */
    public function publicConfig()
    {
        // The platform's own pages (signup, login) load the same script but belong to no shop
        if (!tenancy()->check()) {
            return response()->json(['status' => 'success', 'data' => (object) []]);
        }

        return \App\Support\ShopCache::response('public-marketing-config', function () {
            $cfg = Config::current();
            $d = $cfg->data ?? [];
            // fall back to the older SEO-tab settings so existing shops keep tracking
            $d['facebook_pixel_id'] = $d['facebook_pixel_id'] ?? get_website_setting('facebook_pixel_id');
            $d['google_analytics_id'] = $d['google_analytics_id'] ?? get_website_setting('google_analytics_id');
            return response()->json(['status' => 'success', 'data' => (object) $d]);
        });
    }

    /** Public: a visitor left a phone number before ordering. */
    public function storeLead(Request $request)
    {
        $v = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'name'  => 'nullable|string|max:150',
            'product_name' => 'nullable|string|max:255',
            'attribution' => 'nullable|array',
        ]);
        $attr = collect($v['attribution'] ?? [])->only(self::ATTR)->map(fn ($x) => is_scalar($x) ? mb_substr((string) $x, 0, 300) : null)->all();

        $phone = Crm::phoneKey($v['phone']) ?? $v['phone'];
        // the form was sent a moment ago: this is an order, not an unfinished one
        $ordered = Order::where('created_at', '>=', now()->subHour())->pluck('customer_phone')->contains(fn ($p) => $p === $v['phone'] || Crm::phoneKey($p) === $phone);
        if ($ordered) {
            return response()->json(['status' => 'success']);
        }

        $lead = Lead::whereIn('phone', [$phone, $v['phone']])->where('status', 'new')->first() ?? new Lead();
        $lead->fill(['phone' => $phone, 'name' => $v['name'] ?? $lead->name, 'product_name' => $v['product_name'] ?? $lead->product_name, 'attribution' => $attr ?: $lead->attribution])->save();

        return response()->json(['status' => 'success']);
    }

    public const ATTR = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ttclid', 'fbp', 'fbc', 'referrer', 'landing_page'];

    public function leads(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => Lead::orderByDesc('id')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->paginate((int) ($request->limit ?: 20))]);
    }

    public function deleteLead($id)
    {
        Lead::findOrFail($id)->delete();
        return response()->json(['status' => 'success']);
    }

    /** Website orders by the place the buyer came from, and what became of them. Counter sales have no source. */
    public function report(Request $request)
    {
        $v = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'by' => 'nullable|in:source,campaign']);
        $today = Crm::today();
        $from  = $v['from'] ?? date('Y-m-d', strtotime("$today -29 days"));
        $to    = $v['to'] ?? $today;
        $by    = ($v['by'] ?? '') === 'campaign' ? 'utm_campaign' : 'utm_source';
        $days  = [Crm::dayStart($from), Crm::dayStart($to)->addDay()->subSecond()];

        $back = SaleReturn::whereNull('undone_at')->groupBy('order_id')->selectRaw('order_id, SUM(amount) as back');
        $rows = Order::query()->leftJoinSub($back, 'r', 'r.order_id', '=', 'orders.id')->whereBetween('orders.created_at', $days)
            ->where(fn ($q) => $q->whereNull('orders.source')->orWhere('orders.source', '!=', 'pos'))
            ->groupBy("orders.$by")
            ->selectRaw("orders.$by as name, COUNT(*) as orders, SUM(orders.total_amount) as revenue,
                SUM(orders.order_status = 'delivered') as delivered, SUM(orders.order_status = 'returned') as returned, SUM(orders.order_status = 'cancelled') as cancelled,
                SUM(CASE WHEN orders.order_status = 'delivered' THEN orders.total_amount - COALESCE(r.back, 0) ELSE 0 END) as sold")
            ->toBase()->get()
            ->groupBy(fn ($r) => self::place($r->name, $by))
            ->map(function ($same, $name) {
                $row = ['name' => (string) $name];
                foreach (['orders', 'delivered', 'returned', 'cancelled'] as $k) {
                    $row[$k] = (int) $same->sum($k);
                }

                return $row + ['waiting' => $row['orders'] - $row['delivered'] - $row['returned'] - $row['cancelled'], 'revenue' => round((float) $same->sum('revenue'), 2), 'sold' => round((float) $same->sum('sold'), 2)];
            })->sortByDesc('orders')->values();

        return response()->json(['status' => 'success', 'data' => [
            'from' => $from, 'to' => $to, 'by' => $by,
            'rows' => $rows,
            'total_orders' => $rows->sum('orders'),
            'total_revenue' => (float) $rows->sum('revenue'),
            'leads' => Lead::whereBetween('created_at', $days)->count(),
        ]]);
    }

    /** Facebook writes fb and ig, others write Facebook: one name for one place */
    private static function place(?string $name, string $by): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'direct';
        }
        if ($by === 'utm_campaign') {
            return $name;
        }
        $name = strtolower($name);

        return match (true) {
            in_array($name, ['fb', 'm.facebook.com', 'l.facebook.com', 'lm.facebook.com', 'facebook.com', 'web.facebook.com']) => 'facebook',
            in_array($name, ['ig', 'instagram.com', 'l.instagram.com'])       => 'instagram',
            in_array($name, ['google.com', 'google.com.bd'])                  => 'google',
            in_array($name, ['tiktok.com', 'm.tiktok.com'])                   => 'tiktok',
            default                                                          => $name,
        };
    }

    /** Public product feed for Facebook / Google / TikTok catalogs. */
    public function feed(Request $request)
    {
        $base = rtrim($request->getSchemeAndHttpHost(), '/');
        $currency = get_website_setting('currency_code', 'BDT');
        $shop = get_website_setting('site_name', 'Shop');
        // only the Business theme has a page for every product
        $pages = CurrentPackage::storefront() === 'business';
        $items = Product::where('status', 'active')->get()->map(function ($p) use ($base, $currency, $shop, $pages) {
            $price = $p->priceFrom();
            $was   = $price < (float) $p->regular_price && $price == $p->finalPrice() ? (float) $p->regular_price : $price;
            $img = $p->images()[0] ?? null;
            $img = $img ? (preg_match('#^https?://#', $img) ? $img : $base . '/' . ltrim($img, '/')) : '';
            return [
                'id' => $p->id, 'title' => $p->name,
                'description' => trim(strip_tags((string) $p->description)) ?: $p->name,
                'availability' => ($p->quantity === null || $p->quantity > 0) ? 'in stock' : 'out of stock',
                'condition' => 'new', 'price' => number_format($was, 2, '.', '') . ' ' . $currency,
                'sale_price' => $price < $was ? number_format($price, 2, '.', '') . ' ' . $currency : '',
                'link' => $base . ($pages ? '/product/' . $p->slug : '/'), 'image_link' => $img, 'brand' => $shop,
            ];
        });

        if ($request->input('format') === 'csv') {
            $cols = ['id', 'title', 'description', 'availability', 'condition', 'price', 'sale_price', 'link', 'image_link', 'brand'];
            $out = fopen('php://temp', 'r+');
            fputcsv($out, $cols);
            foreach ($items as $i) fputcsv($out, array_map(fn ($c) => $i[$c], $cols));
            rewind($out);
            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=utf-8']);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel><title>' . e($shop) . '</title><link>' . e($base) . '</link><description>' . e($shop) . '</description>';
        foreach ($items as $i) {
            $xml .= '<item>';
            foreach ($i as $k => $v) {
                if ($v === '' || $v === null) continue;
                $tag = $k === 'title' || $k === 'description' || $k === 'link' ? $k : 'g:' . $k;
                $xml .= "<$tag>" . e($v) . "</$tag>";
            }
            $xml .= '</item>';
        }
        $xml .= '</channel></rss>';
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
