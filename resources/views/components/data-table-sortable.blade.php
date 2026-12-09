@props(['column', 'label', 'sortField', 'sortDirection'])

<button type="button" wire:click="sortBy('{{ $column }}')" class="inline-flex items-center gap-1 text-left hover:text-foreground">
    {{ $label }}
    @if($sortField === $column)
        <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
    @else
        <span aria-hidden="true" class="opacity-40">↕</span>
    @endif
</button>
