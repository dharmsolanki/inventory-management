<form method="POST" action="{{ route('password.update') }}">
    @csrf
    @method('PUT')

    @if (session('status') === 'password-updated')
        <div class="alert alert-success">Password updated.</div>
    @endif

    <div class="field">
        <label class="label" for="update_password_current_password">Current password</label>
        <input class="input" id="update_password_current_password" type="password"
               name="current_password" autocomplete="current-password">
        @if ($errors->updatePassword->first('current_password'))
            <div class="error">{{ $errors->updatePassword->first('current_password') }}</div>
        @endif
    </div>

    <div class="field">
        <label class="label" for="update_password_password">New password</label>
        <input class="input" id="update_password_password" type="password"
               name="password" autocomplete="new-password">
        @if ($errors->updatePassword->first('password'))
            <div class="error">{{ $errors->updatePassword->first('password') }}</div>
        @endif
    </div>

    <div class="field">
        <label class="label" for="update_password_password_confirmation">Confirm password</label>
        <input class="input" id="update_password_password_confirmation" type="password"
               name="password_confirmation" autocomplete="new-password">
        @if ($errors->updatePassword->first('password_confirmation'))
            <div class="error">{{ $errors->updatePassword->first('password_confirmation') }}</div>
        @endif
    </div>

    <button type="submit" class="btn">Update password</button>
</form>