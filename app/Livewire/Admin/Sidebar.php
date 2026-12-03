<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Services\Admin\Dashboard;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Sidebar extends Component
{
    #[Locked]
    public string $currentRoute = '';

    public const GROUPS = [
        'Ringkasan' => [
            'admin.index' => ['Dashboard', 'overview'],
            'admin.inbox.index' => ['Notifikasi', 'inbox', 'inbox'],
        ],
        'Verifikasi & Moderasi' => [
            'admin.ktm.index' => ['Review KTM', 'ktm', 'ktm'],
            'admin.reports.index' => ['Laporan & Mediasi', 'reports', 'reports'],
            'admin.moderation.index' => ['Moderasi', 'moderation'],
            'admin.categories.index' => ['Kategori', 'categories'],
        ],
        'Transaksi & Audit' => [
            'admin.orders.index' => ['Order', 'orders'],
            'admin.audit.index' => ['Activity Log', 'audit'],
        ],
    ];

    public function render(Dashboard $dashboard): View
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return view('livewire.admin.sidebar', [
            'groups' => self::GROUPS,
            'activeRoute' => self::sectionRoute($this->currentRoute),
            'counts' => $dashboard->badgeCounts($admin),
        ]);
    }

    public static function sectionRoute(string $route): string
    {
        return preg_replace('/\.[^.]+$/', '.index', $route);
    }
}
