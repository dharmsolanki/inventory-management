<x-guest-layout>
    <h1 style="margin:0 0 16px;font-size:18px;">Reset password</h1>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" type="email" name="email"
                   value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            @error('email') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password">New password</label>
            <input class="input" id="password" type="password" name="password"
                   required autocomplete="new-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password_confirmation">Confirm password</label>
            <input class="input" id="password_confirmation" type="password"
                   name="password_confirmation" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn" style="width:100%;">Reset password</button>
    </form>
</x-guest-layout>