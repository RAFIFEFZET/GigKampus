<?php

namespace App\Services\Admin;

use App\Enums\ReportStatus;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Gig;
use App\Models\Report;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ModerationTable
{
    public const STATUS_FILTERS = [
        'gig' => ['all' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif', 'suspended' => 'Disuspend'],
        'request' => ['all' => 'Semua status', 'open' => 'Terbuka', 'ordered' => 'Dipesan', 'closed' => 'Ditutup', 'hidden' => 'Disembunyikan'],
        'review' => ['all' => 'Semua status', 'visible' => 'Tayang', 'hidden' => 'Disembunyikan'],
        'account' => ['all' => 'Semua status', 'active' => 'Aktif', 'suspended' => 'Disuspend'],
    ];

    public static function items(string $section): Builder
    {
        return match ($section) {
            'gig' => Gig::query(),
            'request' => ServiceRequest::query(),
            'review' => Review::query(),
            'account' => User::query(),
            default => abort(404),
        };
    }

    public function listing(
        Admin $admin, string $section, string $search, string $status,
        string $category, string $rating, string $verification,
    ): Builder {
        $query = $this->withContext(self::items($section), $section, $admin);
        if ($status !== 'all' && isset(self::STATUS_FILTERS[$section][$status])) {
            $this->filterStatus($query, $section, $status);
        }
        if (in_array($section, ['gig', 'request'], true)
            && $id = filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $query->where('category_id', $id);
        }
        if ($section === 'review' && in_array($rating, ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $rating);
        }
        if ($section === 'account' && in_array($verification, ['verified', 'unverified'], true)) {
            $query->where('is_verified', $verification === 'verified');
        }

        $keyword = mb_substr(trim($search), 0, 150);
        if ($keyword !== '') {
            $pattern = '%'.addcslashes($keyword, '\\%_').'%';
            $query->where(function (Builder $matches) use ($section, $pattern, $keyword): void {
                match ($section) {
                    'gig', 'request' => $matches->where('title', 'ilike', $pattern)->orWhere('description', 'ilike', $pattern)
                        ->orWhereHas($section === 'gig' ? 'seller' : 'buyer', fn ($owner) => $owner->where('name', 'ilike', $pattern))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'ilike', $pattern)),
                    'review' => $matches->where('comment', 'ilike', $pattern)
                        ->orWhereHas('reviewer', fn ($person) => $person->where('name', 'ilike', $pattern))
                        ->orWhereHas('seller', fn ($person) => $person->where('name', 'ilike', $pattern)),
                    'account' => $matches->where('name', 'ilike', $pattern)->orWhere('email', 'ilike', $pattern)->orWhere('nim', 'ilike', $pattern),
                };
                $id = filter_var(ltrim($keyword, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $matches->orWhereKey($id);
                    if ($section === 'review') {
                        $matches->orWhere('order_id', $id);
                    }
                }
            });
        }

        return $query;
    }

    public function counts(): array
    {
        return [
            'gig' => Gig::query()->count(),
            'request' => ServiceRequest::query()->count(),
            'review' => Review::query()->count(),
            'account' => User::query()->count(),
        ];
    }

    public function latestReasons(string $table, array $ids): Collection
    {
        return AuditLog::query()->where('entity_type', $table)->whereIn('entity_id', $ids)
            ->whereNotNull('actor_admin_id')->whereNotNull('reason')
            ->selectRaw('DISTINCT ON (entity_id) entity_id, reason, occurred_at')
            ->orderBy('entity_id')->orderByDesc('occurred_at')->orderByDesc('id')->get()->keyBy('entity_id');
    }

    private function withContext(Builder $query, string $section, Admin $admin): Builder
    {
        return match ($section) {
            'gig' => $query->with(['seller:id,name', 'category:id,name'])->withCount('reports'),
            'request' => $query->with(['buyer:id,name', 'category:id,name'])->withCount('reports'),
            'review' => $query->with([
                'reviewer:id,name', 'seller:id,name', 'order:id,category_name_snapshot',
                'reports' => fn ($reports) => $reports->where('status', ReportStatus::Pending)
                    ->where(fn ($query) => $query->whereNull('handled_by_admin_id')->orWhere('handled_by_admin_id', $admin->id))
                    ->orderByRaw('handled_by_admin_id IS NULL')->orderBy('id'),
            ])->withCount('reports'),
            'account' => $query->addSelect(['reports_count' => Report::query()->selectRaw('count(*)')->where(function (Builder $reports): void {
                $reports->whereColumn('reporter_id', 'users.id')
                    ->orWhereHas('gig', fn (Builder $gig) => $gig->whereColumn('seller_id', 'users.id'))
                    ->orWhereHas('serviceRequest', fn (Builder $request) => $request->whereColumn('buyer_id', 'users.id'))
                    ->orWhereHas('review', fn (Builder $review) => $review->whereColumn('reviewer_id', 'users.id')->orWhereColumn('seller_id', 'users.id'))
                    ->orWhereHas('chatRoom', fn (Builder $room) => $room->whereColumn('buyer_id', 'users.id')->orWhereColumn('seller_id', 'users.id'))
                    ->orWhereHas('order', fn (Builder $order) => $order->whereColumn('buyer_id', 'users.id')->orWhereColumn('seller_id', 'users.id'));
            })]),
        };
    }

    private function filterStatus(Builder $query, string $section, string $status): void
    {
        match ($section) {
            'gig' => $query->where('status', $status),
            'request' => $status === 'hidden'
                ? $query->where('is_hidden', true)
                : $query->where('is_hidden', false)->where('status', $status),
            'review' => $query->where('is_hidden', $status === 'hidden'),
            'account' => $query->where('is_suspended', $status === 'suspended'),
        };
    }
}
