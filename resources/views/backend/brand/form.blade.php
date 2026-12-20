{{-- Shared by brand/create and brand/edit. $brand is null when creating. --}}
<div class="max-w-2xl">
    <x-admin.form-section title="Brand">
        <x-admin.input name="title" label="Name" :value="$brand?->title" required maxlength="255" />
        <x-admin.select name="status" label="Status" :options="['active' => 'Active — shown in the shop', 'inactive' => 'Inactive — hidden']" :value="$brand?->status ?? 'active'" required />
    </x-admin.form-section>
</div>
