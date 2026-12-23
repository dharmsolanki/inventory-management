<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} - Dukaan ka billing aur stock, barcode se</title>
    <meta name="description"
        content="Barcode scan karke bill banao, stock apne aap manage ho, GST optional. Kirana, kapde, jewellery aur general store ke liye.">
    <meta property="og:title" content="{{ config('app.name') }} - Dukaan ka billing aur stock">
    <meta property="og:description"
        content="Barcode scan billing, stock, purchase aur reports. Phone aur computer dono par.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="lp">

    @php
        $phone = config('support.phone');
        $email = config('support.email');
        $digits = $phone ? preg_replace('/\D/', '', $phone) : '';
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
    @endphp

    <header class="lp-nav">
        <div class="lp-wrap">
            <a href="{{ url('/') }}" class="lp-brand"><x-brand variant="light" /></a>
            <nav class="lp-links">
                <a href="#features" class="lp-link">Features</a>
                <a href="#pricing" class="lp-link">Pricing</a>
                <a href="#start" class="lp-link">Kaise shuru kare</a>
                <a href="#contact" class="lp-link">Contact</a>
                <a href="{{ route('login') }}" class="btn btn-light btn-sm">Login</a>
                <a href="{{ route('register') }}" class="btn btn-sm">Register</a>
            </nav>
        </div>
    </header>

    <section class="lp-hero">
        <div class="lp-wrap">
            <h1>Dukaan ka billing aur stock,<br>barcode scan se</h1>
            <p>
                Barcode scan karo, bill ban jaye, stock apne aap kam ho.
                Kirana, kapde, jewellery aur general store ke liye. Computer aur phone dono par.
            </p>
            <div class="lp-cta">
                <a href="{{ route('register') }}" class="btn lp-btn-lg">Register karo</a>
                <a href="{{ route('login') }}" class="btn btn-light lp-btn-lg">Login</a>
            </div>
        </div>
    </section>

    <section class="lp-section" id="features">
        <div class="lp-wrap">
            <h2>Aapki dukaan ke liye zaroori cheezein</h2>
            <p class="lp-sub">Roz ke kaam jo seedhe aur tez ho jate hain.</p>

            <div class="lp-grid">

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 7V5a2 2 0 0 1 2-2h2" />
                            <path d="M17 3h2a2 2 0 0 1 2 2v2" />
                            <path d="M21 17v2a2 2 0 0 1-2 2h-2" />
                            <path d="M7 21H5a2 2 0 0 1-2-2v-2" />
                            <path d="M8 7v10" />
                            <path d="M12 7v10" />
                            <path d="M16 7v10" />
                        </svg>
                    </div>
                    <h3>Barcode se billing</h3>
                    <p>Scanner ya phone ke camera se barcode scan karo, product bill me jud jata hai. Bill save hote hi
                        stock kam.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="2" width="14" height="20" rx="2" ry="2" />
                            <line x1="12" y1="18" x2="12.01" y2="18" />
                        </svg>
                    </div>
                    <h3>Phone par bhi chalta hai</h3>
                    <p>Mobile ke liye bana layout. Camera se scan karke counter ke bahar se bhi bill banao.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                            <line x1="7" y1="7" x2="7.01" y2="7" />
                        </svg>
                    </div>
                    <h3>Apne barcode label</h3>
                    <p>Har product ka barcode apne aap banta hai. Naam aur price ke saath label print karo.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect width="16" height="20" x="4" y="2" rx="2" />
                            <line x1="8" x2="16" y1="6" y2="6" />
                            <line x1="16" x2="16" y1="14" y2="18" />
                            <path d="M16 10h.01" />
                            <path d="M12 10h.01" />
                            <path d="M8 10h.01" />
                            <path d="M12 14h.01" />
                            <path d="M8 14h.01" />
                            <path d="M12 18h.01" />
                            <path d="M8 18h.01" />
                        </svg>
                    </div>
                    <h3>GST, jab chahiye tab</h3>
                    <p>GST registered ho to CGST, SGST ya IGST ke saath tax invoice. Nahi ho to seedha bill.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <line x1="19" y1="5" x2="5" y2="19" />
                            <circle cx="6.5" cy="6.5" r="2.5" />
                            <circle cx="17.5" cy="17.5" r="2.5" />
                        </svg>
                    </div>
                    <h3>Discount, dono tarah</h3>
                    <p>Item par ya poore bill par, percentage ya rupaye me. GST ka hisaab apne aap sahi baant diya jata
                        hai.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <polygon points="12 2 2 7 12 12 22 7 12 2" />
                            <polyline points="2 17 12 22 22 17" />
                            <polyline points="2 12 12 17 22 12" />
                        </svg>
                    </div>
                    <h3>Design, size, color wise stock</h3>
                    <p>Har design ka alag barcode, alag photo, alag stock. Pata rahe kaun sa design bika.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <line x1="16.5" y1="9.4" x2="7.5" y2="4.21" />
                            <path
                                d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
                            <line x1="12" y1="22.08" x2="12" y2="12" />
                        </svg>
                    </div>
                    <h3>Purchase aur stock</h3>
                    <p>Naya maal aaya to qty aur rate ke saath entry. Kharaabi ya ginti galat ho to stock theek karo,
                        reason ke saath.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <line x1="18" y1="20" x2="18" y2="10" />
                            <line x1="12" y1="20" x2="12" y2="4" />
                            <line x1="6" y1="20" x2="6" y2="14" />
                        </svg>
                    </div>
                    <h3>Reports</h3>
                    <p>Din ke hisaab se sale aur purchase, aur har product ka kitna bika, kitna kharida.</p>
                </div>

                <div class="lp-card">
                    <div class="lp-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <polyline points="6 9 6 2 18 2 18 9" />
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                            <rect x="6" y="14" width="12" height="8" />
                        </svg>
                    </div>
                    <h3>A4 aur thermal print</h3>
                    <p>Bill ko A4 par ya 80 mm ki thermal receipt me print karo.</p>
                </div>

            </div>
        </div>
    </section>

    <section class="lp-section lp-alt" id="start">
        <div class="lp-wrap">
            <h2>Kaise shuru kare</h2>
            <p class="lp-sub">Teen simple kadam.</p>

            <div class="lp-steps">
                <div class="lp-step">
                    <h3>Register karo</h3>
                    <p>Apna naam, email aur password daal kar account banao.</p>
                </div>
                <div class="lp-step">
                    <h3>Account activate karwao</h3>
                    <p>Humari team se sampark karo, hum aapka account activate kar denge.</p>
                </div>
                <div class="lp-step">
                    <h3>Billing shuru</h3>
                    <p>Business profile bharo, products jodo, barcode print karo aur bill banana shuru karo.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="lp-section" id="pricing">
        <div class="lp-wrap">
            <h2>Pricing</h2>
            <p class="lp-sub">Apni dukaan ke hisaab se plan chuno.</p>

            <div class="lp-grid">
                @foreach (config('plans') as $plan)
                    @php $saving = $plan['month'] * 12 - $plan['year']; @endphp

                    <div class="lp-card">
                        <h3>{{ $plan['name'] }}</h3>

                        <div style="font-size:30px;font-weight:700;margin:8px 0;">
                            ₹{{ number_format($plan['month']) }}
                            <span style="font-size:14px;font-weight:400;">/ mahina</span>
                        </div>

                        <p>
                            ya ₹{{ number_format($plan['year']) }} / saal
                            @if ($saving > 0)
                                (₹{{ number_format($saving) }} ki bachat)
                            @endif
                        </p>

                        <p>
                            {{ $plan['stores'] }} store<br>
                            {{ $plan['staff'] }} staff login
                        </p>

                        <a href="{{ route('register') }}" class="btn">Register karo</a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lp-section lp-contact" id="contact">
        <div class="lp-wrap">
            <h2>Sampark karo</h2>
            <p class="lp-sub" style="margin-bottom:0;">Account activate karwana ho ya kuch poochna ho, humse baat
                karo.</p>

            @if ($phone || $email)
                <div class="lp-cta">
                    @if ($digits)
                        <a href="https://wa.me/{{ $digits }}" target="_blank" rel="noopener"
                            class="btn lp-btn-lg">WhatsApp par baat karo</a>
                    @endif
                    @if ($phone)
                        <a href="tel:{{ $phone }}" class="btn btn-light lp-btn-lg">Call:
                            {{ $phone }}</a>
                    @endif
                    @if ($email)
                        <a href="mailto:{{ $email }}" class="btn btn-light lp-btn-lg">{{ $email }}</a>
                    @endif
                </div>
            @endif

            <div class="lp-cta" style="margin-top:22px;">
                <a href="{{ route('register') }}" class="btn btn-light">Register</a>
                <a href="{{ route('login') }}" class="btn btn-light">Login</a>
            </div>
        </div>
    </section>

    <footer class="lp-foot">
        <div class="lp-wrap">&copy; {{ date('Y') }} {{ config('app.name') }} - by Dravyam Digital</div>
    </footer>

</body>

</html>
