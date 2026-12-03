<?php

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class NotificationQuery
{
    public function listing(Admin $admin, string $search, string $type, string $readStatus): Builder
    {
        $query = $admin->notifications()->getQuery();
        $keyword = mb_substr(trim($search), 0, 150);
        if ($keyword !== '') {
            $pattern = '%'.addcslashes($keyword, '\\%_').'%';
            $query->where(fn (Builder $matches) => $matches->where('title', 'ilike', $pattern)
                ->orWhere('body', 'ilike', $pattern));
        }
        if ($type !== '') {
            $query->where('type', $type);
        }

        return match ($readStatus) {
            'unread' => $query->whereNull('read_at'),
            'read' => $query->whereNotNull('read_at'),
            default => $query,
        };
    }

    public function types(Admin $admin): Collection
    {
        return $admin->notifications()->distinct()->orderBy('type')->pluck('type')
            ->mapWithKeys(fn (string $type) => [$type => match ($type) {
                'ktm.pending_review' => 'Pengajuan verifikasi KTM',
                'report.opened' => 'Laporan baru',
                'clarification.responded' => 'Jawaban klarifikasi',
                default => Str::headline(str_replace('.', ' ', $type)),
            }]);
    }
}
