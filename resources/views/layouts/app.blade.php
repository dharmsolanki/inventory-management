<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1033">
    <title>{{ config('app.name', 'TrackBill') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="app" x-data="{ open: false }">

        <aside class="sidebar" :class="{ 'open': open }">
            <div class="sidebar-brand">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 6v12" />
                        <path d="M9 6v12" />
                        <path d="M13 6v12" />
                        <path d="M17 6v12" />
                        <path d="M20 6v12" />
                    </svg>
                </span>
                <x-brand variant="dark" />
            </div>
            <nav>
                <a href="{{ route('dashboard') }}"
                    class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <rect width="7" height="9" x="3" y="3" rx="1" />
                        <rect width="7" height="5" x="14" y="3" rx="1" />
                        <rect width="7" height="9" x="14" y="12" rx="1" />
                        <rect width="7" height="5" x="3" y="16" rx="1" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                @if (Auth::user()->is_admin)
                    <a href="{{ route('admin.users.index') }}"
                        class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        </svg>
                        <span>Admin panel</span>
                    </a>
                @endif

                <a href="{{ route('products.index') }}"
                    class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <line x1="16.5" y1="9.4" x2="7.5" y2="4.21" />
                        <path
                            d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
                        <line x1="12" y1="22.08" x2="12" y2="12" />
                    </svg>
                    <span>Products</span>
                </a>

                <a href="{{ route('customers.index') }}"
                    class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span>Customers</span>
                </a>

                <a href="{{ route('billing.create') }}"
                    class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 7V5a2 2 0 0 1 2-2h2" />
                        <path d="M17 3h2a2 2 0 0 1 2 2v2" />
                        <path d="M21 17v2a2 2 0 0 1-2 2h-2" />
                        <path d="M7 21H5a2 2 0 0 1-2-2v-2" />
                        <path d="M8 7v10" />
                        <path d="M12 7v10" />
                        <path d="M16 7v10" />
                    </svg>
                    <span>Billing</span>
                </a>

                <a href="{{ route('invoices.index') }}"
                    class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="16" y1="13" x2="8" y2="13" />
                        <line x1="16" y1="17" x2="8" y2="17" />
                    </svg>
                    <span>Invoices</span>
                </a>

                @if (! Auth::user()->isStaff())
                <a href="{{ route('purchases.index') }}"
                    class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="9" cy="21" r="1" />
                        <circle cx="20" cy="21" r="1" />
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                    </svg>
                    <span>Purchases</span>
                </a>
                @endif

                @if (! Auth::user()->isStaff())
                <a href="{{ route('reports.index') }}"
                    class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <line x1="18" y1="20" x2="18" y2="10" />
                        <line x1="12" y1="20" x2="12" y2="4" />
                        <line x1="6" y1="20" x2="6" y2="14" />
                    </svg>
                    <span>Reports</span>
                </a>
                @endif

                <a href="{{ route('barcodes.index') }}"
                    class="nav-link {{ request()->routeIs('barcodes.*') ? 'active' : '' }}">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                        <line x1="7" y1="7" x2="7.01" y2="7" />
                    </svg>
                    <span>Generate Barcode</span>
                </a>

                @if (!Auth::user()->isStaff())
                    <a href="{{ route('stores.index') }}"
                        class="nav-link {{ request()->routeIs('stores.*') ? 'active' : '' }}">
                        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9 22 9 12 15 12 15 22" />
                        </svg>
                        <span>Stores</span>
                        @if (!Auth::user()->hasStoreFeature())
                            <span class="badge badge-warn" style="margin-left:auto;">Premium</span>
                        @endif
                    </a>

                    <a href="{{ route('staff.index') }}"
                        class="nav-link {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="8.5" cy="7" r="4" />
                            <line x1="20" y1="8" x2="20" y2="14" />
                            <line x1="23" y1="11" x2="17" y2="11" />
                        </svg>
                        <span>Staff</span>
                    </a>
                @endif

                @if (!Auth::user()->isStaff())
                    <a href="{{ route('business-profile.edit') }}"
                        class="nav-link {{ request()->routeIs('business-profile.*') ? 'active' : '' }}">
                        <svg class="ico" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2" />
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
                        </svg>
                        <span>Business Profile</span>
                    </a>
                @endif
            </nav>
        </aside>
        <div class="overlay" @click="open = false"></div>

        <div class="main">
            <header class="topbar">
                <div style="display:flex;align-items:center;min-width:0;">
                    <button type="button" class="menu-toggle" @click="open = !open"
                        aria-label="Menu">&#9776;</button>
                    <div class="topbar-title">{{ $header ?? '' }}</div>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    @php
                        $authUser = Auth::user();
                        $curStore = $authUser->currentStoreId();
                        $storeList =
                            $authUser->isStaff() || !$authUser->hasStoreFeature()
                                ? collect()
                                : $authUser
                                    ->stores()
                                    ->whereKey($authUser->allowedStoreIds())
                                    ->orderBy('id')
                                    ->get(['id', 'name']);
                        $curName =
                            $storeList->firstWhere('id', $curStore)?->name ??
                            \App\Models\Store::whereKey($curStore)->value('name');
                    @endphp

                    @if ($storeList->count() > 1)
                        <form method="POST" action="{{ route('stores.switch') }}" style="margin:0;">
                            @csrf
                            <select name="store_id" class="select store-switch" onchange="this.form.submit()"
                                aria-label="Store badlo">
                                @foreach ($storeList as $s)
                                    <option value="{{ $s->id }}"
                                        {{ (int) $s->id === (int) $curStore ? 'selected' : '' }}>{{ $s->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif ($authUser->isStaff() && $curName)
                        <span class="store-badge">{{ $curName }}</span>
                    @endif

                    <a class="user-chip" href="{{ route('profile.edit') }}">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($authUser->name, 0, 1)) }}</span>
                        <span class="user-name">{{ $authUser->name }}</span>
                    </a>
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
