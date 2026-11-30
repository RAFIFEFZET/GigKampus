<?php

namespace App\Services\Admin;

use App\Enums\KtmVerificationStatus;
use App\Models\KtmVerificationRequest;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class KtmReviewQuery
{
    public function listing(string $search, string $status, string $dateFrom, string $dateTo): Builder
    {
        $query = KtmVerificationRequest::query()->select([
            'id', 'user_id', 'name_snapshot', 'ocr_nim_candidate', 'status',
            'submitted_at', 'reviewed_at', 'reviewed_by_admin_id',
        ])->with(['user:id,email', 'reviewedByAdmin:id,name']);

        if ($filter = KtmVerificationStatus::tryFrom($status)) {
            $query->where('status', $filter);
        }

        foreach ([[$dateFrom, '>='], [$dateTo, '<']] as [$value, $operator]) {
            if (! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Jakarta'));
            if ($date && $date->format('Y-m-d') === $value && $date->format('Y') !== '0000') {
                $boundary = $operator === '<' ? $date->modify('+1 day') : $date;
                $query->where('submitted_at', $operator, $boundary->format(DATE_ATOM));
            }
        }

        $keyword = mb_substr(trim($search), 0, 150);
        if ($keyword !== '') {
            $pattern = '%'.addcslashes($keyword, '\\%_').'%';
            $query->where(fn (Builder $matches) => $matches
                ->where('name_snapshot', 'ilike', $pattern)
                ->orWhere('ocr_nim_candidate', 'ilike', $pattern)
                ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'ilike', $pattern)));
        }

        return $query;
    }

    public function history(KtmVerificationRequest $verification): LengthAwarePaginator
    {
        return KtmVerificationRequest::query()
            ->where('user_id', $verification->user_id)
            ->whereKeyNot($verification->id)
            ->latest('submitted_at')->latest('id')
            ->paginate(10, ['id', 'status', 'submitted_at', 'review_reason', 'ocr_error']);
    }
}
