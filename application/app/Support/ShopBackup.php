<?php

namespace App\Support;

use App\Tenancy\TenantData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/** What a shop owner can take home: the uploaded pictures by kind, and lists that open in Excel. (All data in one file: TenantData::export) */
final class ShopBackup
{
    /** Kind => [folders below the shop's upload folder, tables whose rows may show a picture that came with the shop] */
    private const KINDS = [
        'products'   => [['product'], ['products', 'product_combinations']],
        'categories' => [['ProductManagement/ProductCategory'], ['product_categories']],
        'brands'     => [['ProductManagement/Brand', 'ProductManagement/Flag'], ['brands', 'flags']],
        'banners'    => [['CMSManagement/HeroSection', 'CMSManagement/Banner', 'WebsiteManagement/PromotionalBanner', 'WebsiteManagement/SideBanner'], ['hero_sections', 'banners', 'promotional_banners', 'side_banners']],
        'blog'       => [['BlogManagement'], ['blogs', 'blog_categories', 'blog_writers']],
        'users'      => [['users'], ['users']],
        'tickets'    => [['CrmManagement/SupportTicket'], []],
        'other'      => [[], ['testimonials', 'about_pages', 'outlets', 'custom_pages', 'terms_and_policies', 'content_management_settings']],
    ];

    public static function kinds(): array
    {
        return array_keys(self::KINDS);
    }

    /** @return array<string, string> name in the zip => file on the disk */
    public static function files(int $tenantId, string $kind = 'all'): array
    {
        if ($kind === 'all') {
            return array_merge(...array_map(fn ($k) => self::files($tenantId, $k), self::kinds()));
        }

        [$folders, $tables] = self::KINDS[$kind];
        $dir   = TenantData::uploadDir($tenantId);
        $named = array_merge(...array_column(self::KINDS, 0));
        $below = fn (string $name, array $list) => (bool) array_filter($list, fn ($folder) => str_starts_with($name, $folder . '/'));
        $found = [];
        foreach (File::isDirectory($dir) ? File::allFiles($dir) : [] as $file) {
            $name = str_replace('\\', '/', $file->getRelativePathname());
            if ($kind === 'other' ? !$below($name, $named) : $below($name, $folders)) {
                $found[$name] = $file->getPathname();
            }
        }

        return $found + self::shared($tenantId, $tables);
    }

    /** Pictures the shop started with live in a folder all shops share: only the ones this shop shows */
    private static function shared(int $tenantId, array $tables): array
    {
        $root  = realpath(public_path('uploads'));
        $found = [];
        foreach ($root ? $tables : [] as $table) {
            if (!in_array($table, TenantData::tables(), true)) {
                continue;
            }
            foreach (DB::table($table)->where('tenant_id', $tenantId)->orderBy('id')->cursor() as $row) {
                $text = str_replace('\\/', '/', implode("\n", array_filter((array) $row, 'is_string')));
                preg_match_all('#uploads/((?!tenants/)[\w\-./]+\.(?:jpe?g|png|webp|gif|avif|svg))#i', $text, $hits);
                foreach ($hits[1] as $name) {
                    $path = realpath($root . '/' . $name);
                    // never out of the folder, and never into the folder of another shop
                    if ($path && str_starts_with($path, $root . DIRECTORY_SEPARATOR) && !str_starts_with($path, $root . DIRECTORY_SEPARATOR . 'tenants')) {
                        $found[str_replace('\\', '/', substr($path, strlen($root) + 1))] = $path;
                    }
                }
            }
        }

        return $found;
    }

    /** How much there is of every kind */
    public static function pictures(int $tenantId): array
    {
        $files = array_combine(self::kinds(), array_map(fn ($kind) => self::files($tenantId, $kind), self::kinds()));
        $files = ['all' => array_merge(...array_values($files))] + $files;       // one picture can be of two kinds

        return array_map(fn ($kind, $list) => ['key' => $kind, 'count' => count($list), 'bytes' => (int) array_sum(array_map('filesize', $list))], array_keys($files), $files);
    }

    /** @param array<string, string> $files */
    public static function zip(string $name, array $files, array $texts = []): string
    {
        File::ensureDirectoryExists(storage_path('app/exports'));
        $path = storage_path('app/exports/' . $name . '-' . now()->format('Ymd-His') . '-' . Str::random(6) . '.zip');
        $zip  = new ZipArchive();
        abort_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) === true, 500);
        foreach ($files as $inside => $file) {
            $zip->addFile($file, $inside);
            $zip->setCompressionName($inside, ZipArchive::CM_STORE);       // pictures are packed already
        }
        foreach ($texts as $inside => $text) {
            $zip->addFromString($inside, $text);
        }
        abort_unless($zip->close(), 500);

        return $path;
    }

    /** @return array<string, string> file name => CSV that Excel opens with Bangla intact */
    public static function lists(int $tenantId): array
    {
        $of   = fn (string $table) => DB::table($table)->where("$table.tenant_id", $tenantId);
        $live = fn (string $table) => $of($table)->whereNull("$table.deleted_at")->orderBy("$table.id");

        return [
            'products.csv' => self::csv(
                ['Name', 'SKU', 'Category', 'Price', 'Discount price', 'Stock', 'Buying price', 'Status', 'Added on'],
                $live('products')->leftJoin('product_categories as c', 'c.id', '=', 'products.category_id')
                    ->select('products.name', 'products.sku', 'c.category_name', 'products.regular_price', 'products.sales_price', 'products.quantity', DB::raw('COALESCE(products.avg_cost_price, products.last_purchase_price) as cost'), 'products.status', 'products.created_at')
            ),
            'stock-by-size-and-colour.csv' => self::csv(
                ['Product', 'Size / colour', 'SKU', 'Barcode', 'Stock', 'Price if different', 'Discount price if different', 'Buying price'],
                $live('product_combinations')->join('products as p', 'p.id', '=', 'product_combinations.product_id')->whereNull('p.deleted_at')
                    ->select('p.name', 'product_combinations.options', 'product_combinations.sku', 'product_combinations.code', 'product_combinations.quantity', 'product_combinations.regular_price', 'product_combinations.sales_price', 'product_combinations.cost')
            ),
            'orders.csv' => self::csv(
                ['Order no.', 'Date', 'From', 'Customer', 'Phone', 'Address', 'Products', 'Delivery charge', 'Discount', 'Total', 'Paid by', 'Payment', 'Status'],
                $live('orders')->select('order_number', 'created_at', 'source', 'customer_name', 'customer_phone', 'delivery_address', 'subtotal', 'shipping_charge', 'discount_amount', 'total_amount', 'payment_method', 'payment_status', 'order_status')
            ),
            'sold-products.csv' => self::csv(
                ['Order no.', 'Date', 'Product', 'Size / colour', 'Pieces', 'Price', 'Total', 'Buying price'],
                $live('order_items')->join('orders as o', 'o.id', '=', 'order_items.order_id')->whereNull('o.deleted_at')
                    ->select('o.order_number', 'o.created_at', 'order_items.product_name', 'order_items.selected_attributes', 'order_items.quantity', 'order_items.unit_price', 'order_items.total_price', 'order_items.unit_cost')
            ),
            'customers.csv' => self::csv(
                ['Name', 'Phone', 'E-mail', 'Address', 'District', 'Orders so far', 'Spent so far', 'Since'],
                $live('customers')->select('name', 'phone_number', 'email', 'address', 'district',
                    DB::raw("COALESCE((SELECT NULLIF(COUNT(*), 0) FROM orders o WHERE o.customer_id = customers.id AND o.tenant_id = customers.tenant_id AND o.deleted_at IS NULL AND o.order_status NOT IN ('cancelled', 'returned')), total_orders) as total_orders"),
                    DB::raw("COALESCE((SELECT SUM(CASE WHEN o.order_status = 'delivered' THEN o.total_amount - COALESCE((SELECT SUM(r.amount) FROM sale_returns r WHERE r.order_id = o.id AND r.undone_at IS NULL), 0) ELSE 0 END) FROM orders o WHERE o.customer_id = customers.id AND o.tenant_id = customers.tenant_id AND o.deleted_at IS NULL AND o.order_status NOT IN ('cancelled', 'returned')), total_spent) as total_spent"),
                    'created_at')
            ),
            'purchases.csv' => self::csv(
                ['Purchase', 'Date', 'Product', 'Pieces', 'Buying price per piece', 'State'],
                $live('product_purchase_order_products')->join('product_purchase_orders as o', 'o.id', '=', 'product_purchase_order_products.product_purchase_order_id')->whereNull('o.deleted_at')
                    ->select('o.id', 'o.date', 'product_purchase_order_products.product_name', 'product_purchase_order_products.qty', 'product_purchase_order_products.purchase_price', 'o.order_status')
            ),
        ];
    }

    private static function csv(array $head, $query): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $head);
        foreach ($query->cursor() as $row) {
            fputcsv($out, array_map(self::cell(...), array_values((array) $row)));
        }
        rewind($out);

        return stream_get_contents($out);
    }

    /** {"Size":"52"} is written as "52"; a text a customer typed must not run as a formula in Excel */
    private static function cell(mixed $value): string
    {
        $value = (string) $value;
        $list  = in_array($value[0] ?? '', ['{', '['], true) ? json_decode($value, true) : null;
        if (is_array($list)) {
            $value = implode(' / ', array_filter($list, 'is_scalar'));
        }

        return preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value) ? "'" . $value : $value;
    }
}
