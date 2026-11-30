<?php

namespace App\Services\Admin;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Admin;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;

final class ReportQueue
{
    public function listing(
        Admin $admin, string $scope, string $search, string $type, string $category,
        string $status, string $handler, string $dateFrom, string $dateTo,
    ): Builder {
        $query = Report::query()->with(['reporter:id,name', 'handledByAdmin:id,name'])
            ->withExists(['clarifications as overdue' => fn (Builder $clarifications) => $clarifications
                ->where('due_at', '<', now())->whereDoesntHave('responses')]);
        if ($scope === 'history') {
            $query->where('status', '!=', ReportStatus::Pending);
        } elseif ($scope !== 'all') {
            $query->where('status', ReportStatus::Pending);
        }
        if ($scope === 'mine' || $handler === 'mine') {
            $query->where('handled_by_admin_id', $admin->id);
        }
        if ($handler === 'unassigned') {
            $query->whereNull('handled_by_admin_id');
        } elseif ($handler === 'assigned') {
            $query->whereNotNull('handled_by_admin_id');
        }
        if ($type = ReportType::tryFrom($type)) {
            $query->where('report_type', $type);
        }
        if ($category = ReportCategory::tryFrom($category)) {
            $query->where('category', $category);
        }
        if ($status = ReportStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        foreach ([[$dateFrom, '>='], [$dateTo, '<']] as [$value, $operator]) {
            if (! preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}\z/', $value)) {
                continue;
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('Asia/Jakarta'));
            if ($date && $date->format('Y-m-d') === $value) {
                $boundary = $operator === '<' ? $date->modify('+1 day') : $date;
                $query->where('created_at', $operator, $boundary->format(DATE_ATOM));
            }
        }

        $keyword = mb_substr(trim($search), 0, 150);
        if ($keyword !== '') {
            $pattern = '%'.addcslashes($keyword, '\\%_').'%';
            $id = filter_var(ltrim($keyword, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $query->where(function (Builder $matches) use ($admin, $pattern, $id): void {
                $matches->whereHas('reporter', fn ($person) => $person->where('name', 'ilike', $pattern))
                    ->orWhereHas('handledByAdmin', fn ($person) => $person->where('name', 'ilike', $pattern))
                    ->orWhere(fn ($details) => $details->where('description', 'ilike', $pattern)
                        ->where(fn ($access) => $access->whereNull('handled_by_admin_id')->orWhere('handled_by_admin_id', $admin->id)));
                if ($id !== false) {
                    $matches->orWhereKey($id);
                }
            });
        }

        return $query;
    }
}
