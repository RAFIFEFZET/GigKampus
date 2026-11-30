<?php

namespace Tests\Feature;

use App\Livewire\Inbox\AdminNotifications;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\PostgresTestCase;

class AdminNotificationDemoTest extends PostgresTestCase
{
    public function test_reseeding_preserves_existing_read_states_and_supplies_two_pages_of_admin_alerts(): void
    {
        $admin = Admin::whereEmail(DemoSeeder::ADMIN_EMAIL)->firstOrFail();
        $entry = $admin->notifications()->where('title', 'KTM menunggu pemeriksaan')->firstOrFail();
        $entry->forceFill(['read_at' => null])->save();
        $data = $entry->getRawOriginal('data');
        $unread = $admin->notifications()->whereNull('read_at')->count();

        self::assertSame(0, Artisan::call('db:seed', ['--class' => DemoSeeder::class]));
        $entry->refresh();
        self::assertSame($data, $entry->getRawOriginal('data'));
        self::assertNull($entry->read_at);
        self::assertSame($unread, $admin->notifications()->whereNull('read_at')->count());
        self::assertNotNull($entry->destinationUrl());
        self::assertTrue($admin->notifications()->whereNotNull('read_at')->exists());
        self::assertGreaterThanOrEqual(3, $admin->notifications()->distinct()->count('type'));
        $count = $admin->notifications()->count();
        self::assertGreaterThan(10, $count);

        $this->actingAs($admin, 'admin');
        Livewire::test(AdminNotifications::class)->call('nextPage')
            ->assertViewHas('rows', fn ($rows) => $rows->currentPage() === 2 && $rows->count() > 0 && $rows->total() === $count);

        $entry->forceFill(['read_at' => now()])->save();
        self::assertSame(0, Artisan::call('db:seed', ['--class' => DemoSeeder::class]));
        self::assertEquals($entry->read_at, $entry->fresh()->read_at);
        self::assertSame($count, $admin->notifications()->count());
    }

    public function test_student_cannot_mount_the_admin_notifications_table(): void
    {
        $this->actingAs(User::firstOrFail());
        Livewire::test(AdminNotifications::class)->assertForbidden();
    }
}
