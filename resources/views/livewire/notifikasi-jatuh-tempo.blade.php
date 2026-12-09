<div>
    <div class="mb-4 rounded border border-yellow-200 bg-yellow-50 p-4"><strong>{{ $jumlah }}</strong> transaksi jatuh tempo atau mendekati hari ini.</div>
    <div class="overflow-hidden rounded-2xl border border-border bg-surface p-4 shadow-sm">
        <x-data-table-toolbar placeholder="Cari ID, nama penyewa, atau status..."/>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-background/70 text-xs uppercase tracking-wide text-muted"><tr>
                    <th class="px-4 py-3 text-left"><x-data-table-sortable column="id" label="ID" :sort-field="$tableSortField" :sort-direction="$tableSortDirection"/></th>
                    <th class="px-4 py-3 text-left">Penyewa</th>
                    <th class="px-4 py-3 text-left"><x-data-table-sortable column="tanggal_kembali_rencana" label="Jatuh tempo" :sort-field="$tableSortField" :sort-direction="$tableSortDirection"/></th>
                    <th class="px-4 py-3 text-left"><x-data-table-sortable column="status" label="Status" :sort-field="$tableSortField" :sort-direction="$tableSortDirection"/></th>
                </tr></thead>
                <tbody class="divide-y divide-border">
                    @forelse($transaksis as $t)
                        <tr><td class="px-4 py-3">#{{ $t->id }}</td><td class="px-4 py-3">{{ $t->namaPenyewa() }}</td><td class="px-4 py-3">{{ $t->tanggal_kembali_rencana->format('d/m/Y') }}</td><td class="px-4 py-3">{{ $t->status }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-muted">Tidak ada transaksi jatuh tempo yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-border px-1 pt-3">{{ $transaksis->links('components.pagination') }}</div>
    </div>
</div>
