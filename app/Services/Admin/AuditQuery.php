<?php

namespace App\Services\Admin;

use App\Enums\ActorType;
use App\Models\Admin;
use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class AuditQuery
{
    public function listing(
        Admin $admin, string $search, string $actorType, string $entityType, string $action,
        string $orderId, string $dateFrom, string $dateTo,
    ): Builder {
        $query = AuditLog::query()->select([
            'id', 'occurred_at', 'actor_type', 'actor_user_id', 'actor_admin_id', 'action', 'entity_type', 'entity_id',
            'order_id', 'report_id', 'before_data', 'after_data', 'reason',
        ])->with(['actorUser:id,name', 'actorAdmin:id,name', 'report:id,handled_by_admin_id']);
        if ($actor = ActorType::tryFrom($actorType)) {
            $query->where('actor_type', $actor);
        }
        foreach (['entity_type' => $entityType, 'action' => $action] as $column => $value) {
            if ($value !== '') {
                $query->where($column, $value);
            }
        }
        if ($orderId !== '') {
            $query->where('order_id', filter_var($orderId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        }
        foreach (['>=' => $dateFrom, '<' => $dateTo] as $operator => $date) {
            if (CarbonImmutable::canBeCreatedFromFormat($date, '!Y-m-d')) {
                $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta');
                $query->where('occurred_at', $operator, ($operator === '<' ? $day->addDay() : $day)->toIso8601String());
            }
        }

        $term = mb_substr(trim($search), 0, 150);
        if ($term !== '') {
            $pattern = '%'.addcslashes($term, '\\%_').'%';
            $query->where(function (Builder $query) use ($term, $pattern, $admin): void {
                $query->where('action', 'ilike', $pattern)->orWhere('entity_type', 'ilike', $pattern)
                    ->orWhere(fn ($reason) => $reason->where('reason', 'ilike', $pattern)
                        ->where(fn ($context) => $context->whereNull('report_id')->orWhereHas('report', fn ($report) => $report
                            ->whereNull('handled_by_admin_id')->orWhere('handled_by_admin_id', $admin->id))))
                    ->orWhereHas('actorUser', fn (Builder $actor) => $actor->where('name', 'ilike', $pattern))
                    ->orWhereHas('actorAdmin', fn (Builder $actor) => $actor->where('name', 'ilike', $pattern));
                $id = filter_var(ltrim($term, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $query->orWhereKey($id)->orWhere('entity_id', $id)->orWhere('order_id', $id)->orWhere('report_id', $id);
                }
            });
        }

        return $query;
    }

    public function changes(AuditLog $event): array
    {
        $before = $this->publicState($event->entity_type, $event->before_data);
        $after = $this->publicState($event->entity_type, $event->after_data);
        foreach (array_intersect_key($before, $after) as $key => $value) {
            if ($value === $after[$key]) {
                unset($before[$key], $after[$key]);
            }
        }

        return array_map(
            fn ($data) => json_encode((object) $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ['Sebelum' => $before, 'Sesudah' => $after],
        );
    }

    private function publicState(string $entity, mixed $snapshot): array
    {
        // Some writers record whole model snapshots. Only expose scalar transaction metadata.
        $keys = [
            'status', 'stage_version', 'version', 'cancellation_status', 'payment_status', 'payment_method',
            'refund_status', 'seller_review_status', 'decision_code', 'report_type', 'transaction_type',
            'is_active', 'is_suspended', 'is_hidden', 'is_verified', 'rating', 'revision_no', 'attempt_no',
            'late', 'bank_transfer', 'qris', 'parties_ready', 'seller_evidence_reviewed',
        ];
        $keys = array_merge($keys, match ($entity) {
            'categories' => ['name'],
            'gigs' => ['title', 'base_price', 'delivery_days', 'max_revisions', 'category_id'],
            'service_requests' => ['title', 'category_id', 'budget_min', 'budget_max', 'deadline_date'],
            default => [],
        });

        return array_filter(
            array_intersect_key(is_array($snapshot) ? $snapshot : [], array_flip($keys)),
            static fn ($value) => is_scalar($value) || $value === null,
        );
    }
}
