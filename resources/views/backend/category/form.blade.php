{{-- Shared by category/create and category/edit. $category is null when creating. --}}
@php
    // After a failed submit an unticked switch is simply missing from the old input.
    $isParent = old() ? old('is_parent') == '1' : ($category ? (bool) $category->is_parent : true);
    $parentId = (string) old('parent_id', $category?->parent_id);
@endphp

<div class="grid gap-6 lg:grid-cols-3" x-data="{ isParent: @js($isParent), parent: @js($parentId) }">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Details">
            <x-admin.input name="title" label="Title" :value="$category?->title" required maxlength="255" />
            <x-admin.editor name="summary" label="Summary" :value="$category?->summary" small
                hint="Optional. A short description of the category." />
        </x-admin.form-section>

        <x-admin.form-section title="Photo">
            <x-admin.image name="photo" label="Category photo" :value="$category?->photo" />
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Visibility">
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown in the shop', 'inactive' => 'Inactive — hidden']" :value="$category?->status ?? 'active'" required />
        </x-admin.form-section>

        <x-admin.form-section title="Place in the menu">
            <x-admin.toggle name="is_parent" label="Top-level category" hint="Turn off to make this a sub-category of another category."
                :checked="$isParent" x-model="isParent" />

            {{-- When it is a top-level category, send an empty parent so an old parent is cleared. --}}
            <input type="hidden" name="parent_id" value="" :disabled="!isParent">

            <div x-show="!isParent" x-cloak>
                <x-admin.field name="parent_id" label="Parent category" required>
                    <select id="parent_id" name="parent_id" x-model="parent" :disabled="isParent" :required="!isParent" class="input" @error('parent_id') aria-invalid="true" @enderror>
                        <option value="">Choose a category</option>
                        @foreach ($parent_cats as $parentCat)
                            @continue($category && $parentCat->id === $category->id)
                            <option value="{{ $parentCat->id }}" @selected($parentId === (string) $parentCat->id)>{{ $parentCat->title }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
            </div>
        </x-admin.form-section>
    </div>
</div>
