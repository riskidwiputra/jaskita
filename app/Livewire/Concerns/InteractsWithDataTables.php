<?php

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;

trait InteractsWithDataTables
{
    use WithPagination;

    public string $tableSearch = '';

    public string $tablePerPage = '10';

    public string $tableSortField = 'created_at';

    public string $tableSortDirection = 'desc';

    protected function tableSortableColumns(): array
    {
        return ['created_at'];
    }

    public function updatedTableSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTablePerPage(): void
    {
        if (! in_array($this->tablePerPage, ['10', '25', '50', '100'], true)) {
            $this->tablePerPage = '10';
        }

        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->tableSortableColumns(), true)) {
            return;
        }

        if ($this->tableSortField === $field) {
            $this->tableSortDirection = $this->tableSortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->tableSortField = $field;
            $this->tableSortDirection = 'asc';
        }

        $this->resetPage();
    }

    protected function applyTableSort(Builder $query): Builder
    {
        $field = in_array($this->tableSortField, $this->tableSortableColumns(), true)
            ? $this->tableSortField
            : 'created_at';
        $direction = $this->tableSortDirection === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($field, $direction);
    }

    protected function tablePageSize(): int
    {
        return in_array($this->tablePerPage, ['10', '25', '50', '100'], true)
            ? (int) $this->tablePerPage
            : 10;
    }

    protected function applyTableSearch(Builder $query, array $columns, ?Closure $relatedSearch = null): Builder
    {
        $search = trim($this->tableSearch);

        if ($search === '' || ($columns === [] && $relatedSearch === null)) {
            return $query;
        }

        return $query->where(function (Builder $searchQuery) use ($columns, $search, $relatedSearch): void {
            foreach ($columns as $column) {
                $searchQuery->orWhere($column, 'like', '%'.$search.'%');
            }

            if ($relatedSearch !== null) {
                $relatedSearch($searchQuery, $search);
            }
        });
    }
}
