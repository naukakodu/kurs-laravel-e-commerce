<?php

use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    public bool $cartVisible = false;

    #[Computed]
    public function cartItems(): Collection
    {
        $cart = session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        $products = Product::query()
            ->where('is_visible', true)
            ->where('available_amount', '>', 0)
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        return collect($cart)
            ->map(function ($quantity, $productId) use ($products) {
                $product = $products->get((int) $productId);

                if (! $product) {
                    return null;
                }

                $quantity = max(1, min((int) $quantity, $product->available_amount));

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'price' => (float) ($product->discount_price ?? $product->buy_price),
                ];
            })
            ->filter()
            ->values();
    }

    #[Computed]
    public function cartTotal(): float
    {
        return $this->cartItems->sum(fn ($item) => $item['price'] * $item['quantity']);
    }

    #[On('cart-opened')]
    public function openCart(): void
    {
        $this->cartVisible = true;
    }

    #[On('cart-updated')]
    public function refreshCart(): void
    {
        unset($this->cartItems, $this->cartTotal);
    }

    public function toggleCart(): void
    {
        $this->cartVisible = ! $this->cartVisible;
    }

    public function increaseQuantity(int $productId): void
    {
        $product = Product::query()->where('is_visible', true)->find($productId);
        $cart = $this->currentCart();
        $quantity = (int) ($cart[$productId] ?? 0);

        if (! $product || $quantity >= $product->available_amount) {
            return;
        }

        $cart[$productId] = $quantity + 1;
        $this->saveCart($cart);
    }

    public function decreaseQuantity(int $productId): void
    {
        $cart = $this->currentCart();
        $quantity = (int) ($cart[$productId] ?? 0);

        if ($quantity <= 1) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity - 1;
        }

        $this->saveCart($cart);
    }

    public function removeFromCart(int $productId): void
    {
        $cart = $this->currentCart();
        unset($cart[$productId]);
        $this->saveCart($cart);
    }

    private function currentCart(): array
    {
        $cart = session()->get('cart', []);

        return is_array($cart) ? $cart : [];
    }

    private function saveCart(array $cart): void
    {
        session()->put('cart', $cart);
        unset($this->cartItems, $this->cartTotal);
        $this->dispatch('cart-updated');
    }
}; ?>

<div class="relative z-10{{ !$cartVisible ? ' hidden' : '' }}" aria-labelledby="slide-over-title" role="dialog"
     aria-modal="true">
    <button wire:click="toggleCart" type="button"
            class="fixed inset-0 h-full w-full cursor-default bg-gray-500 bg-opacity-75 transition-opacity"
            aria-label="Zamknij koszyk"></button>
    <div class="fixed inset-0 overflow-hidden">
        <div class="absolute inset-0 overflow-hidden">
            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="pointer-events-auto w-screen max-w-md">
                    <div class="flex h-full flex-col overflow-y-scroll bg-white shadow-xl">
                        <div class="flex-1 overflow-y-auto px-4 py-6 sm:px-6">
                            <div class="flex items-start justify-between">
                                <h2 class="text-lg font-medium text-gray-900" id="slide-over-title">Twój koszyk</h2>
                                <div class="ml-3 flex h-7 items-center">
                                    <button wire:click="toggleCart" type="button"
                                            class="relative -m-2 p-2 text-gray-400 hover:text-gray-500">
                                        <span class="absolute -inset-0.5"></span>
                                        <span class="sr-only">Zamknij</span>
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                             stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-8">
                                <div class="flow-root">
                                    <ul role="list" class="-my-6 divide-y divide-gray-200">
                                        @forelse ($this->cartItems as $item)
                                            <li wire:key="cart-product-{{ $item['product']->id }}"
                                                class="flex gap-4 py-6">
                                                <div
                                                    class="flex h-20 w-20 flex-shrink-0 items-center justify-center rounded-md bg-indigo-50 text-indigo-300">
                                                    <i class="fa-solid fa-box-open text-2xl" aria-hidden="true"></i>
                                                </div>
                                                <div class="flex min-w-0 flex-1 flex-col">
                                                    <div
                                                        class="flex justify-between gap-3 text-sm font-medium text-gray-900">
                                                        <h3>{{ $item['product']->name }}</h3>
                                                        <p class="whitespace-nowrap">{{ number_format($item['price'] * $item['quantity'], 2, ',', ' ') }}
                                                            PLN</p>
                                                    </div>
                                                    <p class="mt-1 text-xs text-gray-500">{{ number_format($item['price'], 2, ',', ' ') }}
                                                        PLN / szt.</p>
                                                    <div class="mt-3 flex items-center justify-between text-sm">
                                                        <div class="flex items-center gap-3">
                                                            <button
                                                                wire:click="decreaseQuantity({{ $item['product']->id }})"
                                                                type="button"
                                                                class="rounded border border-gray-300 px-2 py-1 text-gray-600 hover:bg-gray-50"
                                                                aria-label="Zmniejsz ilość">−
                                                            </button>
                                                            <span>{{ $item['quantity'] }} szt.</span>
                                                            <button
                                                                wire:click="increaseQuantity({{ $item['product']->id }})"
                                                                type="button"
                                                                class="rounded border border-gray-300 px-2 py-1 text-gray-600 hover:bg-gray-50 disabled:opacity-40"
                                                                aria-label="Zwiększ ilość" @disabled($item['quantity'] >= $item['product']->available_amount)>
                                                                +
                                                            </button>
                                                        </div>
                                                        <button wire:click="removeFromCart({{ $item['product']->id }})"
                                                                type="button"
                                                                class="font-medium text-indigo-600 hover:text-indigo-500">
                                                            Usuń
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                        @empty
                                            <li class="py-10 text-center text-sm text-gray-500">Twój koszyk jest
                                                pusty.
                                            </li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-200 px-4 py-6 sm:px-6">
                            <div class="flex justify-between text-base font-medium text-gray-900">
                                <p>Podsumowanie</p>
                                <p>{{ number_format($this->cartTotal, 2, ',', ' ') }} PLN</p>
                            </div>
                            <p class="mt-0.5 text-sm text-gray-500">Koszt dostawy zostanie obliczony przy składaniu
                                zamówienia.</p>
                            <div class="mt-6">
                                <button type="button" disabled
                                        class="flex w-full items-center justify-center rounded-md border border-transparent bg-indigo-600 px-6 py-3 text-base font-medium text-white shadow-sm opacity-60">
                                    Składanie zamówień wkrótce
                                </button>
                            </div>
                            <div class="mt-6 flex justify-center text-center text-sm text-gray-500">
                                <p>
                                    lub
                                    <button wire:click="toggleCart" type="button"
                                            class="font-medium text-indigo-600 hover:text-indigo-500">
                                        Kontynuuj zakupy
                                        <span aria-hidden="true"> &rarr;</span>
                                    </button>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

