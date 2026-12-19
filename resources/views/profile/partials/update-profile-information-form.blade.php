<form id="send-verification" method="POST" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="POST" action="{{ route('profile.update') }}">
    @csrf
    @method('PATCH')

    @if (session('status') === 'profile-updated')
        <div class="alert alert-success">Saved.</div>
    @endif

    <div class="field">
        <label class="label" for="name">Name</label>
        <input class="input" id="name" type="text" name="name"
               value="{{ old('name', $user->name) }}" required autocomplete="name">
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email"
               value="{{ old('email', $user->email) }}" required autocomplete="username">
        @error('email') <div class="error">{{ $message }}</div> @enderror

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div style="margin-top:8px;color:var(--c-warn);">
                Email verify nahi hui.
                <button form="send-verification" type="submit"
                        style="background:none;border:0;padding:0;color:var(--c-primary);cursor:pointer;text-decoration:underline;">
                    Resend verification email
                </button>
            </div>
        @endif
    </div>

    <button type="submit" class="btn">Save</button>
</form>