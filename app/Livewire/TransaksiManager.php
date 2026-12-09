<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithDataTables;
use App\Models\Barang;
use App\Models\TransaksiSewa;
use App\Models\TransaksiSewaBarang;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class TransaksiManager extends Component
{
    use InteractsWithDataTables;

    public bool $form = false;

    public ?int $transaksiId = null;

    public string $formStatus = '';

    public $nama_penyewa_manual = '';

    public $no_hp_manual = '';

    public $jenis_jaminan = '';

    public $foto_peminjam = '';

    public $keterangan = '';

    public $tanggal_sewa = '';

    public $tanggal_kembali_rencana = '';

    public $harga_sewa = 0;

    public array $barangIds = [];

    public string $filterStatus = '';

    public string $barangSearch = '';

    protected function tableSortableColumns(): array
    {
        return ['id', 'nama_penyewa_manual', 'tanggal_sewa', 'tanggal_kembali_rencana', 'status', 'harga_sewa', 'created_at'];
    }

    public function updated($property): void
    {
        if ($property === 'filterStatus') {
            $this->resetPage();
        }
    }

    public function removeBarang(int $id): void
    {
        $this->barangIds = array_values(array_filter($this->barangIds, fn ($barangId) => (int) $barangId !== $id));
    }

    public function clearBarangSelection(): void
    {
        $this->barangIds = [];
    }

    public function startCreate(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->form = true;
    }

    public function cancelForm(): void
    {
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'nama_penyewa_manual' => 'required|string|max:255',
            'no_hp_manual' => 'nullable|string|max:30',
            'jenis_jaminan' => 'required|in:KTP,SIM,KTM,Deposit',
            'tanggal_sewa' => 'required|date',
            'tanggal_kembali_rencana' => 'required|date|after_or_equal:tanggal_sewa',
            'harga_sewa' => 'required|integer|min:0',
            'barangIds' => 'required|array|min:1',
            'barangIds.*' => 'integer|distinct|exists:barangs,id',
        ]);

        $transaksi = DB::transaction(function (): ?TransaksiSewa {
            if ($this->transaksiId !== null) {
                return $this->updateTransaction();
            }

            $barangs = Barang::whereIn('id', $this->barangIds)->lockForUpdate()->get();

            if ($barangs->count() !== count(array_unique($this->barangIds)) || $barangs->contains(fn (Barang $barang) => $barang->status !== 'tersedia')) {
                $this->addError('barangIds', 'Salah satu barang sudah tidak tersedia. Perbarui pilihan barang.');

                return null;
            }

            $transaksi = TransaksiSewa::create([
                'penyewa_id' => null,
                'nama_penyewa_manual' => $this->nama_penyewa_manual,
                'no_hp_manual' => $this->no_hp_manual,
                'jenis_jaminan' => $this->jenis_jaminan,
                'foto_peminjam' => $this->foto_peminjam,
                'keterangan' => $this->keterangan,
                'tanggal_sewa' => $this->tanggal_sewa,
                'tanggal_kembali_rencana' => $this->tanggal_kembali_rencana,
                'harga_sewa' => $this->harga_sewa,
                'status' => 'berjalan',
            ]);

            foreach ($barangs as $barang) {
                TransaksiSewaBarang::create([
                    'transaksi_sewa_id' => $transaksi->id,
                    'barang_id' => $barang->id,
                    'harga_item' => $barang->harga_satuan,
                ]);
                $barang->update(['status' => 'disewa']);
            }

            return $transaksi;
        });

        if ($transaksi === null) {
            return;
        }

        $this->resetForm();
        $this->resetPage();
        $this->resetValidation();
        $this->redirectRoute('transaksi.nota', ['transaksi' => $transaksi->id]);
    }

    public function edit(int $id): void
    {
        $transaksi = TransaksiSewa::with('barang')->findOrFail($id);
        $this->transaksiId = $transaksi->id;
        $this->formStatus = $transaksi->status;
        $this->nama_penyewa_manual = $transaksi->nama_penyewa_manual;
        $this->no_hp_manual = $transaksi->no_hp_manual;
        $this->jenis_jaminan = $transaksi->jenis_jaminan;
        $this->foto_peminjam = $transaksi->foto_peminjam;
        $this->keterangan = $transaksi->keterangan;
        $this->tanggal_sewa = $transaksi->tanggal_sewa?->toDateString() ?? '';
        $this->tanggal_kembali_rencana = $transaksi->tanggal_kembali_rencana?->toDateString() ?? '';
        $this->harga_sewa = $transaksi->harga_sewa;
        $this->barangIds = $transaksi->barang->pluck('barang_id')->map(fn ($id) => (int) $id)->all();
        $this->resetValidation();
        $this->form = true;
    }

    private function updateTransaction(): ?TransaksiSewa
    {
        $transaksi = TransaksiSewa::lockForUpdate()->findOrFail($this->transaksiId);

        if ($transaksi->status !== 'berjalan') {
            $transaksi->update($this->transactionData());

            return $transaksi;
        }

        $currentItems = $transaksi->barang()->lockForUpdate()->get();
        $currentBarangIds = $currentItems->pluck('barang_id')->map(fn ($id) => (int) $id)->all();
        $selectedBarangIds = array_values(array_unique(array_map('intval', $this->barangIds)));
        $lockedBarangIds = array_values(array_unique([...$currentBarangIds, ...$selectedBarangIds]));
        $lockedBarangs = Barang::whereIn('id', $lockedBarangIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $selectedBarangs = collect($selectedBarangIds)->map(fn (int $id) => $lockedBarangs->get($id));

        $unavailableBarang = $selectedBarangs->contains(
            fn (?Barang $barang) => $barang === null
                || ($barang->status !== 'tersedia' && ! in_array($barang->id, $currentBarangIds, true))
        );

        if ($unavailableBarang) {
            $this->addError('barangIds', 'Salah satu barang sudah tidak tersedia. Perbarui pilihan barang.');

            return null;
        }

        $transaksi->update($this->transactionData());

        foreach ($currentItems as $item) {
            if (! in_array((int) $item->barang_id, $selectedBarangIds, true)) {
                $item->delete();
                $lockedBarangs->get($item->barang_id)?->update(['status' => 'tersedia']);
            }
        }

        foreach ($selectedBarangs as $barang) {
            if ($barang === null) {
                continue;
            }

            if (! in_array($barang->id, $currentBarangIds, true)) {
                TransaksiSewaBarang::create([
                    'transaksi_sewa_id' => $transaksi->id,
                    'barang_id' => $barang->id,
                    'harga_item' => $barang->harga_satuan,
                ]);
            }

            $barang->update(['status' => 'disewa']);
        }

        return $transaksi;
    }

    private function transactionData(): array
    {
        return [
            'nama_penyewa_manual' => $this->nama_penyewa_manual,
            'no_hp_manual' => $this->no_hp_manual,
            'jenis_jaminan' => $this->jenis_jaminan,
            'foto_peminjam' => $this->foto_peminjam,
            'keterangan' => $this->keterangan,
            'tanggal_sewa' => $this->tanggal_sewa,
            'tanggal_kembali_rencana' => $this->tanggal_kembali_rencana,
            'harga_sewa' => $this->harga_sewa,
        ];
    }

    private function resetForm(): void
    {
        $this->reset([
            'form',
            'transaksiId',
            'formStatus',
            'nama_penyewa_manual',
            'no_hp_manual',
            'jenis_jaminan',
            'foto_peminjam',
            'keterangan',
            'tanggal_sewa',
            'tanggal_kembali_rencana',
            'harga_sewa',
            'barangIds',
            'barangSearch',
        ]);
        $this->harga_sewa = 0;
    }

    public function kembalikan(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $transaksi = TransaksiSewa::with('barang')->findOrFail($id);
            $transaksi->update(['status' => 'selesai', 'tanggal_kembali_aktual' => now()->toDateString()]);

            foreach ($transaksi->barang as $item) {
                $item->barang?->update(['status' => 'tersedia']);
            }
        });

        $this->resetPage();
        $this->dispatch('notify', type: 'success', title: 'Barang dikembalikan', message: 'Status transaksi berhasil diperbarui.');
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $transaksi = TransaksiSewa::with('barang')->findOrFail($id);

            if ($transaksi->status !== 'selesai') {
                foreach ($transaksi->barang as $item) {
                    $item->barang?->update(['status' => 'tersedia']);
                }
            }

            $transaksi->deleted_by = auth()->user()->email;
            $transaksi->save();
            $transaksi->delete();
        });

        $this->resetPage();
        $this->dispatch('notify', type: 'success', title: 'Transaksi dihapus', message: 'Data transaksi berhasil dihapus.');
    }

    public function render()
    {
        $transaksiQuery = TransaksiSewa::with(['penyewa', 'barang.barang']);

        $this->applyTableSearch(
            $transaksiQuery,
            ['nama_penyewa_manual', 'no_hp_manual', 'status'],
            fn ($query, $search) => $query->orWhereHas('penyewa', fn ($renterQuery) => $renterQuery->where('nama', 'like', '%'.$search.'%'))
        );

        if ($this->filterStatus === 'terlambat') {
            $transaksiQuery->where('status', 'berjalan')->whereDate('tanggal_kembali_rencana', '<', today());
        } elseif ($this->filterStatus !== '' && in_array($this->filterStatus, ['berjalan', 'selesai'], true)) {
            $transaksiQuery->where('status', $this->filterStatus);
        }

        return view('livewire.transaksi-manager', [
            'transaksis' => $this->applyTableSort($transaksiQuery)->paginate($this->tablePageSize()),
            'barangs' => Barang::where(function ($query) {
                $query->where('status', 'tersedia');
                if ($this->formStatus === 'berjalan' && $this->transaksiId !== null) {
                    $query->orWhereIn('id', $this->barangIds);
                }
            })
                ->when($this->barangSearch !== '', function ($query) {
                    $query->where(function ($searchQuery) {
                        $searchQuery->whereIn('id', $this->barangIds)
                            ->orWhere('nama_barang', 'like', '%'.$this->barangSearch.'%')
                            ->orWhere('kode_barang', 'like', '%'.$this->barangSearch.'%');
                    });
                })
                ->orderBy('nama_barang')
                ->get(),
            'selectedBarangs' => $this->barangIds === [] ? collect() : Barang::whereIn('id', $this->barangIds)->orderBy('nama_barang')->get(),
        ]);
    }
}
