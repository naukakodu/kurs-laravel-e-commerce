<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')]
class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'customers' => User::query()
                ->when($this->search, fn (Builder $query) => $query->where(function (Builder $query) {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                }))
                ->orderBy('name')
                ->paginate(10),
        ];
    }
}; ?>

<div>
    <h2 class="text-2xl mb-6 mt-2">Lista klientów</h2>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Szukaj po nazwie lub e-mailu"
            aria-label="Szukaj klientów"
            class="rounded-md border-gray-300 shadow-sm"
        >
        {{ $customers->links() }}
    </div>
    <div class="relative overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
        <table class="w-full text-sm text-left rtl:text-right text-body">
            <thead class="text-sm text-body bg-gray-200 border-b rounded-base border-default">
            <tr>
                <th scope="col" class="px-6 py-3 font-medium">Imię i nazwisko</th>
                <th scope="col" class="px-6 py-3 font-medium">E-mail</th>
                <th scope="col" class="px-6 py-3 font-medium">E-mail zweryfikowany</th>
                <th scope="col" class="px-6 py-3 font-medium">Utworzono</th>
            </tr>
            </thead>
            <tbody>
            @forelse($customers as $customer)
                <tr class="bg-neutral-primary border-b border-default">
                    <th scope="row" class="px-6 py-4 font-medium text-heading whitespace-nowrap">{{ $customer->name }}</th>
                    <td class="px-6 py-4">{{ $customer->email }}</td>
                    <td class="px-6 py-4">{{ $customer->email_verified_at ? 'Tak' : 'Nie' }}</td>
                    <td class="px-6 py-4">{{ $customer->created_at->format('d.m.y H:i:s') }}</td>
                </tr>
            @empty
                <tr class="bg-neutral-primary border-b border-default">
                    <td colspan="4" class="text-center py-4">Brak klientów</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
