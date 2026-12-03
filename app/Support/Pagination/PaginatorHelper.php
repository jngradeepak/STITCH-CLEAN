<?php

namespace App\Support\Pagination;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PaginatorHelper
{
    /**
     * Resolve a validated per-page size from the request.
     *
     * @param  array<int, int>  $allowed
     */
    public static function resolvePerPage(
        Request $request,
        int $default = 20,
        string $param = 'per_page',
        array $allowed = [10, 20, 50, 100]
    ): int {
        $perPage = $request->integer($param, $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }

    /**
     * Paginate an in-memory collection while preserving query parameters.
     *
     * @template TKey of array-key
     * @template TValue
     *
     * @param  Collection<TKey, TValue>  $items
     */
    public static function paginateCollection(
        Collection $items,
        int $perPage,
        Request $request,
        string $pageName = 'page'
    ): LengthAwarePaginator {
        $page = max(1, $request->integer($pageName, 1));
        $total = $items->count();
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return (new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }
}
