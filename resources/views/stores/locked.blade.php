<x-app-layout>
    <x-slot name="header">Stores</x-slot>

    <div class="card" style="max-width:640px;">
        <div class="card-body">
            <span class="badge badge-warn">Premium feature</span>
            <h2 style="margin:12px 0 8px;font-size:20px;">Ek se zyada store chalao</h2>

            <p style="margin:0 0 10px;color:var(--c-muted);">
                Har store ka alag stock, alag products, alag bills aur alag Business Profile (GST, invoice prefix).
                Ek click me store badlo aur us store ki sale dekho.
            </p>
            <p style="margin:0 0 14px;color:var(--c-muted);">
                Ye feature monthly subscription par milta hai. Chalu karwane ke liye humse sampark karo.
            </p>

            @if (config('support.phone') || config('support.email'))
                <div class="alert" style="background:#f8fafc;border-color:var(--c-border);margin-bottom:0;">
                    @if (config('support.phone'))
                        <div>Phone / WhatsApp: <strong>{{ config('support.phone') }}</strong></div>
                    @endif
                    @if (config('support.email'))
                        <div>Email: <strong>{{ config('support.email') }}</strong></div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>