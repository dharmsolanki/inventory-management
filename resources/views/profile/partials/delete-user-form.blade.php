<p style="margin:0 0 14px;color:var(--c-muted);">
    Account delete hone par saara data permanently chala jayega. Undo nahi hota.
</p>

<form method="POST" action="{{ route('profile.destroy') }}"
      onsubmit="return confirm('Account permanently delete karna hai?');">
    @csrf
    @method('DELETE')

    <div class="field">
        <label class="label" for="delete_password">Password</label>
        <input class="input" id="delete_password" type="password" name="password"
               placeholder="Confirm with password" autocomplete="current-password">
        @if ($errors->userDeletion->first('password'))
            <div class="error">{{ $errors->userDeletion->first('password') }}</div>
        @endif
    </div>

    <button type="submit" class="btn btn-danger">Delete account</button>
</form>