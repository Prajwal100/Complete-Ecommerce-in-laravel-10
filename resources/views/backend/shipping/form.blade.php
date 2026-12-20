{{-- Shared by shipping/create and shipping/edit. $shipping is null when creating. --}}
<div class="max-w-2xl">
    <x-admin.form-section title="Shipping option" description="Customers choose one of the active options at checkout.">
        <x-admin.input name="type" label="Name" :value="$shipping?->type" required maxlength="255" placeholder="e.g. Standard delivery" />
        <x-admin.input name="price" label="Price ($)" type="number" step="0.01" min="0" :value="$shipping?->price"
            hint="Leave empty or 0 for free shipping." />
        <x-admin.select name="status" label="Status" :options="['active' => 'Active — offered at checkout', 'inactive' => 'Inactive — hidden']" :value="$shipping?->status ?? 'active'" required />
    </x-admin.form-section>
</div>
