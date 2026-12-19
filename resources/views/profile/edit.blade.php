<x-app-layout>
    <x-slot name="header">My Account</x-slot>

    <div style="max-width:640px;display:grid;gap:16px;">
        <div class="card">
            <div class="card-head">Account information</div>
            <div class="card-body">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="card">
            <div class="card-head">Change password</div>
            <div class="card-body">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="card">
            <div class="card-head" style="color:var(--c-danger);">Delete account</div>
            <div class="card-body">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>