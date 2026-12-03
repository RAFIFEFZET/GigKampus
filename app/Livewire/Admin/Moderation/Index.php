<?php

namespace App\Livewire\Admin\Moderation;

use App\Enums\GigStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\Admin;
use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Models\Category;
use App\Models\Gig;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Admin\ModerationTable;
use App\Services\ModerationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    use InteractsWithAdminTable;

    public const SECTIONS = [
        'gig' => 'Gig',
        'request' => 'Permintaan Jasa',
        'review' => 'Ulasan',
        'account' => 'Akun Mahasiswa',
    ];

    private const ACTION_LABEL_OVERRIDES = [
        'unsuspend_gig' => 'Pulihkan Gig',
        'suspend_user' => 'Suspend',
        'unsuspend_user' => 'Aktifkan Lagi',
    ];

    #[Url(as: 'jenis')]
    public string $section = 'gig';

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $category = '';

    #[Url]
    public string $rating = '';

    #[Url]
    public string $verification = '';

    #[Locked]
    public ?int $targetId = null;

    public string $action = '';

    public string $reason = '';

    #[Locked]
    public bool $saved = false;

    public function mount(): void
    {
        $legacySearch = request()->query('q');
        if (! request()->has('search') && is_string($legacySearch)) {
            $this->search = $legacySearch;
        }
    }

    protected function sortableFields(): array
    {
        return match ($this->section) {
            'gig', 'request' => ['id', 'title', 'status', 'created_at', 'reports_count'],
            'review' => ['id', 'rating', 'is_hidden', 'review_date', 'reports_count'],
            'account' => ['id', 'name', 'is_suspended', 'is_verified', 'created_at', 'reports_count'],
            default => abort(404),
        };
    }

    protected function filterDefaults(): array
    {
        return ['status' => 'all', 'category' => '', 'rating' => '', 'verification' => ''];
    }

    public function updatedSection(): void
    {
        $this->reset('status', 'category', 'rating', 'verification', 'sortField', 'sortDirection');
        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['section', 'search', 'status', 'category', 'rating', 'verification', 'sortField', 'perPage'], true)) {
            $this->closeAction();
            $this->saved = false;
        }
    }

    public function openAction(int $id, string $action): void
    {
        $this->admin();
        $item = ModerationTable::items($this->section)->findOrFail($id);
        $this->closeAction();
        $this->saved = false;
        $this->authorizeAction($item, $action);
        $this->action = $action;
        $this->targetId = $id;
    }

    public function closeAction(): void
    {
        $this->reset('targetId', 'action', 'reason');
        $this->resetValidation();
    }

    public function apply(ModerationService $moderation): void
    {
        $admin = $this->admin();
        abort_if($this->targetId === null, 404);
        $item = ModerationTable::items($this->section)->findOrFail($this->targetId);
        $this->authorizeAction($item, $this->action);

        $moderation->apply($admin, $this->action, $item->id, $this->reason);
        $this->closeAction();
        $this->saved = true;
    }

    public function render(ModerationTable $table): View
    {
        $query = $table->listing(
            $this->admin(), $this->section, $this->search, $this->status,
            $this->category, $this->rating, $this->verification,
        );
        $items = $this->tablePage($query);

        return view('livewire.admin.moderation.index', [
            'items' => $items,
            'counts' => $table->counts(),
            'statusOptions' => ModerationTable::STATUS_FILTERS[$this->section],
            'categories' => in_array($this->section, ['gig', 'request'], true)
                ? Category::query()->orderBy('name')->get(['id', 'name']) : [],
            'reasons' => $table->latestReasons($query->getModel()->getTable(), $items->getCollection()->modelKeys()),
        ]);
    }

    public static function actions(Model $item): array
    {
        $available = match (true) {
            $item instanceof Gig => [$item->status === GigStatus::Suspended ? 'unsuspend_gig' : 'suspend_gig'],
            $item instanceof ServiceRequest => array_filter([
                $item->status === ServiceRequestStatus::Open ? 'close_request' : null,
                $item->is_hidden ? null : 'hide_request',
            ]),
            $item instanceof Review => [],
            $item instanceof User => [$item->is_suspended ? 'unsuspend_user' : 'suspend_user'],
        };

        $actions = array_intersect_key(ModerationService::ACTION_LABELS, array_flip($available));

        return array_replace($actions, array_intersect_key(self::ACTION_LABEL_OVERRIDES, $actions));
    }

    private function authorizeAction(Model $item, string $action): void
    {
        if (! array_key_exists($action, self::actions($item))) {
            throw ValidationException::withMessages(['action' => 'Pilih tindakan moderasi yang tersedia untuk baris ini.']);
        }
    }

    private function admin(): Admin
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin, 403);

        return $admin;
    }
}
