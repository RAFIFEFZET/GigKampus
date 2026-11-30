<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait InteractsWithAdminTable
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sortField = '';

    #[Url]
    public string $sortDirection = '';

    #[Url]
    public int $perPage = 10;

    abstract protected function sortableFields(): array;

    abstract protected function filterDefaults(): array;

    protected function defaultSortDirection(): string
    {
        return 'desc';
    }

    public function bootInteractsWithAdminTable(): void
    {
        abort_unless(auth('admin')->check(), 403);
    }

    public function updatedInteractsWithAdminTable(string $property): void
    {
        if (in_array($property, ['search', 'sortField', 'sortDirection', 'perPage', ...array_keys($this->filterDefaults())], true)) {
            $this->resetPage();
        }

        if ($property === 'perPage' && ! in_array($this->perPage, [10, 25, 50], true)) {
            $this->perPage = 10;
        }
    }

    #[Computed]
    public function activeFilterCount(): int
    {
        return count(array_filter($this->filterDefaults(), fn ($default, $property) => $this->{$property} !== $default, ARRAY_FILTER_USE_BOTH));
    }

    public function resetFilters(): void
    {
        foreach ($this->filterDefaults() as $property => $default) {
            $this->{$property} = $default;
        }

        $this->search = '';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->sortableFields(), true)) {
            return;
        }

        $this->sortDirection = $this->effectiveSortField() === $field && $this->effectiveSortDirection() === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    #[Computed]
    public function effectiveSortField(): string
    {
        $fields = $this->sortableFields();

        return in_array($this->sortField, $fields, true) ? $this->sortField : $fields[0];
    }

    #[Computed]
    public function effectiveSortDirection(): string
    {
        return in_array($this->sortDirection, ['asc', 'desc'], true) ? $this->sortDirection : $this->defaultSortDirection();
    }

    protected function tablePage(Builder $query): LengthAwarePaginator
    {
        $key = $query->getModel()->getQualifiedKeyName();

        $perPage = in_array($this->perPage, [10, 25, 50], true) ? $this->perPage : 10;
        $query->reorder($this->effectiveSortField(), $this->effectiveSortDirection())->orderBy($key);
        $rows = $query->paginate($perPage);

        if ($rows->currentPage() > $rows->lastPage()) {
            $this->setPage($rows->lastPage());

            return $query->paginate($perPage, page: $rows->lastPage(), total: $rows->total());
        }

        return $rows;
    }
}
