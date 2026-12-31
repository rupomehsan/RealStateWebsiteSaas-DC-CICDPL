<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Pages of the admin lists that write their own rows (resources/js/backend/shared/components/list) */
class Pager
{
    /** "Rows per page" of the reader */
    public static function size(Request $request, int $usual = 10): int
    {
        $asked = (int) $request->input('limit');

        return $asked >= 1 && $asked <= 100 ? $asked : $usual;
    }

    /** `list` is what the shared pagination component reads */
    public static function info(LengthAwarePaginator $page): array
    {
        return ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total(),
            'list' => ['from' => $page->firstItem(), 'to' => $page->lastItem(), 'total' => $page->total(), 'per_page' => $page->perPage(), 'links' => $page->linkCollection()->all()]];
    }
}
