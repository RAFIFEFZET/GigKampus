<?php

namespace Tests\Feature;

use App\Livewire\Inbox\AdminNotifications;
use App\Models\Admin;
use Livewire\Livewire;
use Tests\PostgresTestCase;

class AdminNotificationsTableTest extends PostgresTestCase
{
    public function test_search_filters_and_actions_stay_with_the_signed_in_recipient(): void
    {
        $admin = Admin::firstOrFail();
        $other = Admin::forceCreate($this->copyRow($this->row('admins'), ['email' => 'other-inbox@gigkampus.test']));
        $entry = ['type' => 'report.opened', 'title' => 'Laporan seminar', 'body' => 'Periksa poster 30%'];
        $unread = $admin->notifications()->forceCreate($entry);
        $read = $admin->notifications()->forceCreate([...$entry, 'title' => 'Arsip seminar', 'read_at' => now()]);
        $ktm = $admin->notifications()->forceCreate([...$entry, 'type' => 'ktm.pending_review', 'title' => 'Verifikasi seminar']);
        $private = $other->notifications()->forceCreate([...$entry, 'type' => 'private.other', 'title' => 'Seminar privat']);

        $this->actingAs($admin, 'admin');
        Livewire::withQueryParams(['search' => 'pOsTeR 30%', 'readStatus' => 'unread', 'type' => 'report.opened'])
            ->test(AdminNotifications::class)
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$unread->id])
            ->assertDontSee('Seminar privat')->assertDontSee('private.other')
            ->assertSee('Laporan baru')->assertSee('Pengajuan verifikasi KTM')
            ->assertSee('Tandai semua dibaca')->assertSee('Tandai dibaca')
            ->call('markRead', $unread->id)
            ->assertSee('Tidak ada notifikasi yang sesuai')
            ->assertSee('Ubah kata kunci atau filter untuk mencari notifikasi lain.')
            ->set('readStatus', 'read')
            ->assertSee($unread->title)->assertSee($read->title)
            ->call('markAllRead')->assertDispatched('gigkampus:counts');

        self::assertNotNull($ktm->fresh()->read_at);
        self::assertEquals($read->read_at, $read->fresh()->read_at);
        self::assertNull($private->fresh()->read_at);
    }

    public function test_sort_and_filter_changes_reset_pagination(): void
    {
        $admin = Admin::firstOrFail();
        foreach (range(1, 11) as $index) {
            $admin->notifications()->forceCreate([
                'type' => 'report.opened',
                'title' => sprintf('Antrean seminar %02d', $index),
                'body' => 'Periksa laporan.',
            ]);
        }

        $this->actingAs($admin, 'admin');
        Livewire::test(AdminNotifications::class)
            ->set('search', 'Antrean seminar')->call('sortBy', 'title')
            ->assertSeeInOrder(['Antrean seminar 01', 'Antrean seminar 10'])
            ->assertDontSee('Antrean seminar 11')
            ->call('nextPage')->assertSee('Antrean seminar 11')->assertDontSee('Antrean seminar 01')
            ->call('sortBy', 'title')->assertSeeInOrder(['Antrean seminar 11', 'Antrean seminar 02'])
            ->call('nextPage')->set('readStatus', 'unread')->assertSee('Antrean seminar 11')
            ->set('perPage', 25)->assertSee('Antrean seminar 01')
            ->call('resetFilters')->assertSet('readStatus', '')->assertSet('search', '');
    }
}
