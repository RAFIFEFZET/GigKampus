<?php

namespace App\Livewire\Admin\Ktm;

use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Services\Admin\KtmReviewQuery;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Queue extends Component
{
    use InteractsWithAdminTable;

    #[Url]
    public string $status = 'pending_review';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    protected function sortableFields(): array
    {
        return ['submitted_at', 'name_snapshot', 'ocr_nim_candidate', 'status', 'reviewed_at'];
    }

    protected function filterDefaults(): array
    {
        return ['status' => 'semua', 'dateFrom' => '', 'dateTo' => ''];
    }

    public function render(KtmReviewQuery $query): View
    {
        return view('livewire.admin.ktm.queue', [
            'rows' => $this->tablePage($query->listing($this->search, $this->status, $this->dateFrom, $this->dateTo)),
        ]);
    }
}
