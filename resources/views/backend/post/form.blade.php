{{-- Shared by post/create and post/edit. $post is null when creating. --}}
@php
    $chosenTags = old('tags', array_filter(array_map('trim', explode(',', (string) ($post->tags ?? '')))));
    $chosenTags = array_map('strval', (array) $chosenTags);
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Content">
            <x-admin.input name="title" label="Title" :value="$post?->title" required maxlength="255" />
            <x-admin.editor name="summary" label="Summary" :value="$post?->summary" required small
                hint="A short introduction, shown in the blog list." />
            <x-admin.editor name="description" label="Article" :value="$post?->description" />
            <x-admin.editor name="quote" label="Quote" :value="$post?->quote" small
                hint="Optional. Shown as a large pull quote above the article." />
        </x-admin.form-section>

        <x-admin.form-section title="Photo">
            <x-admin.image name="photo" label="Cover photo" :value="$post?->photo" />
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Visibility">
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — published on the blog', 'inactive' => 'Inactive — hidden']" :value="$post?->status ?? 'active'" required />
        </x-admin.form-section>

        <x-admin.form-section title="Organisation">
            <x-admin.select name="post_cat_id" label="Category" :options="$categories->pluck('title', 'id')" :value="$post?->post_cat_id" placeholder="Choose a category" required />

            <fieldset>
                <legend class="label">Tags</legend>
                @if ($tags->isEmpty())
                    <p class="text-sm text-stone-500">No tags yet. <a href="{{ route('post-tag.create') }}" class="link">Add a tag</a></p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach ($tags as $tag)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="tags[]" value="{{ $tag->title }}" class="peer sr-only" @checked(in_array((string) $tag->title, $chosenTags, true))>
                                <span class="inline-flex items-center rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 transition peer-checked:border-stone-900 peer-checked:bg-stone-900 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                                    {{ $tag->title }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('tags')<p class="input-error">{{ $message }}</p>@enderror
            </fieldset>

            <x-admin.select name="added_by" label="Author" :options="$users->pluck('name', 'id')" :value="$post ? $post->added_by : auth()->id()" placeholder="No author" />
        </x-admin.form-section>
    </div>
</div>
