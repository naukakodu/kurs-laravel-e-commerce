<?php

use App\Models\Category;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')]
class extends Component {
    public Category $category;
    public string $name = '';
    public string $description = '';
    public ?int $category_id = null;
    public bool $is_visible = false;

    public function mount(Category $category): void
    {
        $this->category = $category;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->category_id = $category->category_id;
        $this->is_visible = $category->is_visible;
    }

    public function parentCategories(): Collection
    {
        $excludedIds = [$this->category->id];
        $parentIds = [$this->category->id];

        while ($parentIds !== []) {
            $parentIds = Category::whereIn('category_id', $parentIds)->pluck('id')->all();
            $excludedIds = [...$excludedIds, ...$parentIds];
        }

        return Category::whereNotIn('id', $excludedIds)->orderBy('name')->get();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:categories,id', 'not_in:' . $this->category->id],
            'is_visible' => ['boolean'],
        ];
    }

    public function save()
    {
        $validated = $this->validate();
        $parent = !empty($validated['category_id']) ? Category::find($validated['category_id']) : null;
        $this->category->update([
            ...$validated,
            'level' => $parent ? $parent->level + 1 : 0,
        ]);

        return $this->redirect(route('admin.products-categories.index'));
    }
}; ?>

<div>
    <h2 class="text-2xl mb-6 mt-2">Edytuj kategorię</h2>
    <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <form wire:submit.prevent="save" class="space-y-5">
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">Nazwa <span class="text-red-500">*</span></label>
                <input id="name" type="text" wire:model="name" class="h-11 w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm">
                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-medium text-gray-700">Kategoria nadrzędna</label>
                <select id="category_id" wire:model="category_id" class="h-11 w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm">
                    <option value="">Brak</option>
            @foreach($this->parentCategories() as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-gray-700">Opis</label>
                <textarea id="description" wire:model="description" rows="5" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm"></textarea>
                @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-3 text-sm font-medium text-gray-800">
                <input type="checkbox" wire:model="is_visible" class="h-4 w-4 rounded border-gray-300 text-blue-600">
                Kategoria widoczna
            </label>
            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-md bg-blue-700 px-4 py-2.5 text-sm text-white">Zapisz zmiany</button>
                <a href="{{ route('admin.products-categories.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-700">Anuluj</a>
            </div>
        </form>
    </div>
</div>
