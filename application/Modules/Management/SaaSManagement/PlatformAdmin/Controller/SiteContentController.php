<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;

/** Platform admin → Website: name and contact, every text, the questions, and the policy pages. */
class SiteContentController extends BaseController
{
    public function index()
    {
        $own = SiteContent::get('texts');

        return entityResponse([
            'brand'  => SiteContent::get('brand') + array_fill_keys(SiteContent::BRAND, null),
            'brand_default' => config('site_content.brand'),
            'groups' => collect(config('site_content.groups'))->map(fn ($group) => [
                'title' => $group['title'],
                'items' => collect($group['keys'])->map(fn ($key) => [
                    'key'        => $key,
                    'bn'         => $own[$key]['bn'] ?? $key,
                    'en'         => $own[$key]['en'] ?? trans($key, [], 'en'),
                    'default_en' => trans($key, [], 'en'),
                ])->all(),
            ])->values(),
            'faq'         => SiteContent::get('faq') ?: SiteContent::defaultFaq(),
            'faq_changed' => !in_array(SiteContent::get('faq'), [[], SiteContent::defaultFaq()]),
            'pages'       => collect(SiteContent::PAGES)->map(function ($page) {
                $own = SiteContent::get('page.' . $page);

                return [
                    'page'       => $page,
                    'bn'         => $own['bn'] ?? SiteContent::defaultPage($page, 'bn'),
                    'en'         => $own['en'] ?? SiteContent::defaultPage($page, 'en'),
                    'changed'    => (bool) $own,
                    'updated_at' => SiteContent::updatedAt('page.' . $page),
                ];
            }),
        ]);
    }

    public function brand(Request $request)
    {
        $data = $request->validate([
            'name'       => 'nullable|string|max:60',
            'full_name'  => 'nullable|string|max:120',
            'email'      => 'nullable|email|max:150',
            'phone'      => 'nullable|string|max:40',
            'whatsapp'   => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{7,}$/'],
            'facebook'   => 'nullable|url:http,https|max:200',
            'address_bn' => 'nullable|string|max:250',
            'address_en' => 'nullable|string|max:250',
            'hours_bn'   => 'nullable|string|max:120',
            'hours_en'   => 'nullable|string|max:120',
        ]);

        return $this->save($request, 'brand', array_filter($data, 'filled') ?: config('site_content.brand'));
    }

    /** Only the changed texts are sent: [{key, bn, en}]. An empty text goes back to the original. */
    public function texts(Request $request)
    {
        $keys = collect(config('site_content.groups'))->pluck('keys')->flatten()->all();
        $data = $request->validate([
            'items'       => 'required|array|max:500',
            'items.*.key' => ['required', 'string', Rule::in($keys)],
            'items.*.bn'  => 'nullable|string|max:2000',
            'items.*.en'  => 'nullable|string|max:2000',
        ]);

        $texts = SiteContent::get('texts');
        foreach ($data['items'] as $item) {
            $key = $item['key'];
            $texts[$key] = [
                'bn' => filled($item['bn'] ?? null) ? $item['bn'] : $key,
                'en' => filled($item['en'] ?? null) ? $item['en'] : trans($key, [], 'en'),
            ];
        }

        return $this->save($request, 'texts', $texts);
    }

    /** The whole list in its order; an empty list brings the original questions back. */
    public function faq(Request $request)
    {
        $data = $request->validate([
            'items'        => 'present|array|max:50',
            'items.*.q.bn' => 'nullable|required_without:items.*.q.en|string|max:300',
            'items.*.q.en' => 'nullable|string|max:300',
            'items.*.a.bn' => 'nullable|required_without:items.*.a.en|string|max:3000',
            'items.*.a.en' => 'nullable|string|max:3000',
        ], ['items.*.*.*.required_without' => 'Every question needs a question and an answer in at least one language.']);

        $both  = fn ($words) => ['bn' => $words['bn'] ?? null, 'en' => $words['en'] ?? null];
        $items = array_map(fn ($item) => ['q' => $both($item['q']), 'a' => $both($item['a'])], array_values($data['items']));

        return $this->save($request, 'faq', $items ?: SiteContent::defaultFaq());
    }

    /** HTML written by the platform owner; both languages empty brings the original page back. */
    public function page(Request $request, string $page)
    {
        $data = $request->validate(['bn' => 'nullable|string|max:60000', 'en' => 'nullable|string|max:60000']);

        return $this->save($request, 'page.' . $page, array_filter($data, fn ($html) => trim(strip_tags((string) $html)) !== ''));
    }

    private function save(Request $request, string $name, array $value)
    {
        SiteContent::put($name, $value);
        Audit::record($request->user('sanctum')->id, 'site.update', null, ['part' => $name]);

        return messageResponse('Saved');
    }
}
