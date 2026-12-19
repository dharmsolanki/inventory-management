<x-guest-layout>
    <h1 style="margin:0 0 8px;font-size:18px;">Forgot password</h1>
    <p style="margin:0 0 16px;color:var(--c-muted);">Email daalo, reset link bhejenge.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" type="email" name="email"
                   value="{{ old('email') }}" required autofocus>
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn" style="width:100%;">Send reset link</button>
        <div style="margin-top:14px;text-align:center;">
            <a href="{{ route('login') }}">Back to login</a>
        </div>
    </form>
</x-guest-layout>