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
            'order_id', 'report_id', 'reason',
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
                    ->orWhereIn('action', $this->matchingLabels(ActivityLabels::ACTIONS, $term))
                    ->orWhereIn('entity_type', $this->matchingLabels(ActivityLabels::TARGETS, $term))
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

    private function matchingLabels(array $labels, string $term): array
    {
        return array_keys(array_filter($labels, fn (string $label): bool => mb_stripos($label, $term) !== false));
    }
}
