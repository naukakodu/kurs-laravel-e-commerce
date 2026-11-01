<?php

use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')]
class extends Component {
    use WithPagination;

    public function with(): array
    {
        return [
            'categories' => Category::with('parent')->paginate(10),
        ];
    }

    public function deleteCategory(int $id): void
    {
        Category::findOrFail($id)->delete();
    }
}; ?>

<div>
    <h2 class="text-2xl mb-6 mt-2">Kategorie produktów</h2>
    <div class="mb-4 flex items-center gap-4">
        {{ $categories->links() }}
        <a class="text-white bg-blue-700 inline-block rounded-md border border-transparent text-sm px-4 py-2.5" href="{{ route('admin.products-categories.create') }}">
            Utwórz nową kategorię
        </a>
    </div>
    <div class="relative overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
        <table class="w-full text-sm text-left rtl:text-right text-body">
            <thead class="text-sm text-body bg-gray-200 border-b rounded-base border-default">
            <tr>
                <th scope="col" class="px-6 py-3 font-medium">Nazwa</th>
                <th scope="col" class="px-6 py-3 font-medium">Kategoria nadrzędna</th>
                <th scope="col" class="px-6 py-3 font-medium">Widoczna</th>
                <th scope="col" class="px-6 py-3 font-medium">Utworzono</th>
                <th scope="col" class="px-6 py-3 font-medium">Akcje</th>
            </tr>
            </thead>
            <tbody>
            @forelse($categories as $category)
                <tr class="bg-neutral-primary border-b border-default">
                    <th scope="row" class="px-6 py-4 font-medium text-heading whitespace-nowrap">{{ $category->name }}</th>
                    <td class="px-6 py-4">{{ $category->category_id ? $category->parent?->name : '—' }}</td>
                    <td class="px-6 py-4">{{ $category->is_visible ? 'Tak' : 'Nie' }}</td>
                    <td class="px-6 py-4">{{ $category->created_at->format('d.m.y H:i:s') }}</td>
                    <td class="px-6 py-4">
                        <a href="{{ route('admin.products-categories.edit', $category) }}" class="text-blue-700 hover:underline">Edytuj</a>
                        <button type="button" wire:click="deleteCategory({{ $category->id }})" wire:confirm="Czy na pewno chcesz usunąć tę kategorię?" class="text-red-700 hover:underline ml-2">Usuń</button>
                    </td>
                </tr>
            @empty
                <tr class="bg-neutral-primary border-b border-default">
                    <td colspan="5" class="text-center py-4">Brak kategorii</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
