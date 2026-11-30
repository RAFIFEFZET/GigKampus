<?php

namespace App\Services\Admin;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;

final class CategoryQuery
{
    public function listing(string $search, string $status): Builder
    {
        $query = Category::query()->withCount(['gigs', 'serviceRequests']);
        $keyword = mb_substr(trim($search), 0, 150);

        if ($keyword !== '') {
            $query->where('name', 'ilike', '%'.addcslashes($keyword, '\\%_').'%');
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        return $query;
    }
}
