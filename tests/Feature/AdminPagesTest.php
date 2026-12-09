<?php

namespace Tests\Feature;

use App\Livewire\BarangManager;
use App\Livewire\BukuKas;
use App\Livewire\Dashboard;
use App\Livewire\DendaManager;
use App\Livewire\NotifikasiJatuhTempo;
use App\Livewire\PengeluaranManager;
use App\Livewire\PenyewaManager;
use App\Livewire\TransaksiManager;
use App\Models\Barang;
use App\Models\Denda;
use App\Models\Pengeluaran;
use App\Models\Penyewa;
use App\Models\TransaksiSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_barang_filters_can_be_combined(): void
    {
        Barang::create([
            'kode_barang' => 'JP001',
            'nama_barang' => 'Jas ukuran M',
            'ukuran' => 'M',
            'jumlah_barang' => 1,
            'harga_satuan' => 100000,
            'type' => 'Jas Pria',
            'status' => 'tersedia',
            'dibeli_oleh' => 'Putra',
        ]);
        Barang::create([
            'kode_barang' => 'JW001',
            'nama_barang' => 'Jas ukuran L',
            'ukuran' => 'L',
            'jumlah_barang' => 1,
            'harga_satuan' => 120000,
            'type' => 'Jas Wanita',
            'status' => 'tersedia',
            'dibeli_oleh' => 'Tia',
        ]);

        Livewire::test(BarangManager::class)
            ->set('filterUkuran', 'M')
            ->set('filterType', 'Jas Pria')
            ->set('filterPembeli', 'Putra')
            ->assertSee('Jas ukuran M')
            ->assertDontSee('Jas ukuran L');
    }

    public function test_barang_pagination_shows_consistent_controls_and_changes_page(): void
    {
        foreach (range(1, 12) as $number) {
            Barang::create([
                'kode_barang' => 'JP'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'nama_barang' => 'Produk '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'ukuran' => 'M',
                'jumlah_barang' => 1,
                'harga_satuan' => 100000,
                'type' => 'Jas Pria',
                'status' => 'tersedia',
            ]);
        }

        Livewire::test(BarangManager::class)
            ->assertSee('Menampilkan 1–10 dari 12 data')
            ->call('gotoPage', 2)
            ->assertSee('Produk 12')
            ->assertDontSee('Produk 01');
    }

    public function test_data_tables_can_search_sort_and_change_page_size(): void
    {
        foreach (['Jas Charlie', 'Jas Alpha', 'Celana Beta'] as $index => $name) {
            Barang::create([
                'kode_barang' => 'JP'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'nama_barang' => $name,
                'ukuran' => 'M',
                'jumlah_barang' => 1,
                'harga_satuan' => 100000,
                'type' => str_starts_with($name, 'Jas') ? 'Jas Pria' : 'Celana Pria',
                'status' => 'tersedia',
            ]);
        }

        Livewire::test(BarangManager::class)
            ->set('tableSearch', 'Jas')
            ->call('sortBy', 'nama_barang')
            ->assertViewHas('barangs', fn ($barangs) => $barangs->total() === 2
                && $barangs->first()->nama_barang === 'Jas Alpha')
            ->set('tablePerPage', '25')
            ->assertViewHas('barangs', fn ($barangs) => $barangs->perPage() === 25)
            ->call('sortBy', 'nama_barang; DROP TABLE barangs')
            ->assertSet('tableSortField', 'nama_barang');
    }

    public function test_renter_table_searches_and_sorts_server_side(): void
    {
        Penyewa::create(['nama' => 'Putra Alpha', 'no_hp' => '08120000001']);
        Penyewa::create(['nama' => 'Putra Beta', 'no_hp' => '08120000002']);
        Penyewa::create(['nama' => 'Tia Gamma', 'no_hp' => '08120000003']);

        Livewire::test(PenyewaManager::class)
            ->set('tableSearch', 'Putra')
            ->call('sortBy', 'nama')
            ->assertViewHas('penyewas', fn ($penyewas) => $penyewas->total() === 2
                && $penyewas->first()->nama === 'Putra Alpha');
    }

    public function test_overdue_table_search_does_not_include_non_overdue_transactions(): void
    {
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Pelanggan Jatuh Tempo',
            'tanggal_sewa' => today()->subDays(3),
            'tanggal_kembali_rencana' => today()->subDay(),
            'status' => 'berjalan',
            'harga_sewa' => 30000,
        ]);
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Pelanggan Aktif',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDay(),
            'status' => 'berjalan',
            'harga_sewa' => 30000,
        ]);

        Livewire::test(NotifikasiJatuhTempo::class)
            ->assertViewHas('transaksis', fn ($transaksis) => $transaksis->total() === 1)
            ->set('tableSearch', 'Pelanggan Aktif')
            ->assertViewHas('transaksis', fn ($transaksis) => $transaksis->total() === 0)
            ->assertViewHas('jumlah', 1);
    }

    public function test_transaction_uses_manual_renter_and_marks_selected_item_as_rented(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'JP001',
            'nama_barang' => 'Jas Hitam',
            'ukuran' => 'M',
            'jumlah_barang' => 1,
            'harga_satuan' => 100000,
            'type' => 'Jas Pria',
            'status' => 'tersedia',
        ]);

        Livewire::test(TransaksiManager::class)
            ->set('nama_penyewa_manual', 'Pelanggan Manual')
            ->set('jenis_jaminan', 'KTP')
            ->set('tanggal_sewa', today()->toDateString())
            ->set('tanggal_kembali_rencana', today()->addDays(2)->toDateString())
            ->set('harga_sewa', 50000)
            ->set('barangIds', [$barang->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('transaksi.nota', TransaksiSewa::first()));

        $this->assertDatabaseHas('transaksi_sewas', [
            'nama_penyewa_manual' => 'Pelanggan Manual',
            'penyewa_id' => null,
            'jenis_jaminan' => 'KTP',
            'status' => 'berjalan',
        ]);
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'status' => 'disewa']);
    }

    public function test_running_transaction_can_be_edited_and_swap_rented_items(): void
    {
        $oldBarang = Barang::create([
            'kode_barang' => 'JP101',
            'nama_barang' => 'Jas Lama',
            'jumlah_barang' => 1,
            'harga_satuan' => 50000,
            'type' => 'Jas Pria',
            'status' => 'disewa',
        ]);
        $newBarang = Barang::create([
            'kode_barang' => 'JP102',
            'nama_barang' => 'Jas Pengganti',
            'jumlah_barang' => 1,
            'harga_satuan' => 60000,
            'type' => 'Jas Pria',
            'status' => 'tersedia',
        ]);
        $transaksi = TransaksiSewa::create([
            'nama_penyewa_manual' => 'Pelanggan Sebelum Edit',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDays(2),
            'jenis_jaminan' => 'KTP',
            'status' => 'berjalan',
            'harga_sewa' => 80000,
        ]);
        $oldItem = $transaksi->barang()->create([
            'barang_id' => $oldBarang->id,
            'harga_item' => $oldBarang->harga_satuan,
        ]);

        Livewire::test(TransaksiManager::class)
            ->call('edit', $transaksi->id)
            ->assertSet('formStatus', 'berjalan')
            ->set('nama_penyewa_manual', 'Pelanggan Setelah Edit')
            ->set('no_hp_manual', '08123456789')
            ->set('tanggal_kembali_rencana', today()->addDays(5)->toDateString())
            ->set('harga_sewa', 90000)
            ->set('barangIds', [$newBarang->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('transaksi.nota', $transaksi));

        $this->assertDatabaseHas('transaksi_sewas', [
            'id' => $transaksi->id,
            'nama_penyewa_manual' => 'Pelanggan Setelah Edit',
            'no_hp_manual' => '08123456789',
            'harga_sewa' => 90000,
        ]);
        $this->assertSoftDeleted('transaksi_sewa_barangs', ['id' => $oldItem->id]);
        $this->assertDatabaseHas('transaksi_sewa_barangs', [
            'transaksi_sewa_id' => $transaksi->id,
            'barang_id' => $newBarang->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('barangs', ['id' => $oldBarang->id, 'status' => 'tersedia']);
        $this->assertDatabaseHas('barangs', ['id' => $newBarang->id, 'status' => 'disewa']);
    }

    public function test_cancelling_edit_clears_state_before_starting_a_new_transaction(): void
    {
        $transaksi = TransaksiSewa::create([
            'nama_penyewa_manual' => 'Pelanggan Edit',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDays(2),
            'status' => 'berjalan',
            'harga_sewa' => 50000,
        ]);

        Livewire::test(TransaksiManager::class)
            ->call('edit', $transaksi->id)
            ->assertSet('transaksiId', $transaksi->id)
            ->call('cancelForm')
            ->call('startCreate')
            ->assertSet('transaksiId', null)
            ->assertSet('formStatus', '')
            ->assertSet('nama_penyewa_manual', '');
    }

    public function test_transaction_receipt_is_authenticated_and_print_ready(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'JP201',
            'nama_barang' => 'Jas Nota',
            'ukuran' => 'M',
            'jumlah_barang' => 1,
            'harga_satuan' => 50000,
            'type' => 'Jas Pria',
            'status' => 'tersedia',
        ]);
        $transaksi = TransaksiSewa::create([
            'nama_penyewa_manual' => 'Pelanggan Nota',
            'no_hp_manual' => '08120001111',
            'jenis_jaminan' => 'SIM',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDays(2),
            'status' => 'berjalan',
            'harga_sewa' => 75000,
        ]);
        $transaksi->barang()->create(['barang_id' => $barang->id, 'harga_item' => 50000]);

        $this->get(route('transaksi.nota', $transaksi))
            ->assertOk()
            ->assertSee('NOTA PENYEWAAN')
            ->assertSee('Pelanggan Nota')
            ->assertSee('Jas Nota')
            ->assertSee('JP201')
            ->assertSee('Rp75.000')
            ->assertSee('window.print()');
    }

    public function test_transaction_overdue_filter_only_shows_unreturned_past_due_rentals(): void
    {
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Penyewa Terlambat',
            'tanggal_sewa' => today()->subDays(4),
            'tanggal_kembali_rencana' => today()->subDay(),
            'status' => 'berjalan',
            'harga_sewa' => 30000,
        ]);
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Penyewa Aktif',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDay(),
            'status' => 'berjalan',
            'harga_sewa' => 30000,
        ]);

        Livewire::test(TransaksiManager::class)
            ->set('filterStatus', 'terlambat')
            ->assertSee('Penyewa Terlambat')
            ->assertDontSee('Penyewa Aktif');
    }

    public function test_expense_filters_match_date_range_and_creator(): void
    {
        Pengeluaran::create([
            'tanggal' => today(),
            'kategori' => 'Operasional',
            'jumlah' => 50000,
            'dikeluarkan_oleh' => 'Putra',
        ]);
        Pengeluaran::create([
            'tanggal' => today()->subDay(),
            'kategori' => 'Operasional',
            'jumlah' => 20000,
            'dikeluarkan_oleh' => 'Tia',
        ]);

        Livewire::test(PengeluaranManager::class)
            ->set('tanggalMulai', today()->toDateString())
            ->set('filterDikeluarkanOleh', 'Putra')
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 20.000');
    }

    public function test_dashboard_revenue_filter_sums_transactions_for_selected_period(): void
    {
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Hari Ini',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDay(),
            'status' => 'berjalan',
            'harga_sewa' => 75000,
        ]);
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Bulan Lalu',
            'tanggal_sewa' => today()->subMonth(),
            'tanggal_kembali_rencana' => today()->subMonth()->addDay(),
            'status' => 'selesai',
            'harga_sewa' => 25000,
        ]);

        Livewire::test(Dashboard::class)
            ->set('revenuePeriod', 'hari_ini')
            ->assertViewHas('grossRevenue', 75000)
            ->set('revenuePeriod', 'tahun_ini')
            ->assertViewHas('grossRevenue', 100000)
            ->set('revenuePeriod', 'keseluruhan')
            ->assertViewHas('grossRevenue', 100000);
    }

    public function test_dashboard_shows_total_capital_spent_on_inventory_and_modal_expenses(): void
    {
        Barang::create([
            'kode_barang' => 'JP001',
            'nama_barang' => 'Jas dibeli',
            'jumlah_barang' => 2,
            'harga_satuan' => 100000,
            'type' => 'Jas Pria',
            'status' => 'tersedia',
        ]);
        Pengeluaran::create([
            'tanggal' => today(),
            'kategori' => 'Modal',
            'jumlah' => 50000,
        ]);
        Pengeluaran::create([
            'tanggal' => today(),
            'kategori' => 'Operasional',
            'jumlah' => 20000,
        ]);

        Livewire::test(Dashboard::class)
            ->assertViewHas('totalModal', 250000)
            ->assertSee('Total modal dikeluarkan')
            ->assertSee('Rp250.000');
    }

    public function test_cashbook_groups_entries_by_day(): void
    {
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Kas Hari Ini',
            'tanggal_sewa' => today(),
            'tanggal_kembali_rencana' => today()->addDay(),
            'status' => 'berjalan',
            'harga_sewa' => 50000,
        ]);
        TransaksiSewa::create([
            'nama_penyewa_manual' => 'Kas Kemarin',
            'tanggal_sewa' => today()->subDay(),
            'tanggal_kembali_rencana' => today(),
            'status' => 'selesai',
            'harga_sewa' => 30000,
        ]);

        Livewire::test(BukuKas::class)
            ->assertSee('Kas Hari Ini')
            ->assertSee('Kas Kemarin')
            ->assertSee('Total pemasukan')
            ->set('tab', 'bulanan')
            ->assertSee('Kas Hari Ini')
            ->set('tab', 'tahunan')
            ->assertSee('Kas Kemarin');
    }

    public function test_fines_page_shows_total_amount_and_count(): void
    {
        Denda::create(['jumlah' => 10000, 'alasan' => 'Terlambat']);
        Denda::create(['jumlah' => 25000, 'alasan' => 'Kerusakan']);

        Livewire::test(DendaManager::class)
            ->assertSee('Rp35.000')
            ->assertSee('2');
    }
}
