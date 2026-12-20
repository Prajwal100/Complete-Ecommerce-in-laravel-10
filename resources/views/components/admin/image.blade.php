{{--
    Photo field: "Choose" opens the media library; the URL(s) are kept in an input called $name
    (comma-separated when $multiple). Admins can also paste a URL.
--}}
@props(['name', 'label', 'value' => null, 'required' => false, 'multiple' => false, 'hint' => null, 'wrapper' => ''])

<x-admin.field :name="$name" :label="$label" :required="$required" :hint="$hint ?? ($multiple ? 'You can choose several photos; the first one is the main photo.' : null)" :class="$wrapper"
    :x-data="'imagePicker('.\Illuminate\Support\Js::from((string) old($name, $value)).', '.($multiple ? 'true' : 'false').')'">
    <div class="flex gap-2">
        <input id="{{ $name }}" name="{{ $name }}" type="text" x-model="value" placeholder="Choose a photo or paste its URL"
            @if ($required) required @endif @error($name) aria-invalid="true" @enderror class="input min-w-0 flex-1">
        <button type="button" @click="open()" class="btn-secondary shrink-0 rounded-lg">
            <x-icon name="photo" class="size-4" /> Choose
        </button>
    </div>
    <ul x-show="urls.length" x-cloak class="mt-3 flex flex-wrap gap-2">
        <template x-for="url in urls" :key="url">
            <li class="group relative">
                <img :src="url" alt="" class="size-20 rounded-lg border border-stone-200 object-cover">
                <button type="button" @click="remove(url)" class="absolute -top-2 -right-2 hidden size-6 items-center justify-center rounded-full bg-stone-900 text-white group-hover:flex focus:flex" aria-label="Remove photo">
                    <x-icon name="x" class="size-3.5" />
                </button>
            </li>
        </template>
    </ul>
</x-admin.field>
