<x-guest-layout>
    <h1 style="margin:0 0 8px;font-size:18px;">Confirm password</h1>
    <p style="margin:0 0 16px;color:var(--c-muted);">Secure area. Aage badhne se pehle password confirm karo.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="field">
            <label class="label" for="password">Password</label>
            <input class="input" id="password" type="password" name="password"
                   required autofocus autocomplete="current-password">
            @error('password') <div class="error">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn" style="width:100%;">Confirm</button>
    </form>
</x-guest-layout>