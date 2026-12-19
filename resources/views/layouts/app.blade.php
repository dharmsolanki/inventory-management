<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Inventory') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="app" x-data="{ open: false }">

        <aside class="sidebar" :class="{ 'open': open }">
            <div class="sidebar-brand">{{ config('app.name', 'Inventory') }}</div>
            <nav>
                <a href="{{ route('dashboard') }}"
                    class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @if (Auth::user()->is_admin)
                    <a href="{{ route('admin.users.index') }}"
                        class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">Admin panel</a>
                @endif
                <a href="{{ route('products.index') }}"
                    class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">Products</a>
                <a href="{{ route('customers.index') }}"
                    class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">Customers</a>
                <a href="{{ route('billing.create') }}"
                    class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}">Billing</a>
                <a href="{{ route('invoices.index') }}"
                    class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">Invoices</a>
                <a href="{{ route('purchases.index') }}"
                    class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">Purchases</a>
                <a href="{{ route('reports.index') }}"
                    class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">Reports</a>
                <a href="{{ route('barcodes.index') }}"
                    class="nav-link {{ request()->routeIs('barcodes.*') ? 'active' : '' }}">Generate Barcode</a>
                <a href="{{ route('business-profile.edit') }}"
                    class="nav-link {{ request()->routeIs('business-profile.*') ? 'active' : '' }}">Business
                    Profile</a>
            </nav>
        </aside>
        <div class="overlay" @click="open = false"></div>

        <div class="main">
            <header class="topbar">
                <div style="display:flex;align-items:center;min-width:0;">
                    <button type="button" class="menu-toggle" @click="open = !open" aria-label="Menu">&#9776;</button>
                    <div class="topbar-title">{{ $header ?? '' }}</div>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <a class="user-name" href="{{ route('profile.edit') }}"
                        style="color:var(--c-muted);text-decoration:none;">{{ Auth::user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-light btn-sm">Logout</button>
                    </form>
                </div>
            </header>

            <main class="content">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        // mobile par table ke har cell ko uske column ka naam de do (card view ke liye)
        (function() {
            function label(table) {
                var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function(th) {
                    return th.textContent.trim();
                });

                table.querySelectorAll('tbody tr').forEach(function(tr) {
                    Array.prototype.forEach.call(tr.children, function(td, i) {
                        if (td.tagName !== 'TD' || td.hasAttribute('colspan') || td.hasAttribute(
                                ':colspan')) return;
                        if (heads[i] !== undefined && td.getAttribute('data-label') !== heads[i]) {
                            td.setAttribute('data-label', heads[i]);
                        }
                    });
                });
            }

            function init() {
                document.querySelectorAll('table.tbl').forEach(function(table) {
                    label(table);
                    var body = table.tBodies[0] || table;
                    new MutationObserver(function() {
                            label(table);
                        })
                        .observe(body, {
                            childList: true,
                            subtree: true
                        });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
</body>

</html>
