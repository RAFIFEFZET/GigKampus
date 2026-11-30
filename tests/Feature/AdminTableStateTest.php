<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories\Index;
use App\Models\Admin;
use App\Models\Category;
use Livewire\Livewire;
use Tests\PostgresTestCase;

final class AdminTableStateTest extends PostgresTestCase
{
    public function test_shared_table_validates_sort_and_page_size_and_resets_pagination(): void
    {
        $this->actingAs(Admin::query()->firstOrFail(), 'admin');
        foreach (range(1, 26) as $number) {
            Category::query()->forceCreate(['name' => sprintf('Tabel Uji %02d', $number), 'is_active' => true]);
        }

        Livewire::test(Index::class)
            ->set('search', 'Tabel Uji')
            ->assertSee('Menampilkan 1–10 dari 26 data')
            ->call('nextPage')
            ->assertSee('Menampilkan 11–20 dari 26 data')
            ->set('perPage', 25)
            ->assertSee('Menampilkan 1–25 dari 26 data')
            ->set('perPage', 50)
            ->assertSee('Menampilkan 1–26 dari 26 data')
            ->call('setPage', 9)
            ->assertSee('Menampilkan 1–26 dari 26 data')
            ->set('perPage', 999)
            ->assertSet('perPage', 10)
            ->set('sortField', 'kolom_tidak_terdaftar')
            ->set('sortDirection', 'nilai_tidak_sah')
            ->assertSeeInOrder(['Tabel Uji 01', 'Tabel Uji 02'])
            ->call('sortBy', 'name')
            ->assertSeeInOrder(['Tabel Uji 26', 'Tabel Uji 25'])
            ->call('nextPage')
            ->set('search', 'Tabel Uji 01')
            ->assertSee('Menampilkan 1–1 dari 1 data');
    }
}
