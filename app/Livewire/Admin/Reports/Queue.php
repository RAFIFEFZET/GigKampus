<?php

namespace App\Livewire\Admin\Reports;

use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Models\Admin;
use App\Services\Admin\ReportQueue;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Queue extends Component
{
    use InteractsWithAdminTable;

    #[Url]
    public string $filter = 'active';

    #[Url]
    public string $type = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $handler = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    protected function sortableFields(): array
    {
        $date = $this->filter === 'history' ? 'decided_at' : 'created_at';

        return [$date, 'id', 'report_type', 'category', 'status', 'created_at'];
    }

    protected function defaultSortDirection(): string
    {
        return $this->filter === 'history' ? 'desc' : 'asc';
    }

    protected function filterDefaults(): array
    {
        return ['filter' => 'active', 'type' => '', 'category' => '', 'status' => '', 'handler' => '', 'dateFrom' => '', 'dateTo' => ''];
    }

    public function updatedFilter(): void
    {
        $this->sortField = $this->sortableFields()[0];
        $this->sortDirection = $this->defaultSortDirection();
        $this->reset('status', 'handler');
        $this->resetPage();
    }

    public function render(ReportQueue $queue): View
    {
        $admin = auth('admin')->user();
        abort_unless($admin instanceof Admin, 403);
        $rows = $this->tablePage($queue->listing(
            $admin, $this->filter, $this->search, $this->type, $this->category,
            $this->status, $this->handler, $this->dateFrom, $this->dateTo,
        ));

        return view('livewire.admin.reports.queue', compact('rows', 'admin'));
    }
}
