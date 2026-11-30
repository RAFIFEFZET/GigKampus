<?php

namespace App\Livewire\Admin\Categories;

use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Services\Admin\CategoryQuery;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Index extends Component
{
    use InteractsWithAdminTable;

    #[Url]
    public string $status = 'all';

    protected function sortableFields(): array
    {
        return ['name', 'is_active', 'gigs_count', 'service_requests_count'];
    }

    protected function defaultSortDirection(): string
    {
        return 'asc';
    }

    protected function filterDefaults(): array
    {
        return ['status' => 'all'];
    }

    public function render(CategoryQuery $query): View
    {
        return view('livewire.admin.categories.index', [
            'rows' => $this->tablePage($query->listing($this->search, $this->status)),
        ]);
    }
}
