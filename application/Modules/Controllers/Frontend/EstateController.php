<?php

namespace Modules\Controllers\Frontend;

use App\Support\CurrentPackage;
use App\Support\Estate;
use App\Support\PlainText;
use App\Support\ShopCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Management\CMSManagement\BenefitCard\Database\Models\Model as BenefitCard;
use Modules\Management\CMSManagement\HeroSection\Database\Models\Model as HeroSection;
use Modules\Management\CMSManagement\Testimonial\Database\Models\Model as Testimonial;
use Modules\Management\EstateManagement\Agent\Database\Models\Model as Agent;
use Modules\Management\EstateManagement\Project\Database\Models\Model as Project;
use Modules\Management\EstateManagement\Property\Database\Models\Model as Property;
use Modules\Management\EstateManagement\PropertyType\Database\Models\Model as PropertyType;

/**
 * The website of one real estate company (Pages/Themes/Estate). Every query is scoped to the current company by the
 * models. Blog, FAQ, custom pages and the header/footer settings come from BusinessController.
 *
 * Projects, agents and the blog belong to bigger packages: a company that has not got them sees 404 and no menu link,
 * also when old rows are still there after a downgrade.
 */
class EstateController extends BusinessController
{
    private const PER_PAGE = 12;
    public const DEFAULT_BRAND = '#0f5c4d';

    private const SORTS = ['new' => ['id', 'desc'], 'price-low' => ['price', 'asc'], 'price-high' => ['price', 'desc'], 'size' => ['size_sqft', 'desc']];

    /* ───────────────────────────── pages ───────────────────────────── */

    public function home()
    {
        return $this->page('Home', ShopCache::remember('estate-home', 300, fn () => [
            'slides'       => HeroSection::active()->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', 'yes'))
                ->orderBy('display_order')->orderByDesc('id')->limit(5)
                ->get(['id', 'heading', 'subheading', 'description', 'button_text', 'button_link', 'background_image', 'image_alt_text']),
            'featured'     => $this->cards($this->offered()->orderByRaw("is_featured = 'yes' desc")->latest('id')->limit(6)),
            'types'        => $this->types(),
            'projects'     => $this->has('project') ? Project::active()->orderByRaw("is_featured = 'yes' desc")->orderBy('display_order')->latest('id')->limit(3)->get()->map(fn ($p) => $this->projectCard($p)) : [],
            'agents'       => $this->has('agent') ? $this->agentList(4) : [],
            'benefits'     => BenefitCard::active()->orderBy('display_order')->limit(4)->get(['id', 'title', 'description', 'icon', 'icon_image']),
            'testimonials' => Testimonial::active()->where('is_published', 1)->where('review_type', 'text')->orderBy('display_order')->limit(6)
                ->get(['id', 'customer_name', 'customer_location', 'customer_image', 'testimonial_text', 'rating']),
            'posts'        => $this->has('blog') ? $this->posts()->limit(3)->get()->map(fn ($post) => $this->postCard($post)) : [],
            'numbers'      => [
                'offered'  => $this->offered()->count(),
                'done'     => Property::active()->whereIn('availability', Estate::CLOSED)->count(),
                'projects' => $this->has('project') ? Project::active()->count() : 0,
                'agents'   => $this->has('agent') ? Agent::active()->count() : 0,
            ],
            'areas'        => $this->areas(),
        ]));
    }

    public function properties(Request $request)
    {
        // A search link may be old or typed by hand: what does not fit is left out instead of giving an error page
        $filters = array_filter(validator($request->query(), $rules = [
            'q'       => 'string|max:100',
            'purpose' => 'in:sale,rent',
            'type'    => 'string|max:60',
            'area'    => 'string|max:150',
            'beds'    => 'integer|min:1|max:20',
            'min'     => 'numeric|min:0',
            'max'     => 'numeric|min:0',
            'sort'    => 'in:' . implode(',', array_keys(self::SORTS)),
        ])->valid(), fn ($v, $k) => isset($rules[$k]) && is_scalar($v) && $v !== '', ARRAY_FILTER_USE_BOTH);

        $query = Property::active();
        if (isset($filters['q'])) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('location', 'like', $like)->orWhere('address', 'like', $like));
        }
        if (isset($filters['purpose'])) {
            $query->where('purpose', $filters['purpose']);
        }
        if (isset($filters['type'])) {
            $query->whereIn('property_type_id', PropertyType::active()->where('slug', $filters['type'])->select('id'));
        }
        if (isset($filters['area'])) {
            $query->where('location', $filters['area']);
        }
        if (isset($filters['beds'])) {
            $query->where('bedrooms', '>=', (int) $filters['beds']);
        }
        if (isset($filters['min'])) {
            $query->where('price', '>=', $filters['min']);
        }
        if (isset($filters['max'])) {
            $query->where('price', '<=', $filters['max']);
        }
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'new'];

        $page = $query->with('propertyTypeId')
            ->orderByRaw("availability in ('sold', 'rented')")          // what can still be had comes first
            ->orderByRaw("$column is null")->orderBy($column, $direction)->orderByDesc('id')
            ->paginate(self::PER_PAGE)->setPath('/properties')->appends($filters);

        return $this->page('Properties', [
            'filters'    => (object) $filters,
            'properties' => ShopCache::plain($page->through(fn ($p) => $this->propertyCard($p))),
        ] + ShopCache::remember('estate-filters', 300, fn () => ['types' => $this->types(), 'areas' => $this->areas()]));
    }

    public function property(string $slug)
    {
        return $this->page('Property', ShopCache::remember('estate-property', 180, function () use ($slug) {
            $p = Property::active()->with(['propertyTypeId', 'projectId', 'agentId'])->where('slug', $slug)->firstOrFail();
            $agent   = $this->has('agent') && $p->agentId?->status === 'active' ? $this->agentCard($p->agentId) : null;
            $project = $this->has('project') && $p->projectId?->status === 'active' ? $p->projectId->only(['slug', 'title']) : null;

            return [
                'property' => $this->propertyCard($p) + [
                    'images'      => $this->images($p),
                    'address'     => $p->address,
                    'balconies'   => $p->balconies,
                    'floor'       => $p->floor_no,
                    'parking'     => $p->parking,
                    'facing'      => $p->facing,
                    'short'       => PlainText::line($p->short_description),
                    'description' => $p->description,
                    'features'    => Estate::lines($p->features),
                    'video'       => $p->video_link,
                    'map'         => Estate::link($p->map),
                ],
                'agent'   => $agent,
                'project' => $project,
                'similar' => $this->cards($this->offered()->whereKeyNot($p->id)->where('purpose', $p->purpose)
                    ->orderByRaw('property_type_id <=> ? desc', [$p->property_type_id])->latest('id')->limit(3)),
            ];
        }, [$slug]));
    }

    public function projects()
    {
        $this->need('project');

        return $this->page('Projects', ShopCache::remember('estate-projects', 300, fn () => [
            'projects' => Project::active()->orderBy('display_order')->latest('id')->limit(100)->get()->map(fn ($p) => $this->projectCard($p)),
        ]));
    }

    public function project(string $slug)
    {
        $this->need('project');

        return $this->page('Project', ShopCache::remember('estate-project', 180, function () use ($slug) {
            $p = Project::active()->where('slug', $slug)->firstOrFail();

            return [
                'project'    => $this->projectCard($p) + [
                    'images'      => $this->images($p),
                    'address'     => $p->address,
                    'land'        => $p->land_area,
                    'floors'      => $p->total_floors,
                    'description' => $p->description,
                    'features'    => Estate::lines($p->features),
                    'video'       => $p->video_link,
                    'map'         => Estate::link($p->map),
                    'brochure'    => $p->brochure,
                ],
                'properties' => $this->cards(Property::active()->where('project_id', $p->id)->orderByRaw("availability in ('sold', 'rented')")->latest('id')->limit(12)),
            ];
        }, [$slug]));
    }

    public function agents()
    {
        $this->need('agent');

        return $this->page('Agents', ['agents' => ShopCache::remember('estate-agents', 300, fn () => $this->agentList(100))]);
    }

    public function blog()
    {
        $this->need('blog');

        return parent::blog();
    }

    public function post(string $slug)
    {
        $this->need('blog');

        return parent::post($slug);
    }

    public function customPage(string $slug)
    {
        $this->need('custom-page');

        return parent::customPage($slug);
    }

    public function contact()
    {
        return $this->page('Contact', []);
    }

    /** The forms of the website: contact, "ask about this property", "book a visit". Read under Inquiries in the panel. */
    public function sendInquiry(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:150',
            'phone'        => ['required', 'string', 'max:30', 'regex:/^\+?[\d\s\-()]{6,29}$/'],
            'email'        => 'nullable|email|max:100',
            'inquiry_type' => ['nullable', Rule::in(['general', 'visit', 'price', 'booking'])],
            'visit_date'   => 'nullable|date|after_or_equal:today|before:+1 year',
            'message'      => 'nullable|string|max:2000',
            'property'     => 'nullable|string|max:60',
            'project'      => 'nullable|string|max:60',
        ]);

        // the hidden field is only seen by robots: they get the same answer and nothing is kept
        if (!$request->filled('website')) {
            $property = empty($data['property']) ? null : Property::active()->where('slug', $data['property'])->first(['id', 'project_id']);
            $project  = empty($data['project']) ? null : Project::active()->where('slug', $data['project'])->value('id');

            Estate::newLead([
                'name'         => $data['name'],
                'phone'        => $data['phone'],
                'email'        => $data['email'] ?? null,
                'inquiry_type' => $data['inquiry_type'] ?? 'general',
                'visit_date'   => $data['visit_date'] ?? null,
                'message'      => isset($data['message']) ? e($data['message']) : null,      // the panel shows this box in an HTML editor
                'property_id'  => $property?->id,
                'project_id'   => $project ?? $property?->project_id,
            ]);
        }

        return back();
    }

    /* ───────────────────────────── helpers ───────────────────────────── */

    protected function page(string $name, array $props)
    {
        return Inertia::render("Themes/Estate/$name", $props + ['shop' => $this->shopInfo()]);
    }

    protected function shopInfo(): array
    {
        return ShopCache::remember('estate-info', 600, function () {
            $info = parent::shopInfo();
            $info['theme']['brand'] = $info['theme']['brand'] === parent::DEFAULT_BRAND ? self::DEFAULT_BRAND : $info['theme']['brand'];
            $info['has_blog']     = $this->has('blog') && $info['has_blog'];
            $info['has_projects'] = $this->has('project') && Project::active()->exists();
            $info['has_agents']   = $this->has('agent') && Agent::active()->exists();
            $info['pages']        = $this->has('custom-page') ? $info['pages'] : [];
            unset($info['categories'], $info['popup']);

            return $info;
        });
    }

    /** Is this module in the company's package? */
    private function has(string $module): bool
    {
        return CurrentPackage::allows($module . '-view');
    }

    private function need(string $module): void
    {
        abort_unless($this->has($module), 404);
    }

    /** What can still be bought or rented */
    private function offered(): Builder
    {
        return Property::active()->where(fn ($q) => $q->whereNull('availability')->orWhereNotIn('availability', Estate::CLOSED));
    }

    protected function cards(Builder $query): \Illuminate\Support\Collection
    {
        return $query->with('propertyTypeId')->get()->map(fn ($p) => $this->propertyCard($p));
    }

    private function propertyCard(Property $p): array
    {
        return [
            'slug'         => $p->slug,
            'title'        => $p->title,
            'image'        => $p->cover_image ?: (Estate::pictures($p->gallery)[0] ?? null),
            'type'         => $p->propertyTypeId?->name,
            'purpose'      => $p->purpose ?: 'sale',
            'availability' => $p->availability ?: 'available',
            'featured'     => $p->is_featured === 'yes',
            'price'        => $p->price,
            'price_note'   => $p->price_note,
            'location'     => $p->location,
            'size'         => $p->size_sqft,
            'land'         => $p->land_size,
            'beds'         => $p->bedrooms,
            'baths'        => $p->bathrooms,
        ];
    }

    private function projectCard(Project $p): array
    {
        return [
            'slug'     => $p->slug,
            'title'    => $p->title,
            'image'    => $p->cover_image ?: (Estate::pictures($p->gallery)[0] ?? null),
            'stage'    => $p->project_stage ?: 'ongoing',
            'location' => $p->location,
            'units'    => $p->total_units,
            'handover' => $p->handover_date ? substr((string) $p->handover_date, 0, 10) : null,
            'price'    => $p->starting_price,
            'short'    => str(PlainText::line($p->short_description))->limit(160)->toString(),
        ];
    }

    private function agentList(int $limit): \Illuminate\Support\Collection
    {
        return Agent::active()->orderBy('display_order')->orderBy('id')->limit($limit)->get()->map(fn ($a) => $this->agentCard($a));
    }

    private function agentCard(Agent $a): array
    {
        $whatsapp = preg_replace('/\D+/', '', (string) $a->whatsapp);

        return [
            'name'        => $a->name,
            'designation' => $a->designation,
            'photo'       => $a->photo,
            'phone'       => $a->phone,
            'whatsapp'    => preg_match('/^01\d{9}$/', $whatsapp) ? '88' . $whatsapp : ($whatsapp ?: null),
            'email'       => $a->email,
            'bio'         => PlainText::line($a->bio),
            'facebook'    => $a->facebook,
            'linkedin'    => $a->linkedin,
        ];
    }

    /** Cover first, then the gallery, each picture once */
    private function images($row): array
    {
        return array_values(array_unique(array_filter([$row->cover_image, ...Estate::pictures($row->gallery)])));
    }

    /** Kinds of property that have something on offer */
    private function types(): \Illuminate\Support\Collection
    {
        $counts = $this->offered()->whereNotNull('property_type_id')->selectRaw('property_type_id, count(*) as n')->groupBy('property_type_id')->pluck('n', 'property_type_id');

        return PropertyType::active()->orderBy('display_order')->orderBy('id')->get()
            ->map(fn ($t) => ['slug' => $t->slug, 'name' => $t->name, 'icon' => $t->icon, 'image' => $t->image, 'count' => $counts[$t->id] ?? 0])
            ->filter(fn ($t) => $t['count'] > 0)->values();
    }

    private function areas(): \Illuminate\Support\Collection
    {
        return Property::active()->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')->limit(200)->pluck('location');
    }
}
