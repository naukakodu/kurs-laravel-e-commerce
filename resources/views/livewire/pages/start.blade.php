<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public ?int $selectedCategoryId = null;

    public ?string $cartMessage = null;

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->where('is_visible', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function products(): Collection
    {
        return Product::query()
            ->with('category')
            ->where('is_visible', true)
            ->where('available_amount', '>', 0)
            ->when($this->selectedCategoryId, fn ($query) => $query->where('category_id', $this->selectedCategoryId))
            ->orderBy('name')
            ->get();
    }

    public function selectCategory(?int $categoryId): void
    {
        if ($categoryId !== null && ! Category::query()->where('is_visible', true)->whereKey($categoryId)->exists()) {
            return;
        }

        $this->selectedCategoryId = $categoryId;
    }

    public function addToCart(int $productId): void
    {
        $product = Product::query()
            ->where('is_visible', true)
            ->where('available_amount', '>', 0)
            ->find($productId);

        if (! $product) {
            $this->cartMessage = 'Ten produkt jest obecnie niedostępny.';

            return;
        }

        $cart = session()->get('cart', []);
        $quantity = (int) ($cart[$product->id] ?? 0);

        if ($quantity >= $product->available_amount) {
            $this->cartMessage = 'W koszyku jest już maksymalna dostępna ilość tego produktu.';

            return;
        }

        $cart[$product->id] = $quantity + 1;
        session()->put('cart', $cart);

        $this->cartMessage = 'Produkt dodano do koszyka.';
        $this->dispatch('cart-updated');
    }
}; ?>

<div class="w-full">
    <section class="rounded-2xl bg-gray-900 px-6 py-12 text-white sm:px-10 sm:py-16">
        <p class="text-sm font-semibold uppercase tracking-widest text-indigo-300">Witaj w naszym sklepie</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Znajdź coś dla siebie</h1>
        <p class="mt-4 max-w-2xl text-gray-300">Odkryj produkty dostępne w naszym sklepie i dodaj je do koszyka.</p>
    </section>

    <section class="mt-10" aria-labelledby="categories-heading">
        <div>
            <h2 id="categories-heading" class="text-2xl font-bold text-gray-900">Kategorie</h2>
            <p class="mt-1 text-sm text-gray-500">Wybierz kategorię, aby zawęzić listę produktów.</p>
        </div>
        <div class="mt-5 flex flex-wrap gap-3">
            <button type="button" wire:click="selectCategory(null)"
                    class="rounded-full px-4 py-2 text-sm font-medium {{ $selectedCategoryId === null ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' }}">
                Wszystkie produkty
            </button>
            @foreach ($this->categories as $category)
                <button type="button" wire:click="selectCategory({{ $category->id }})"
                        class="rounded-full px-4 py-2 text-sm font-medium {{ $selectedCategoryId === $category->id ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </section>

    <section class="mt-10" aria-labelledby="products-heading">
        <h2 id="products-heading" class="text-2xl font-bold text-gray-900">{{ $selectedCategoryId ? 'Produkty w kategorii' : 'Nasze produkty' }}</h2>

        @if ($cartMessage)
            <p class="mt-4 rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-700" role="status">{{ $cartMessage }}</p>
        @endif

        @if ($this->products->isEmpty())
            <p class="mt-5 rounded-xl bg-white p-8 text-center text-gray-500">Brak dostępnych produktów w tej kategorii.</p>
        @else
            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($this->products as $product)
                    <article wire:key="product-{{ $product->id }}" class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex h-40 items-center justify-center bg-gradient-to-br from-indigo-50 to-gray-100 text-indigo-300">
                            <i class="fa-solid fa-box-open text-5xl" aria-hidden="true"></i>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-medium uppercase tracking-wide text-indigo-600">{{ $product->category?->name ?? 'Pozostałe' }}</p>
                            <h3 class="mt-2 text-lg font-semibold text-gray-900">{{ $product->name }}</h3>
                            @if ($product->description)
                                <p class="mt-2 line-clamp-3 text-sm text-gray-500">{{ $product->description }}</p>
                            @endif
                            <div class="mt-4 flex items-baseline gap-2">
                                @if ($product->discount_price !== null)
                                    <p class="text-lg font-bold text-gray-900">{{ number_format((float) $product->discount_price, 2, ',', ' ') }} PLN</p>
                                    <p class="text-sm text-gray-400 line-through">{{ number_format((float) $product->buy_price, 2, ',', ' ') }} PLN</p>
                                @else
                                    <p class="text-lg font-bold text-gray-900">{{ number_format((float) $product->buy_price, 2, ',', ' ') }} PLN</p>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Dostępne: {{ $product->available_amount }} szt.</p>
                            <button type="button" wire:click="addToCart({{ $product->id }})" wire:loading.attr="disabled"
                                    class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                Dodaj do koszyka
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
