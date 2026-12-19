<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} - Dukaan ka billing aur stock, barcode se</title>
    <meta name="description" content="Barcode scan karke bill banao, stock apne aap manage ho, GST optional. Kirana, kapde, jewellery aur general store ke liye.">
    <meta property="og:title" content="{{ config('app.name') }} - Dukaan ka billing aur stock">
    <meta property="og:description" content="Barcode scan billing, stock, purchase aur reports. Phone aur computer dono par.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lp">

@php
    $phone  = config('support.phone');
    $email  = config('support.email');
    $digits = $phone ? preg_replace('/\D/', '', $phone) : '';
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
@endphp

<header class="lp-nav">
    <div class="lp-wrap">
        <a href="{{ url('/') }}" class="lp-brand">{{ config('app.name') }}</a>
        <nav class="lp-links">
            <a href="#features" class="lp-link">Features</a>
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
                <div class="lp-ico">🧾</div>
                <h3>Barcode se billing</h3>
                <p>Scanner ya phone ke camera se barcode scan karo, product bill me jud jata hai. Bill save hote hi stock kam.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">📱</div>
                <h3>Phone par bhi chalta hai</h3>
                <p>Mobile ke liye bana layout. Camera se scan karke counter ke bahar se bhi bill banao.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">🏷️</div>
                <h3>Apne barcode label</h3>
                <p>Har product ka barcode apne aap banta hai. Naam aur price ke saath label print karo.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">🧮</div>
                <h3>GST, jab chahiye tab</h3>
                <p>GST registered ho to CGST, SGST ya IGST ke saath tax invoice. Nahi ho to seedha bill.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">💸</div>
                <h3>Discount, dono tarah</h3>
                <p>Item par ya poore bill par, percentage ya rupaye me. GST ka hisaab apne aap sahi baant diya jata hai.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">💎</div>
                <h3>Design, size, color wise stock</h3>
                <p>Har design ka alag barcode, alag photo, alag stock. Pata rahe kaun sa design bika.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">📦</div>
                <h3>Purchase aur stock</h3>
                <p>Naya maal aaya to qty aur rate ke saath entry. Kharaabi ya ginti galat ho to stock theek karo, reason ke saath.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">📊</div>
                <h3>Reports</h3>
                <p>Din ke hisaab se sale aur purchase, aur har product ka kitna bika, kitna kharida.</p>
            </div>
            <div class="lp-card">
                <div class="lp-ico">🖨️</div>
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

<section class="lp-section lp-contact" id="contact">
    <div class="lp-wrap">
        <h2>Sampark karo</h2>
        <p class="lp-sub" style="margin-bottom:0;">Account activate karwana ho ya kuch poochna ho, humse baat karo.</p>

        @if ($phone || $email)
            <div class="lp-cta">
                @if ($digits)
                    <a href="https://wa.me/{{ $digits }}" target="_blank" rel="noopener" class="btn lp-btn-lg">WhatsApp par baat karo</a>
                @endif
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="btn btn-light lp-btn-lg">Call: {{ $phone }}</a>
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
    <div class="lp-wrap">&copy; {{ date('Y') }} Dravyam Digital</div>
</footer>

</body>
</html>