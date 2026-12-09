@props(['placeholder' => 'Cari data...', 'search' => true])

<div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    @if($search)
        <label class="relative block w-full sm:max-w-sm">
            <span class="sr-only">Cari data tabel</span>
            <input wire:model.live.debounce.300ms="tableSearch" class="w-full rounded-xl border border-border bg-surface py-2.5 pl-3 pr-3 text-sm shadow-sm focus:border-navy focus:ring-navy" placeholder="{{ $placeholder }}">
        </label>
    @endif
    <label class="flex items-center gap-2 text-sm text-muted sm:ml-auto">
        Tampilkan
        <select wire:model.live="tablePerPage" class="rounded-lg border border-border bg-surface px-2 py-2 text-sm text-foreground">
            <option value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
        </select>
        baris
    </label>
</div>
