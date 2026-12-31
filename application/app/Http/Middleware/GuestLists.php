<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The storefront reads some lists (products, categories, home page parts) from the same addresses as the admin
 * tables. A visitor without a login gets the visitor's side of them: active rows, a sane number of them, sorted
 * by a harmless column, and never what the shop paid for its goods.
 */
class GuestLists
{
    private const SORTS   = ['id', 'created_at', 'updated_at', 'name', 'title', 'category_name', 'display_order', 'sort_order', 'position', 'regular_price', 'sales_price', 'price', 'price_from', 'is_featured'];
    private const MAX     = 200;
    private const PRIVATE = ['avg_cost_price', 'last_purchase_price', 'average_costing_price', 'cost', 'unit_cost', 'low_stock', 'creator', 'store_id'];

    public function handle(Request $request, Closure $next): mixed
    {
        if (!$request->isMethod('GET') || !$request->is('api/v1/*') || !tenancy()->check() || auth('api')->check()) {
            return $next($request);
        }

        $query = $request->query;
        $query->remove('fields');
        if ($query->has('status')) {
            $query->set('status', 'active');
        }
        $all = $query->all();
        if (isset($all['limit'])) {
            $query->set('limit', min(self::MAX, max(1, is_scalar($all['limit']) ? (int) $all['limit'] : 10)));
        }
        if (isset($all['sort_by_col']) && !in_array($all['sort_by_col'], self::SORTS, true)) {
            $query->remove('sort_by_col');
        }
        if (isset($all['sort_type']) && !in_array($all['sort_type'], ['asc', 'desc'], true)) {
            $query->remove('sort_type');
        }
        $request->server->set('QUERY_STRING', http_build_query($query->all()));   // page links and cache keys follow

        $response = $next($request);
        $body     = $this->body($response);

        return $body === null ? $response : $response->setContent(json_encode($this->clean($body), JSON_UNESCAPED_SLASHES));
    }

    private function body(mixed $response): ?array
    {
        if (!$response instanceof JsonResponse && !str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return null;
        }
        $body = json_decode((string) $response->getContent(), true);

        return is_array($body) ? $body : null;
    }

    private function clean(array $rows): array
    {
        foreach ($rows as $key => $value) {
            if (is_string($key) && in_array($key, self::PRIVATE, true)) {
                unset($rows[$key]);
            } elseif (is_array($value)) {
                $rows[$key] = $this->clean($value);
            }
        }

        return $rows;
    }
}
