<?php

namespace App\Livewire\Admin\Audit;

use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Services\Admin\AuditQuery;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Index extends Component
{
    use InteractsWithAdminTable;

    #[Url]
    public string $actorType = '';

    #[Url]
    public string $entityType = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $orderId = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    protected function sortableFields(): array
    {
        return ['occurred_at', 'id', 'action', 'actor_type', 'entity_type', 'entity_id'];
    }

    protected function filterDefaults(): array
    {
        return ['actorType' => '', 'entityType' => '', 'action' => '', 'orderId' => '', 'dateFrom' => '', 'dateTo' => ''];
    }

    public function render(AuditQuery $audit): View
    {
        abort_unless(auth('admin')->user() instanceof Admin, 403);

        $admin = auth('admin')->user();
        $rows = $this->tablePage($audit->listing(
            $admin, $this->search, $this->actorType, $this->entityType, $this->action,
            $this->orderId, $this->dateFrom, $this->dateTo,
        ));

        return view('livewire.admin.audit.index', [
            'rows' => $rows,
            'admin' => $admin,
            'changes' => $rows->getCollection()->mapWithKeys(fn ($row) => [$row->id => $audit->changes($row)]),
            'actorOptions' => ['user' => 'Mahasiswa', 'admin' => 'Admin', 'system' => 'Sistem'],
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all(),
            'entities' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type', 'entity_type')->all(),
        ]);
    }
}
