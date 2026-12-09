<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithDataTables;
use App\Models\TransaksiSewa;
use Livewire\Component;

class NotifikasiJatuhTempo extends Component
{
    use InteractsWithDataTables;

    protected function tableSortableColumns(): array
    {
        return ['id', 'nama_penyewa_manual', 'tanggal_kembali_rencana', 'status', 'created_at'];
    }

    public function render()
    {
        $query = $this->applyTableSearch(
            TransaksiSewa::with(['penyewa', 'barang.barang'])
                ->where('status', 'berjalan')
                ->whereDate('tanggal_kembali_rencana', '<=', now()),
            ['id', 'nama_penyewa_manual', 'status'],
            fn ($query, $search) => $query->orWhereHas('penyewa', fn ($renterQuery) => $renterQuery->where('nama', 'like', '%'.$search.'%'))
        );

        return view('livewire.notifikasi-jatuh-tempo', [
            'transaksis' => $this->applyTableSort($query)->paginate($this->tablePageSize()),
            'jumlah' => TransaksiSewa::where('status', 'berjalan')->whereDate('tanggal_kembali_rencana', '<=', now())->count(),
        ]);
    }
}
