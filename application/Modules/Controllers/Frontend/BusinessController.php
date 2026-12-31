<?php

namespace Modules\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\AdminBell;
use App\Support\Crm;
use App\Support\PlainText;
use App\Support\ShopCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Modules\Management\BlogManagement\Blog\Database\Models\Model as Blog;
use Modules\Management\CMSManagement\Banner\Database\Models\Model as Banner;
use Modules\Management\CMSManagement\BenefitCard\Database\Models\Model as BenefitCard;
use Modules\Management\CMSManagement\HeroSection\Database\Models\Model as HeroSection;
use Modules\Management\CMSManagement\Testimonial\Database\Models\Model as Testimonial;
use Modules\Management\FAQManagement\FAQ\Database\Models\Model as Faq;
use Modules\Management\WebsiteManagement\AboutPage\Database\Models\Model as AboutPage;
use Modules\Management\WebsiteManagement\CustomPage\Database\Models\Model as CustomPage;
use Modules\Management\WebsiteManagement\Outlet\Database\Models\Model as Outlet;
use Modules\Management\WebsiteManagement\PromotionalBanner\Database\Models\Model as PromotionalBanner;
use Modules\Management\WebsiteManagement\SideBanner\Database\Models\Model as SideBanner;
use Modules\Management\WebsiteManagement\TermsAndPolicy\Database\Models\Model as TermsAndPolicy;
use Modules\Management\WebsiteManagement\VideoGallery\Database\Models\Model as VideoGallery;
use Modules\Management\CrmManagement\ContactRequest\Database\Models\Model as ContactRequest;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Config as MarketingConfig;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as OrderItem;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Modules\Management\ReviewManagement\Review\Database\Models\Model as Review;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;

/**
 * Storefront of the Professional package (Pages/Themes/Business). Every query
 * is scoped to the current shop by the models. Pages other than the home page
 * sit behind the storefront:business middleware.
 */
class BusinessController extends Controller
{
    private const PER_PAGE = 12;

    /** Addresses under /page/ that are built from their own menu of the panel; a Custom Page never gets one of these. */
    public const INFO_PAGES = ['about', 'outlets', 'videos', 'terms', 'privacy', 'shipping', 'returns'];
    private const POLICIES  = ['terms' => 'terms', 'privacy' => 'privacy_policy', 'shipping' => 'shipping_policy', 'returns' => 'return_policy'];

    /** Dates in the panel are typed in Bangladesh time */
    private const TIMEZONE = 'Asia/Dhaka';

    /** Brand colour when the shop has not picked one (Site Settings → Basic). */
    public const DEFAULT_BRAND = '#8a1538';

    private const SORTS = [
        'new'        => ['id', 'desc'],
        'price-low'  => ['final_price', 'asc'],
        'price-high' => ['final_price', 'desc'],
        'name'       => ['name', 'asc'],
    ];

    /** Logo files that ship with the platform: a shop showing one of them has not uploaded its own. */
    private static function ownUpload(?string $path): ?string
    {
        return $path && (str_contains($path, 'uploads/') || preg_match('#^https?://#', $path)) ? $path : null;
    }

    /** Height / width of an uploaded picture, so the hero can take its shape before the picture has loaded. */
    protected static function pictureRatio(?string $path): ?float
    {
        $file = $path && !preg_match('#^https?://|\.\.#', $path) ? public_path($path) : null;
        $size = $file && is_file($file) ? @getimagesize($file) : null;

        return $size && $size[0] ? round($size[1] / $size[0], 3) : null;
    }

    /** Cached per shop (ShopCache): the same for every visitor; dropped when the shop's products, banners, settings or orders change. */
    public function home()
    {
        return $this->page('Home', ShopCache::remember('home', 300, fn () => $this->homeProps()));
    }

    private function homeProps(): array
    {
        $counts = $this->categoryCounts();

        $top = Category::active()->whereNull('parent_category_id')->orderBy('display_order')->orderBy('id')
            ->get(['id', 'slug', 'category_name', 'category_image', 'description']);

        // One block per top category that has products (the busiest first, at most 3)
        $sections = $top->map(fn ($c) => ['category' => $c, 'count' => $counts['tree'][$c->id] ?? 0])
            ->filter(fn ($row) => $row['count'] > 0)->sortByDesc('count')->take(3)->values()
            ->map(fn ($row) => [
                'category' => ['name' => $row['category']->category_name, 'slug' => $row['category']->slug, 'count' => $row['count']],
                'products' => $this->cards($this->products()->whereIn('category_id', $this->withChildren($row['category']->id))->latest('id')->limit(4)),
            ]);

        return [
            'slides'       => HeroSection::active()->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', 'yes'))
                ->orderBy('display_order')->orderByDesc('id')->limit(5)
                ->get(['id', 'heading', 'subheading', 'description', 'button_text', 'button_link', 'background_image', 'image_alt_text', 'text_color', 'background_color'])
                ->map(fn ($slide) => $slide->toArray() + ['ratio' => self::pictureRatio($slide->background_image)]),
            'banners'      => Banner::active()->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', 'yes'))
                ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', self::localNow()))
                ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', self::localNow()))
                ->orderBy('display_order')->limit(3)->get(['id', 'title', 'description', 'banner_image', 'button_text', 'button_link', 'alt_text', 'background_color']),
            'promos'       => $this->promos(),
            'sides'        => $this->sides(),
            'tabs'         => [
                'new'      => $this->cards($this->products()->latest('id')->limit(8)),
                'featured' => $this->cards($this->products()->where('is_featured', 1)->latest('id')->limit(8)),
                'best'     => $this->bestSellers(8),
            ],
            'sections'     => $sections,
            'benefits'     => BenefitCard::active()->orderBy('display_order')->limit(4)->get(['id', 'title', 'description', 'icon', 'icon_image']),
            'testimonials' => Testimonial::active()->where('is_published', 1)->where('review_type', 'text')->orderBy('display_order')->limit(6)
                ->get(['id', 'customer_name', 'customer_location', 'customer_image', 'testimonial_text', 'rating']),
            'posts'        => $this->posts()->limit(3)->get()->map(fn ($post) => $this->postCard($post)),
        ];
    }

    public function shop(Request $request)
    {
        return $this->listing($request);
    }

    public function category(Request $request, string $slug)
    {
        return $this->listing($request, $slug);
    }

    private function listing(Request $request, ?string $slug = null)
    {
        $filters = $request->validate([
            'q'     => 'nullable|string|max:100',
            'sort'  => 'nullable|in:' . implode(',', array_keys(self::SORTS)),
            'min'   => 'nullable|numeric|min:0',
            'max'   => 'nullable|numeric|min:0',
            'stock' => 'nullable|in:1',
        ]);

        // Plain browsing (category, sort, in-stock, page) is the same for every visitor and has a small, fixed set of
        // variations, so it is cached; free-text search and price ranges are not (endless variations)
        $page      = max(1, (int) $request->query('page', 1));
        $cacheable = empty($filters['q']) && !isset($filters['min']) && !isset($filters['max']) && $page <= 20;

        $data = $cacheable
            ? ShopCache::remember('list', 180, fn () => $this->listingData($request, $filters, $slug), [$slug, $filters['sort'] ?? null, !empty($filters['stock']), $page])
            : ShopCache::plain($this->listingData($request, $filters, $slug));

        return $this->page('Shop', ['filters' => (object) $filters, 'sides' => ShopCache::remember('sides', 300, fn () => $this->sides())] + $data);
    }

    private function listingData(Request $request, array $filters, ?string $slug): array
    {
        $category = $slug ? Category::active()->where('slug', $slug)->firstOrFail(['id', 'slug', 'category_name', 'description', 'parent_category_id', 'category_image']) : null;
        $query    = $this->products();

        if ($category) {
            $query->whereIn('category_id', $this->withChildren($category->id));
        }
        if (!empty($filters['q'])) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like));
        }
        if (isset($filters['min'])) {
            $query->whereRaw(Product::FINAL_PRICE_SQL . ' >= ?', [$filters['min']]);
        }
        if (isset($filters['max'])) {
            $query->whereRaw(Product::FINAL_PRICE_SQL . ' <= ?', [$filters['max']]);
        }
        if (!empty($filters['stock'])) {
            $query->where(fn ($q) => $q->whereNull('quantity')->orWhere('quantity', '>', 0));
        }

        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'new'];
        $column === 'final_price'
            ? $query->orderByRaw(Product::FINAL_PRICE_SQL . ' ' . $direction)
            : $query->orderBy($column, $direction);

        $paginator = $query->with(['category', 'attributeOptions.attribute'])->withCount('attributeOptions')->paginate(self::PER_PAGE)
            ->setPath('/' . $request->path())->appends($filters);   // relative links, only the known filters (so the page can be shared between visitors)
        $paginator->setCollection($this->decorate($paginator->getCollection()));

        $parent = $category?->parent_category_id ? Category::active()->find($category->parent_category_id, ['slug', 'category_name']) : null;

        return [
            'category' => $category ? [
                'slug'        => $category->slug,
                'category_name' => $category->category_name,
                'description' => $category->description,
                'parent'      => $parent?->only(['slug', 'category_name']),
            ] : null,
            'products' => $paginator,
            'all'      => $this->products()->count(),       // with the ones that have no category
            'bounds'   => [
                'min' => (int) floor($this->products()->selectRaw('MIN(' . Product::FINAL_PRICE_SQL . ') as v')->value('v') ?? 0),
                'max' => (int) ceil($this->products()->selectRaw('MAX(' . Product::FINAL_PRICE_SQL . ') as v')->value('v') ?? 0),
            ],
        ];
    }

    public function product(string $slug)
    {
        // a slug that does not exist throws (404) inside the closure, so only real products are ever cached
        return $this->page('Product', ShopCache::remember('product', 180, fn () => $this->productProps($slug), [$slug]));
    }

    private function productProps(string $slug): array
    {
        $product = $this->products()->with(['category', 'attributeOptions.attribute', 'variants'])->where('slug', $slug)->firstOrFail();

        $reviews = Review::active()->where('product_id', $product->id)->where('is_published', 1)->latest('id')->limit(30)
            ->get(['id', 'customer_name', 'rating', 'title', 'review_text', 'verified_purchase', 'admin_response', 'created_at']);

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $review) {
            $distribution[max(1, min(5, (int) $review->rating))]++;
        }
        $total = array_sum($distribution);

        $decorated = $this->decorate(collect([$product]))->first();

        return [
            'product' => $decorated + [
                'description'   => $product->description,
                'specification' => $product->specification,
                'size_chart'    => $product->size_chart,
                'warranty'      => $product->warranty_policy,
                'video_url'     => $product->video_url,
                'weight'        => $product->weight,
                'facts'         => $this->facts($product),
                'meta_title'       => $product->meta_title,
                'meta_description' => $product->meta_description,
                'tags'          => array_values(array_filter((array) $product->tags)),
                'images'        => $product->images(),
                'sku'           => $product->sku,
                'category_slug' => $product->category?->slug,
                'low_stock'     => $product->quantity !== null && $product->quantity > 0 && $product->quantity <= max(5, (int) $product->low_stock),
                'attributes'    => $product->attributeOptions
                    ->filter(fn ($option) => $option->attribute)
                    ->groupBy(fn ($option) => $option->attribute->name)
                    ->map(fn ($options, $name) => ['name' => $name, 'options' => $options->map(fn ($o) => ['value' => $o->option_value, 'color' => $o->color_code])->values()])
                    ->values(),
            ],
            'reviews' => $reviews,
            'summary' => [
                'average'      => $total ? round(array_sum(array_map(fn ($star, $n) => $star * $n, array_keys($distribution), $distribution)) / $total, 1) : 0,
                'total'        => $total,
                'distribution' => $distribution,
            ],
            'related'     => $this->cards($this->products()->where('category_id', $product->category_id)->whereKeyNot($product->id)->latest('id')->limit(4)),
            'top_selling' => $this->bestSellers(12)->reject(fn ($p) => $p['id'] === $product->id)->values(),
            'prev'        => $this->neighbour($product, '<'),
            'next'        => $this->neighbour($product, '>'),
        ];
    }

    /** Product facts the owner filled in (brand, fabric, measurements …) as label => value, blank ones left out. */
    private function facts(Product $product): array
    {
        $name = fn (string $model, $id) => $id ? $model::query()->whereKey($id)->value('name') : null;
        $pm = 'Modules\\Management\\ProductManagement\\';

        return array_filter([
            'brand'    => $name($pm . 'Brand\\Database\\Models\\Model', $product->brand_id),
            'model'    => $name($pm . 'ProductModel\\Database\\Models\\Model', $product->model_id),
            'unit'     => $name($pm . 'Unit\\Database\\Models\\Model', $product->unit_id),
            'type'     => $product->product_type,
            'code'     => $product->code,
            'fabric'   => $product->fabrication,
            'gsm'      => $product->fabrication_gsm_ounce,
            'chest'    => $product->chest,
            'length'   => $product->length,
            'sleeve'   => $product->sleeve,
            'waist'    => $product->waist,
            'ratio'    => $product->size_ratio,
        ], fn ($v) => $v !== null && trim((string) $v) !== '');
    }

    /** The cart lives in the browser; ?ids= brings back the current price and name of each product. */
    public function cart(Request $request)
    {
        return $this->page('Cart', ['products' => $this->cartProducts($request)]);
    }

    public function checkout(Request $request)
    {
        return $this->page('Checkout', [
            'products' => $this->cartProducts($request),
        ] + ShopCache::remember('checkout-places', 600, fn () => [
            'areas' => DeliveryArea::active()->get(['id', 'area_name', 'division', 'district', 'thana', 'delivery_charge', 'delivery_days']),
            'geo'   => DeliveryArea::places(),
        ]));
    }

    public function blog()
    {
        $page = max(1, (int) request()->query('page', 1));
        $make = fn () => ['posts' => $this->posts()->paginate(9)->setPath('/' . request()->path())->through(fn ($post) => $this->postCard($post))];

        return $this->page('Blog', $page <= 10 ? ShopCache::remember('blog', 300, $make, [$page]) : ShopCache::plain($make()));
    }

    public function post(string $slug)
    {
        return $this->page('Post', ShopCache::remember('post', 300, function () use ($slug) {
            $post = $this->posts()->where('slug', $slug)->firstOrFail();

            return [
                'post'   => $this->postCard($post) + [
                    'content'          => $post->content,
                    'meta_title'       => $post->meta_title,
                    'meta_description' => PlainText::line($post->meta_description),
                ],
                'others' => $this->posts()->whereKeyNot($post->id)->limit(3)->get()->map(fn ($p) => $this->postCard($p)),
            ];
        }, [$slug]));
    }

    /** /page/faq: every question of the shop, on a page of its own */
    public function faq()
    {
        return $this->page('Page', ShopCache::remember('faq', 300, fn () => [
            'page' => ['kind' => 'faq'],
            'faqs' => $this->faqs()->orderBy('display_order')->orderBy('id')->get(['id', 'question', 'answer', 'category']),
        ]));
    }

    public function customPage(string $slug)
    {
        return $this->page('Page', ShopCache::remember('page', 300, function () use ($slug) {
            $page = CustomPage::active()->where('slug', $slug)->firstOrFail();

            return ['page' => [
                'kind'             => 'text',
                'title'            => $page->page_title,
                'image'            => $page->image,
                'content'          => $page->description,
                'meta_title'       => $page->meta_title,
                'meta_description' => PlainText::line($page->meta_description),
            ]];
        }, [$slug]));
    }

    /** /page/about, outlets, videos and the four policies: what the owner filled in under Website Management */
    public function infoPage(string $name)
    {
        return $this->page('Page', ShopCache::remember('info', 300, function () use ($name) {
            $page = match ($name) {
                'about'   => ['parts' => AboutPage::active()->latest('id')->limit(1)->get(['id', 'section_title', 'section_sub_title', 'image', 'banner_bg', 'section_description', 'btn_text', 'btn_link'])],
                'outlets' => ['outlets' => Outlet::active()->whereNotNull('title')->orderBy('id')->get()->map(fn ($o) => [
                    'id' => $o->id, 'title' => $o->title, 'image' => $o->image, 'address' => $o->address, 'about' => PlainText::of($o->description), 'opening' => $o->opening,
                    'phones' => array_values(array_filter([$o->contact_number_1, $o->contact_number_2, $o->contact_number_3])),
                    'map' => self::linkIn($o->map), 'video' => $o->video_link,
                ])],
                'videos'  => ['videos' => VideoGallery::active()->latest('id')->limit(60)->get()->map(fn ($v) => ['id' => $v->id, 'title' => $v->title, 'url' => self::linkIn($v->source)])
                    ->filter(fn ($v) => $v['url'])->values()],
                default   => $this->policy(self::POLICIES[$name]) ?? [],
            };
            abort_if(collect($page)->first() === null || collect(collect($page)->first())->isEmpty(), 404);

            return ['page' => ['kind' => isset(self::POLICIES[$name]) ? 'policy' : $name, 'name' => $name] + $page];
        }, [$name]));
    }

    /** One policy of the shop's (newest) row, or null when it is empty */
    private function policy(string $column): ?array
    {
        $row = TermsAndPolicy::active()->latest('id')->first([$column, $column . '_bg']);

        return $row && trim((string) $row->$column) !== '' ? ['content' => $row->$column, 'image' => $row->{$column . '_bg'}] : null;
    }

    /** The address in a box where an owner may paste a link, a file of this site or a whole <iframe …> embed code */
    private static function linkIn(?string $text): ?string
    {
        $text = trim(html_entity_decode((string) $text));
        $link = preg_match('~<iframe[^>]+src=["\']([^"\']+)~i', $text, $m) ? $m[1] : trim(strip_tags($text));

        return preg_match('~^(https?://\S+|/[^/\s]\S*)$~i', $link) ? $link : null;
    }

    private static function localNow(): string
    {
        return now(self::TIMEZONE)->toDateTimeString();
    }

    /** Promotional banners that run now, newest first: those of the home page, or the one that opens as a window */
    private function promos(bool $popup = false): Collection
    {
        return PromotionalBanner::active()
            ->where(fn ($q) => $popup ? $q->where('place', 'popup') : $q->whereNull('place')->orWhere('place', '!=', 'popup'))
            ->where(fn ($q) => $q->whereNull('started_at')->orWhere('started_at', '<=', self::localNow()))
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', self::localNow()))
            ->latest('id')->limit($popup ? 1 : 3)->get()
            ->map(fn ($p) => $p->only(['id', 'title', 'heading', 'icon', 'heading_color', 'title_color', 'description', 'description_color', 'url', 'btn_text', 'btn_text_color', 'btn_bg_color',
                'background_color', 'background_image', 'product_image', 'video_url', 'time_bg_color', 'time_font_color'])
                + ['ends' => $p->end_at ? \Illuminate\Support\Carbon::parse((string) $p->getRawOriginal('end_at'), self::TIMEZONE)->toIso8601String() : null]);
    }

    /** Side banners: next to the category blocks of the home page and under the filters of the shop page */
    private function sides(): Collection
    {
        return SideBanner::active()->whereNotNull('banner_img')->where('banner_img', '!=', '')->latest('id')->limit(4)
            ->get(['id', 'title', 'banner_img', 'banner_link', 'button_title', 'button_url']);
    }

    /** Pages of the "Information" list in the footer: only those with something on them */
    protected function infoPages(): array
    {
        $policy = fn (string $name) => $this->policy(self::POLICIES[$name]) !== null;

        return array_keys(array_filter([
            'about'    => AboutPage::active()->exists(),
            'outlets'  => Outlet::active()->whereNotNull('title')->exists(),
            'videos'   => VideoGallery::active()->pluck('source')->contains(fn ($source) => self::linkIn($source) !== null),
            'faq'      => $this->faqs()->exists(),
            'terms'    => $policy('terms'),
            'privacy'  => $policy('privacy'),
            'shipping' => $policy('shipping'),
            'returns'  => $policy('returns'),
        ]));
    }

    private function faqs(): Builder
    {
        return Faq::active()->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', 'yes'))
            ->whereNotNull('question')->where('question', '!=', '');
    }

    /* ───────────────────────────── contact ───────────────────────────── */

    public function contact()
    {
        return $this->page('Contact', ['visitor' => auth('customer')->user()?->only('name', 'phone')]);
    }

    /** A message from the website; the shop reads it under CRM → Messages */
    public function sendMessage(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'required|string|max:20', 'topic' => 'required|in:question,complaint,wholesale,other', 'message' => 'required|string|min:5|max:2000',
        ]);
        $phone = Crm::phoneKey($data['phone']);
        if (!$phone) {
            return back()->withErrors(['phone' => __('সঠিক মোবাইল নম্বর দিন, যেমন 01712345678।')]);
        }
        // the hidden field is only seen by robots: they get the same answer and nothing is kept
        if (!$request->filled('website')) {
            ContactRequest::create(['name' => $data['name'], 'phone' => $phone, 'topic' => $data['topic'], 'message' => $data['message'], 'serve_status' => 'not_served', 'customer_id' => Crm::find($phone)?->id, 'status' => 'active']);
            AdminBell::ring(tenancy()->id(), AdminBell::MESSAGE, 'messages', $data['name'] . ' · ' . mb_substr($data['message'], 0, 120));
        }

        return back();
    }

    /* ───────────────────────────── helpers ───────────────────────────── */

    protected function page(string $name, array $props)
    {
        return Inertia::render("Themes/Business/$name", $props + ['shop' => $this->shopInfo()]);
    }

    /** Header and footer data shared by every page (the same for every visitor, so it is cached per shop). */
    protected function shopInfo(): array
    {
        return ShopCache::remember('shop-info', 600, fn () => $this->buildShopInfo());
    }

    private function buildShopInfo(): array
    {
        $keys = ['site_name', 'image', 'header_logo', 'footer_logo', 'phone_numbers', 'phone_number', 'email', 'emails', 'address', 'short_description', 'short_intro', 'slogan',
            'business_hours', 'opening_time', 'closing_time', 'whatsapp', 'whatsapp_number', 'messenger_url', 'facebook', 'instagram', 'youtube', 'twitter', 'tiktok',
            'meta_title', 'meta_description', 'marquee', 'brand_color', 'courier_partners', 'default_language', 'copy_right',
            'bkash_account_number', 'nagad_account_number', 'rocket_account_number', 'bank_account_number'];

        // A setting can have several values (two phone numbers) and the same title can exist in two groups
        // (the seeder lists "whatsapp" under contact and under social media): keep the first one that is filled in
        $settings = SettingTitle::whereIn('title', $keys)->with('setting_values')->get()
            ->groupBy('title')
            ->map(fn ($rows) => $rows->flatMap(fn ($row) => $row->setting_values->pluck('value'))->first(fn ($v) => $v !== null && trim((string) $v) !== ''));

        $pick = fn (string ...$names) => collect($names)->map(fn ($n) => $settings[$n] ?? null)->first(fn ($v) => $v !== null && trim((string) $v) !== '');

        $marketing = MarketingConfig::query()->first()?->data ?? [];
        $whatsapp  = (string) (($marketing['whatsapp_number'] ?? '') ?: ($pick('whatsapp_number', 'whatsapp') ?? ''));   // a blank marketing number falls back to Site Settings
        // the owner may paste a wa.me link (the settings placeholder shows one): only the number in it counts
        $whatsapp  = preg_replace('/\D+/', '', preg_match('~wa\.me/\+?(\d+)~i', $whatsapp, $link) ? $link[1] : $whatsapp);
        if (preg_match('/^01\d{9}$/', $whatsapp)) {
            $whatsapp = '88' . $whatsapp;               // 01712-345678 as typed in Bangladesh -> wa.me needs the country code
        }
        $phone     = $pick('phone_number', 'phone_numbers');
        $color     = preg_match('/^#[0-9a-f]{6}$/i', (string) $settings->get('brand_color')) ? $settings->get('brand_color') : self::DEFAULT_BRAND;

        $counts = $this->categoryCounts();

        return [
            'settings'   => [
                'site_name'         => $pick('site_name'),
                'logo'              => self::ownUpload($pick('header_logo', 'image')),
                'footer_logo'       => self::ownUpload($pick('footer_logo', 'header_logo', 'image')),
                'phone'             => $phone,
                'email'             => $pick('email', 'emails'),
                'address'           => $pick('address'),
                'about'             => $pick('short_description', 'short_intro', 'slogan'),
                'hours'             => $pick('business_hours') ?: ($pick('opening_time') && $pick('closing_time') ? $pick('opening_time') . ' - ' . $pick('closing_time') : null),
                'whatsapp'          => $whatsapp ?: null,
                'whatsapp_float'    => !in_array($marketing['chat_buttons'] ?? true, [false, 0, '0'], true),
                'messenger'         => $pick('messenger_url') ?: (($page = trim((string) ($marketing['messenger_page'] ?? ''))) === '' ? null : (preg_match('~^https?://~i', $page) ? $page : 'https://m.me/' . ltrim($page, '/@'))),
                'facebook'          => $pick('facebook'),
                'instagram'         => $pick('instagram'),
                'youtube'           => $pick('youtube'),
                'twitter'           => $pick('twitter'),
                'tiktok'            => $pick('tiktok'),
                'meta_title'        => $pick('meta_title'),
                'meta_description'  => $pick('meta_description'),
                'copyright'         => $pick('copy_right'),
                'default_language'  => in_array($pick('default_language'), ['bn', 'en'], true) ? $pick('default_language') : 'en',
                'announcements'     => collect(preg_split('/\s*(?:\||\R)\s*/u', (string) $pick('marquee')))->map(fn ($t) => trim($t))->filter()->values(),
                'courier'           => collect(explode(',', (string) $pick('courier_partners')))->map(fn ($t) => trim($t))->filter()->values(),
                'payments'          => collect([
                    'bkash_account_number' => 'bKash', 'nagad_account_number' => 'Nagad', 'rocket_account_number' => 'Rocket', 'bank_account_number' => 'Bank',
                ])->filter(fn ($label, $key) => !empty($settings->get($key)))->values(),
            ],
            'theme'      => ['brand' => $color],
            'categories' => Category::active()->orderBy('display_order')->orderBy('id')
                ->get(['id', 'slug', 'category_name', 'category_image', 'parent_category_id', 'is_featured'])
                ->map(fn ($c) => $c->toArray() + ['count' => $counts['tree'][$c->id] ?? 0]),
            'has_blog'   => $this->posts()->exists(),
            'info'       => $this->infoPages(),
            'popup'      => $this->promos(true)->first(),
            'pages'      => CustomPage::active()->whereNotNull('page_title')->orderBy('id')->limit(10)->get(['slug', 'page_title']),
        ];
    }

    protected function products(): Builder
    {
        return Product::query()->where('status', 'active');
    }

    /** Products shown in a grid: category, rating, whether options must be picked first. */
    protected function cards(Builder $query): Collection
    {
        return $this->decorate($query->with(['category', 'attributeOptions.attribute'])->withCount('attributeOptions')->get());
    }

    protected function decorate(Collection $products): Collection
    {
        $ratings = $products->isEmpty() ? collect() : Review::active()->where('is_published', 1)->whereIn('product_id', $products->pluck('id'))
            ->selectRaw('product_id, AVG(rating) as average, COUNT(*) as total')->groupBy('product_id')->get()->keyBy('product_id');

        return $products->map(fn ($product) => $this->card($product, $ratings->get($product->id)))->values();
    }

    protected function card(Product $product, $rating = null): array
    {
        $price  = $product->priceFrom();
        $images = $product->images();

        return [
            'id'          => $product->id,
            'slug'        => $product->slug,
            'name'        => $product->name,
            'image'       => $images[0] ?? null,
            'image2'      => $images[1] ?? null,
            'price'       => $price,
            'price_to'    => $product->has_variant && $product->price_to > $price ? (float) $product->price_to : null,   // "from …"
            'old'         => $product->regular_price > $price && $price == $product->finalPrice() ? $product->regular_price : null,
            'has_variant' => (bool) $product->has_variant,
            'variants'    => $product->has_variant && $product->relationLoaded('variants') ? $product->variants->where('status', 'active')->map(fn ($v) => $v->forSale($product))->values()->all() : [],
            'category'    => $product->category?->category_name,
            'in_stock'    => $product->quantity === null || $product->quantity > 0,
            'quantity'    => $product->quantity,
            'short'       => str(PlainText::line($product->short_description))->limit(110)->toString() ?: null,
            'has_options' => (int) ($product->attribute_options_count ?? $product->attributeOptions()->count()) > 0,
            // colour dots on the card (the Color attribute's options that have a swatch)
            'colors'      => $product->relationLoaded('attributeOptions')
                ? $product->attributeOptions->filter(fn ($o) => $o->color_code && preg_match('/colou?r/i', (string) $o->attribute?->name))
                    ->map(fn ($o) => ['name' => $o->option_value, 'color' => $o->color_code])->unique('color')->take(6)->values()->all()
                : [],
            'rating'      => $rating ? round((float) $rating->average, 1) : null,
            'reviews'     => $rating ? (int) $rating->total : 0,
        ];
    }

    /** Most ordered products first; a young shop with few orders is filled up with featured and newest products. */
    private function bestSellers(int $limit): Collection
    {
        return collect(ShopCache::remember('best-sellers', 600, fn () => $this->buildBestSellers($limit), [$limit]));
    }

    private function buildBestSellers(int $limit): Collection
    {
        $ids = OrderItem::query()->whereNotNull('product_id')
            ->whereIn('order_id', Order::query()->whereNotIn('order_status', ['cancelled', 'returned'])->select('id'))
            ->selectRaw('product_id, SUM(quantity) as sold')->groupBy('product_id')->orderByDesc('sold')->limit($limit * 2)->pluck('product_id');

        $found = $ids->isEmpty() ? collect() : $this->cards($this->products()->whereIn('id', $ids))
            ->sortBy(fn ($p) => $ids->search($p['id']))->values();

        if ($found->count() < $limit) {
            $fill = $this->cards($this->products()->whereNotIn('id', $found->pluck('id'))->orderByDesc('is_featured')->latest('id')->limit($limit - $found->count()));
            $found = $found->concat($fill);
        }

        return $found->take($limit)->values();
    }

    /** Previous / next product (by id) for the arrows on the product page. */
    private function neighbour(Product $product, string $direction): ?array
    {
        $other = $this->products()->where('id', $direction, $product->id)->orderBy('id', $direction === '<' ? 'desc' : 'asc')->first(['slug', 'name']);

        return $other ? ['slug' => $other->slug, 'name' => $other->name] : null;
    }

    private function cartProducts(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->filter(fn ($id) => ctype_digit($id))->unique()->take(100);

        return $ids->isEmpty() ? [] : $this->cards($this->products()->with('variants')->whereIn('id', $ids));
    }

    /** Active products per category, and the same rolled up to include every sub-category. */
    private function categoryCounts(): array
    {
        return ShopCache::remember('category-counts', 600, fn () => $this->buildCategoryCounts());
    }

    /** id => parent id of every active category. */
    private function categoryParents(): array
    {
        return ShopCache::remember('category-parents', 600, fn () => Category::active()->pluck('parent_category_id', 'id')->all());
    }

    private function buildCategoryCounts(): array
    {
        $own     = $this->products()->selectRaw('category_id, COUNT(*) as n')->groupBy('category_id')->pluck('n', 'category_id');
        $parents = $this->categoryParents();
        $tree    = [];

        foreach ($parents as $id => $parent) {
            $tree[$id] = 0;
        }
        foreach ($own as $categoryId => $n) {
            // add the count to the category and to every ancestor
            for ($guard = 0, $id = $categoryId; $id && $guard < 10; $guard++, $id = $parents[$id] ?? null) {
                $tree[$id] = ($tree[$id] ?? 0) + $n;
            }
        }

        return ['own' => $own->all(), 'tree' => $tree];
    }

    /** The category and everything below it. */
    private function withChildren(int $id): array
    {
        $parents = $this->categoryParents();
        $ids     = [$id];

        for ($i = 0; $i < count($ids); $i++) {
            foreach ($parents as $child => $parent) {
                if ((int) $parent === $ids[$i] && !in_array($child, $ids, true)) {
                    $ids[] = $child;
                }
            }
        }

        return $ids;
    }

    protected function posts(): Builder
    {
        return Blog::active()->where('is_published', 1)
            ->where(fn ($q) => $q->whereNull('publish_date')->orWhere('publish_date', '<=', now()))
            ->latest('id');
    }

    protected function postCard(Blog $post): array
    {
        return [
            'slug'    => $post->slug,
            'title'   => $post->title,
            'excerpt' => str(PlainText::line($post->short_description) ?: PlainText::line($post->content))->limit(140)->toString(),
            'image'   => $post->thumbnail_image,
            'date'    => $post->publish_date ?: $post->created_at?->toDateString(),
        ];
    }
}
