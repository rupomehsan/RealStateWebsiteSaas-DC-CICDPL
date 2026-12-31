<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Modules\Management\UserManagement\Role\Database\Models\Permission;

/**
 * The role form: the permissions a role can be given in the current package, each with the
 * part of the admin panel it belongs to (`group`) and the page within that part (`sub`).
 */
final class RoleAreas
{
    /** Module => part of the menu it is in. The same words in every package. */
    private const PARTS = [
        'dashboard' => 'Dashboard',
        'property' => 'Real estate', 'property-type' => 'Real estate', 'project' => 'Real estate', 'agent' => 'Real estate', 'inquiry' => 'Inquiries',
        'hero-section' => 'Website', 'benefit-card' => 'Website', 'testimonial' => 'Website', 'f-a-q' => 'Website', 'about-page' => 'Website',
        'terms-and-policy' => 'Website', 'custom-page' => 'Website', 'outlet' => 'Website', 'video-gallery' => 'Website',
        'blog' => 'Blog', 'blog-category' => 'Blog', 'blog-tag' => 'Blog', 'blog-writer' => 'Blog',
        'user' => 'User Management', 'role' => 'User Management', 'settings' => 'Settings', 'billing' => 'Billing & plan',
    ];

    /** Left over from the old panel: these have no page any more */
    private const DEAD = ['credential', 'note', 'todo', 'contact'];

    private const ACTIONS = ['view', 'details', 'create', 'edit', 'delete', 'publish', 'manage', 'import'];

    /** Permissions a role can really use in this package */
    public static function permissions(): Collection
    {
        return Permission::active()->orderBy('id')->get(['id', 'name', 'slug', 'category'])
            ->filter(fn ($p) => CurrentPackage::allows($p->slug) && !in_array(CurrentPackage::moduleOf($p->slug), self::DEAD, true))
            ->values();
    }

    /** @return array<int, array{id: int, name: string, slug: string, module: string, group: string, sub: string}> */
    public static function rows(): array
    {
        $all   = self::permissions();
        $pages = $all->filter(fn ($p) => str_ends_with($p->slug, '-view'))
            ->mapWithKeys(fn ($p) => [CurrentPackage::moduleOf($p->slug) => preg_replace('/^View /', '', $p->name)]);

        return $all->map(function ($p) use ($pages) {
            $module = CurrentPackage::moduleOf($p->slug);

            return [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'module' => $module,
                'group' => self::PARTS[$module] ?? ($p->category ?: 'Other'),
                'sub'   => $pages[$module] ?? ucfirst(str_replace('-', ' ', $module)),
            ];
        })->sort(fn ($a, $b) => self::place($a) <=> self::place($b))->values()->all();
    }

    /** In the order of PARTS; a page that is not in it comes just before the settings */
    private static function place(array $row): array
    {
        $parts = array_values(array_unique(self::PARTS));
        $group = array_search($row['group'], $parts, true);
        $page  = array_search($row['module'], array_keys(self::PARTS), true);
        $does  = array_search(last(explode('-', $row['slug'])), self::ACTIONS, true);

        return [$group === false ? array_search('Settings', $parts, true) - 0.5 : $group, $row['group'], $page === false ? 99 : $page, $row['sub'], $does === false ? 99 : $does];
    }

    /** Ids from the form: only ones of this package, and never a way to change something one cannot see. */
    public static function clean(mixed $ids): array
    {
        $ids = collect(is_array($ids) ? $ids : [])->map(fn ($id) => (int) $id);

        return self::permissions()->pluck('id')->intersect($ids)->values()->all();
    }
}
