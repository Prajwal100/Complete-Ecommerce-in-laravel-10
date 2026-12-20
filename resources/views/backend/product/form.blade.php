{{-- Shared by product/create and product/edit. $product is null when creating. --}}
@php
    $sizes = ['S' => 'Small', 'M' => 'Medium', 'L' => 'Large', 'XL' => 'Extra large'];
    $chosenSizes = old('size', array_filter(explode(',', (string) ($product->size ?? ''))));
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Details">
            <x-admin.input name="title" label="Title" :value="$product?->title" required maxlength="255" />
            <x-admin.editor name="summary" label="Summary" :value="$product?->summary" required small
                hint="One or two sentences, shown next to the price." />
            <x-admin.editor name="description" label="Description" :value="$product?->description"
                hint="Shown in the Description section of the product page." />
        </x-admin.form-section>

        <x-admin.form-section title="Photos">
            <x-admin.image name="photo" label="Product photos" :value="$product?->photo" required multiple />
        </x-admin.form-section>

        <x-admin.form-section title="Price and stock">
            <div class="grid gap-5 sm:grid-cols-3">
                <x-admin.input name="price" label="Price ($)" type="number" step="0.01" min="0" :value="$product?->price" required />
                <x-admin.input name="discount" label="Discount (%)" type="number" step="0.01" min="0" max="100" :value="$product?->discount" />
                <x-admin.input name="stock" label="Quantity in stock" type="number" min="0" :value="$product?->stock" required />
            </div>
            <fieldset>
                <legend class="label">Sizes</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($sizes as $code => $sizeLabel)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="size[]" value="{{ $code }}" class="peer sr-only" @checked(in_array($code, $chosenSizes, true))>
                            <span class="inline-flex items-center rounded-lg border border-stone-300 px-3.5 py-2 text-sm text-stone-700 transition peer-checked:border-stone-900 peer-checked:bg-stone-900 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                {{ $code }} <span class="ml-1 hidden text-xs opacity-70 sm:inline">{{ $sizeLabel }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-1.5 text-xs text-stone-500">Leave empty for products without sizes. With several sizes, customers must pick one.</p>
                @error('size')<p class="input-error">{{ $message }}</p>@enderror
            </fieldset>
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Visibility">
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown in the shop', 'inactive' => 'Inactive — hidden']" :value="$product?->status ?? 'active'" required />
            <x-admin.toggle name="is_featured" label="Featured" hint="Shown in the Featured section on the home page." :checked="$product ? (bool) $product->is_featured : false" />
        </x-admin.form-section>

        <x-admin.form-section title="Organisation">
            <div class="grid gap-5" x-data="categoryPicker(@js(old('cat_id', $product?->cat_id)), @js(old('child_cat_id', $product?->child_cat_id)))">
                <x-admin.field name="cat_id" label="Category" required>
                    <select id="cat_id" name="cat_id" x-model="parent" required class="input" @error('cat_id') aria-invalid="true" @enderror>
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('cat_id', $product?->cat_id) === (string) $category->id)>{{ $category->title }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <div x-show="children.length" x-cloak>
                    <x-admin.field name="child_cat_id" label="Sub-category">
                        <select id="child_cat_id" name="child_cat_id" x-model="child" class="input">
                            <option value="">None</option>
                            <template x-for="item in children" :key="item.id">
                                <option :value="item.id" x-text="item.title" :selected="item.id === child"></option>
                            </template>
                        </select>
                    </x-admin.field>
                </div>
            </div>
            <x-admin.select name="brand_id" label="Brand" :options="$brands->pluck('title', 'id')" :value="$product?->brand_id" placeholder="No brand" />
            <x-admin.select name="condition" label="Label" :options="['default' => 'None', 'new' => 'New', 'hot' => 'Popular']" :value="$product?->condition ?? 'default'" required
                hint="Shown as a badge on the product card." />
        </x-admin.form-section>
    </div>
</div>
