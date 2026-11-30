<?php

namespace App\Services\Admin;

use App\Enums\KtmVerificationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\KtmVerificationRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class Dashboard
{
    public function badgeCounts(Admin $admin): array
    {
        $counts = DB::query()
            ->selectSub(KtmVerificationRequest::where('status', KtmVerificationStatus::PendingReview)->selectRaw('count(*)'), 'ktm')
            ->selectSub(Report::where('status', ReportStatus::Pending)->selectRaw('count(*)'), 'reports')
            ->selectSub($admin->notifications()->whereNull('read_at')->getQuery()->selectRaw('count(*)'), 'inbox')
            ->first();

        return array_map('intval', (array) $counts);
    }

    public function overview(Admin $admin): array
    {
        $counts = $this->badgeCounts($admin) + [
            'students' => User::count(),
            'verifiedStudents' => User::where('is_verified', true)->count(),
            'activeOrders' => Order::whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled])->count(),
            'verifiedValue' => (int) Payment::where('status', PaymentStatus::Verified)->sum('amount'),
            'disputes' => Order::where('status', OrderStatus::Disputed)->count(),
        ];

        $priorityReports = Report::where('status', ReportStatus::Pending)
            ->where(fn (Builder $query) => $query->whereNull('handled_by_admin_id')->orWhere('handled_by_admin_id', $admin->id))
            ->withExists(['clarifications as overdue' => fn (Builder $query) => $query
                ->where('due_at', '<', now())->whereDoesntHave('responses')])
            ->orderByDesc('overdue')->oldest('created_at')->orderBy('id')->limit(5)->get();

        $priorityKtm = KtmVerificationRequest::where('status', KtmVerificationStatus::PendingReview)
            ->oldest('submitted_at')->orderBy('id')->limit(5)->get(['id', 'name_snapshot', 'submitted_at']);

        $latestAudit = AuditLog::with(['actorAdmin:id,name', 'actorUser:id,name'])
            ->latest('occurred_at')->latest('id')->limit(8)
            ->get(['id', 'occurred_at', 'action', 'entity_type', 'entity_id', 'actor_admin_id', 'actor_user_id']);

        return compact('counts', 'priorityReports', 'priorityKtm', 'latestAudit');
    }
}
