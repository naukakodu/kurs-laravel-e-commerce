<?php

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')]
class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public const STATUSES = [
        'pending' => 'Oczekujące',
        'processing' => 'W realizacji',
        'shipped' => 'Wysłane',
        'completed' => 'Zakończone',
        'cancelled' => 'Anulowane',
    ];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $this->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);

        abort_unless(array_key_exists($status, self::STATUSES), 422);

        DB::transaction(function () use ($orderId, $status): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if ($order->status === 'cancelled' || $order->status === $status) {
                return;
            }

            if ($status === 'cancelled') {
                $order->load('items');

                foreach ($order->items as $item) {
                    if ($item->product) {
                        $item->product()->lockForUpdate()->first()->increment('available_amount', $item->quantity);
                    }
                }
            }

            $order->update(['status' => $status]);
        });
    }

    public function with(): array
    {
        return [
            'orders' => Order::query()
                ->with(['user', 'items.product'])
                ->when($this->search, fn (Builder $query) => $query->where(function (Builder $query) {
                    $query->where('id', $this->search)
                        ->orWhere('customer_name', 'like', '%'.$this->search.'%')
                        ->orWhere('customer_email', 'like', '%'.$this->search.'%');
                }))
                ->when($this->status, fn (Builder $query) => $query->where('status', $this->status))
                ->latest()
                ->paginate(10),
            'statuses' => self::STATUSES,
        ];
    }
}; ?>

<div>
    <h2 class="text-2xl mb-6 mt-2">Lista zamówień</h2>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Szukaj po numerze, nazwie lub e-mailu"
                aria-label="Szukaj zamówień"
                class="rounded-md border-gray-300 shadow-sm"
            >
            <select wire:model.live="status" aria-label="Filtruj po statusie" class="rounded-md border-gray-300 shadow-sm">
                <option value="">Wszystkie statusy</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        {{ $orders->links() }}
    </div>

    <div class="relative overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
        <table class="w-full text-sm text-left rtl:text-right text-body">
            <thead class="text-sm text-body bg-gray-200 border-b rounded-base border-default">
            <tr>
                <th scope="col" class="px-6 py-3 font-medium">Numer</th>
                <th scope="col" class="px-6 py-3 font-medium">Klient</th>
                <th scope="col" class="px-6 py-3 font-medium">Pozycje</th>
                <th scope="col" class="px-6 py-3 font-medium">Kwota</th>
                <th scope="col" class="px-6 py-3 font-medium">Data</th>
                <th scope="col" class="px-6 py-3 font-medium">Status</th>
                <th scope="col" class="px-6 py-3 font-medium">Akcje</th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr class="bg-neutral-primary border-b border-default align-top">
                    <th scope="row" class="px-6 py-4 font-medium text-heading">#{{ $order->id }}</th>
                    <td class="px-6 py-4">
                        <div>{{ $order->customer_name }}</div>
                        <div class="text-gray-500">{{ $order->customer_email }}</div>
                        <div class="text-gray-500">{{ $order->shipping_address }}, {{ $order->shipping_postal_code }} {{ $order->shipping_city }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <ul class="space-y-1">
                            @foreach($order->items as $item)
                                <li>{{ $item->product_name }} × {{ $item->quantity }}</li>
                            @endforeach
                        </ul>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ Number::currency($order->total, 'PLN') }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $order->created_at->format('d.m.y H:i') }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $statuses[$order->status] ?? $order->status }}</td>
                    <td class="px-6 py-4">
                        <select wire:change="updateStatus({{ $order->id }}, $event.target.value)" aria-label="Status zamówienia #{{ $order->id }}" class="rounded-md border-gray-300 text-sm">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            @empty
                <tr class="bg-neutral-primary border-b border-default">
                    <td colspan="7" class="text-center py-4">Brak zamówień</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>