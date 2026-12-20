{{-- Shared by banner/create and banner/edit. $banner is null when creating. --}}
<div class="grid gap-6 lg:grid-cols-3">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Content">
            <x-admin.input name="title" label="Title" :value="$banner?->title" required maxlength="50"
                hint="Up to 50 characters. Shown as the headline of the slide." />
            <x-admin.editor name="description" label="Description" :value="$banner?->description" small
                hint="Optional. Shown as plain text under the headline." />
        </x-admin.form-section>

        <x-admin.form-section title="Photo">
            <x-admin.image name="photo" label="Banner photo" :value="$banner?->photo" required
                hint="A wide photo works best." />
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Visibility">
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown on the home page', 'inactive' => 'Inactive — hidden']" :value="$banner?->status ?? 'active'" required />
        </x-admin.form-section>
    </div>
</div>
