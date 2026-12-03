<?php

namespace Tests\Feature;

use App\Enums\KtmVerificationStatus;
use App\Livewire\Admin\Ktm\Queue;
use App\Models\Admin;
use App\Models\KtmVerificationRequest;
use Livewire\Livewire;
use Tests\PostgresTestCase;

class AdminKtmQueuePreviewTest extends PostgresTestCase
{
    public function test_filtered_queue_previews_only_matching_submissions_through_the_private_file_route(): void
    {
        $this->actingAs(Admin::firstOrFail(), 'admin');
        $pending = KtmVerificationRequest::where('status', KtmVerificationStatus::PendingReview)->firstOrFail();
        $wibDay = $pending->submitted_at->timezone('Asia/Jakarta');
        $photo = route('files.show', ['jenis' => 'ktm', 'id' => $pending->id]);

        Livewire::withQueryParams(['dateFrom' => $wibDay->toDateString(), 'dateTo' => $wibDay->toDateString()])
            ->test(Queue::class)
            ->assertSeeHtml('Preview KTM<span class="sr-only">')->assertSeeHtml('src="'.$photo.'"')
            ->assertDontSee($pending->file_path)
            ->set('dateTo', $wibDay->subDay()->toDateString())
            ->assertDontSeeHtml('src="'.$photo.'"')->assertSee('Tidak ada pengajuan KTM yang cocok')
            ->call('resetFilters')->assertSet('dateFrom', '')->assertSet('dateTo', '');
    }
}
