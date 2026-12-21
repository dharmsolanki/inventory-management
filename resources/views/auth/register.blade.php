<x-guest-layout>
    <h1 style="margin:0 0 16px;font-size:18px;">Create account</h1>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="field">
            <label class="label" for="name">Aapka naam</label>
            <input class="input" id="name" type="text" name="name"
                   value="{{ old('name') }}" required autofocus autocomplete="name">
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="store_name">Dukaan / business ka naam</label>
            <input class="input" id="store_name" type="text" name="store_name" maxlength="150"
                   value="{{ old('store_name') }}" required placeholder="e.g. Sharma Garments">
            @error('store_name') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" type="email" name="email"
                   value="{{ old('email') }}" required autocomplete="username">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password">Password</label>
            <input class="input" id="password" type="password" name="password"
                   required autocomplete="new-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password_confirmation">Confirm password</label>
            <input class="input" id="password_confirmation" type="password"
                   name="password_confirmation" required autocomplete="new-password">
        </div>

        <div style="margin-bottom:12px;color:var(--c-muted);font-size:12px;">
            Registration ke baad humari team aapka account activate karegi.
        </div>

        <button type="submit" class="btn" style="width:100%;">Register</button>

        <div style="margin-top:14px;text-align:center;color:var(--c-muted);">
            <a href="{{ route('login') }}">Already registered? Login</a>
        </div>
    </form>
</x-guest-layout>