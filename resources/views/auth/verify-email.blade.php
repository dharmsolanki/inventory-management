<x-guest-layout>
    <h1 style="margin:0 0 8px;font-size:18px;">Verify your email</h1>
    <p style="margin:0 0 16px;color:var(--c-muted);">Humne verification link email par bheja hai. Link click karke verify karo.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success">Naya verification link bhej diya.</div>
    @endif

    <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn">Resend email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-light">Logout</button>
        </form>
    </div>
</x-guest-layout>