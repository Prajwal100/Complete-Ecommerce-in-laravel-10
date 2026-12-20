{{-- Shared by users/create and users/edit. $user is null when creating. --}}
<div class="grid gap-6 lg:grid-cols-3">
    <div class="grid content-start gap-6 min-w-0 lg:col-span-2">
        <x-admin.form-section title="Account">
            <x-admin.input name="name" label="Name" :value="$user?->name" required maxlength="255" autocomplete="off" />
            <x-admin.input name="email" label="Email" type="email" :value="$user?->email" required maxlength="255" autocomplete="off" />
        </x-admin.form-section>

        <x-admin.form-section :title="$user ? 'Change password' : 'Password'"
            :description="$user ? 'Leave both fields empty to keep the current password.' : null">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="password" :label="$user ? 'New password' : 'Password'" type="password" :required="! $user" minlength="6" autocomplete="new-password"
                    hint="At least 6 characters." />
                <x-admin.input name="password_confirmation" label="Repeat password" type="password" :required="! $user" minlength="6" autocomplete="new-password" />
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Photo">
            <x-admin.image name="photo" label="Profile photo" :value="$user?->photo" />
        </x-admin.form-section>
    </div>

    <div class="grid content-start gap-6">
        <x-admin.form-section title="Access">
            <x-admin.select name="role" label="Role" :options="['user' => 'Customer', 'admin' => 'Admin — full access to this panel']" :value="$user?->role ?? 'user'" required />
            <x-admin.select name="status" label="Status" :options="['active' => 'Active — can sign in', 'inactive' => 'Inactive — blocked']" :value="$user?->status ?? 'active'" required />
        </x-admin.form-section>
    </div>
</div>
