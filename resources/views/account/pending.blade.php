<x-guest-layout>
    @if (Auth::user()->isStaff())
        <h1 style="margin:0 0 10px;font-size:18px;">Account abhi chalu nahi hai</h1>
        <p style="margin:0 0 12px;">
            Namaste <strong>{{ Auth::user()->name }}</strong>, aapka account abhi chalu nahi hai.
        </p>
        <p style="margin:0 0 14px;color:var(--c-muted);">
            Apne dukaan ke owner se sampark karo, wahi aapka account chalu kar sakte hain.
        </p>
    @elseif ($expired)
        <h1 style="margin:0 0 10px;font-size:18px;">Plan khatam ho gaya</h1>
        <p style="margin:0 0 12px;">
            Namaste <strong>{{ Auth::user()->name }}</strong>, aapka plan
            <strong>{{ Auth::user()->valid_till->format('d M Y') }}</strong> ko khatam ho gaya hai.
        </p>
        <p style="margin:0 0 14px;color:var(--c-muted);">
            Renew karne ke liye humse sampark karo. Aapka sara data surakshit hai.
        </p>
    @else
        <h1 style="margin:0 0 10px;font-size:18px;">Account activation pending</h1>
        <p style="margin:0 0 12px;">
            Namaste <strong>{{ Auth::user()->name }}</strong>, aapka account abhi activate nahi hua hai.
        </p>
        <p style="margin:0 0 14px;color:var(--c-muted);">
            Activation ke liye humse sampark karo:
        </p>
    @endif

    @if (!Auth::user()->isStaff() && (config('support.phone') || config('support.email')))
        <div class="alert" style="background:#f8fafc;border-color:var(--c-border);">
            @if (config('support.phone'))
                <div>Phone / WhatsApp: <strong>{{ config('support.phone') }}</strong></div>
            @endif
            @if (config('support.email'))
                <div>Email: <strong>{{ config('support.email') }}</strong></div>
            @endif
        </div>
    @endif

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        @if (!Auth::user()->isStaff() && !Auth::user()->is_admin)
            <a href="{{ route('plan.index') }}" class="btn">Plan lo / renew karo</a>
        @endif
        <a href="{{ route('account.pending') }}" class="btn">Dobara check karo</a>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn btn-light">Logout</button>
        </form>
    </div>
</x-guest-layout>
