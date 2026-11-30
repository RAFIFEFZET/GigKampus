<?php

namespace App\Livewire\Inbox;

use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Models\Admin;
use App\Services\Admin\NotificationQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

class AdminNotifications extends Notifications
{
    use InteractsWithAdminTable;

    #[Url]
    public string $readStatus = '';

    #[Url]
    public string $type = '';

    protected function sortableFields(): array
    {
        return ['created_at', 'title', 'type', 'read_at'];
    }

    protected function filterDefaults(): array
    {
        return ['readStatus' => '', 'type' => ''];
    }

    public function markRead(int $id): void
    {
        parent::markRead($id);
        if ($this->readStatus === 'unread' && $this->getPage() > 1) {
            $this->resetPage();
        }
    }

    public function markAllRead(): void
    {
        parent::markAllRead();
        if ($this->readStatus === 'unread') {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $admin = $this->recipient();
        $notifications = app(NotificationQuery::class);

        return view('livewire.admin.notifications', [
            'rows' => $this->tablePage($notifications->listing($admin, $this->search, $this->type, $this->readStatus)),
            'types' => $notifications->types($admin),
            'unreadCount' => $admin->notifications()->whereNull('read_at')->count(),
        ]);
    }

    protected function recipient(): Admin
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }
}
