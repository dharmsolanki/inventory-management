<x-guest-layout>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <h1 style="margin:0 0 16px;font-size:18px;">Login</h1>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" type="email" name="email"
                   value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password">Password</label>
            <input class="input" id="password" type="password" name="password"
                   required autocomplete="current-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                <input type="checkbox" name="remember"> Remember me
            </label>
        </div>

        <button type="submit" class="btn" style="width:100%;">Login</button>

        <div style="margin-top:14px;text-align:center;color:var(--c-muted);">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}">Forgot password?</a><br>
            @endif
            <a href="{{ route('register') }}">Create account</a>
        </div>
    </form>
</x-guest-layout>