{{-- Shared by coupon/create and coupon/edit. $coupon is null when creating. --}}
<div class="grid gap-6 lg:grid-cols-3" x-data="{ type: @js(old('type', $coupon?->type ?? 'fixed')) }">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Discount">
            <x-admin.input name="code" label="Code" :value="$coupon?->code" required maxlength="50" autocomplete="off" class="font-mono"
                hint="Customers type this code in their cart. Codes are matched exactly." />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.select name="type" label="Type" :options="['fixed' => 'Fixed amount ($)', 'percent' => 'Percentage (%)']" :value="$coupon?->type ?? 'fixed'" required x-model="type" />
                <x-admin.input name="value" type="number" step="0.01" min="0" :value="$coupon?->value" required
                    label="Value" x-bind:max="type === 'percent' ? 100 : null"
                    hint="An amount in $ for fixed coupons, or 1–100 for percentages." />
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Limits" description="Both are optional.">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="expires_at" label="Expires on" type="date" :value="$coupon?->expires_at?->format('Y-m-d')"
                    hint="Leave empty to never expire." />
                <x-admin.input name="max_uses" label="Maximum uses" type="number" min="1" step="1" :value="$coupon?->max_uses"
                    :hint="'Leave empty for unlimited.'.($coupon ? ' Used '.number_format($coupon->times_used ?? 0).' '.\Illuminate\Support\Str::plural('time', $coupon->times_used ?? 0).' so far.' : '')" />
            </div>
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Visibility">
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — can be used', 'inactive' => 'Inactive — switched off']" :value="$coupon?->status ?? 'active'" required />
        </x-admin.form-section>
    </div>
</div>
