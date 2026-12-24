<x-app-layout>
    <x-slot name="header">Dashboard
        @if (Auth::user()->currentStoreName())
            · {{ Auth::user()->currentStoreName() }}
        @endif
    </x-slot>

    @php
        $me = Auth::user();
        $owner = $me->accountOwner();
        $till = $owner->valid_till;
        $daysLeft = $till ? (int) now()->startOfDay()->diffInDays($till) : null;
    @endphp

    <div class="card card-body"
        style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center;">
        <div>
            <div class="stat-label">{{ $owner->is_trial ? 'Free trial' : 'Active plan' }}</div>
            <div class="stat-value">
                {{ $owner->is_admin ? 'Admin' : ($owner->is_trial ? '7 din free trial' : $me->planName()) }}</div>
            @if ($owner->is_trial && $daysLeft <= 3)
                <div style="color:var(--c-muted);">Trial jaldi khatam hoga. Plan chun lo, bache din bhi judenge.</div>
            @endif
            <div style="color:var(--c-muted);font-size:12px;">
                {{ $me->maxStores() }} store · {{ $me->maxStaff() }} staff login
            </div>
        </div>
        <div style="text-align:right;">
            <div class="stat-label">Expiry</div>
            @if ($till)
                <div><strong>{{ $till->format('d M Y') }}</strong></div>
                <span class="badge {{ $daysLeft <= 7 ? 'badge-warn' : 'badge-success' }}">
                    {{ $daysLeft === 0 ? 'Aaj last din' : $daysLeft . ' din baaki' }}
                </span>
            @else
                <div><strong>Koi expiry nahi</strong></div>
            @endif

            @if (!Auth::user()->isStaff() && !Auth::user()->is_admin)
                <a href="{{ route('plan.index') }}" class="btn">Plan lo / renew karo</a>
            @endif
        </div>
    </div>

    <div class="stats">
        <div class="card card-body">
            <div class="stat-label">Products</div>
            <div class="stat-value">{{ $productCount }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Customers</div>
            <div class="stat-value">{{ $customerCount }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Today's Sales</div>
            <div class="stat-value">₹{{ number_format($todaySales, 2) }}</div>
            <div style="color:var(--c-muted);font-size:12px;">{{ $todayBills }}
                {{ $todayBills === 1 ? 'bill' : 'bills' }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Low Stock</div>
            <div class="stat-value" style="{{ $lowStockCount > 0 ? 'color:var(--c-warn);' : '' }}">
                {{ $lowStockCount }}
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;">

        <div class="card">
            <div class="card-head">Low stock items</div>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="num">Stock</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lowStock as $p)
                            <tr>
                                <td>{{ $p->name }}</td>
                                <td class="num">
                                    {{ (float) $p->stock_qty }} {{ $p->unit }}
                                    <span class="badge {{ $p->stock_qty <= 0 ? 'badge-danger' : 'badge-warn' }}">
                                        {{ $p->stock_qty <= 0 ? 'Out' : 'Low' }}
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    @if (!Auth::user()->isStaff())
                                        <a href="{{ route('products.stock.create', $p) }}"
                                            class="btn btn-light btn-sm">+
                                            Stock</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:var(--c-muted);padding:22px;">Sab
                                    items ka stock theek hai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($lowStockCount > count($lowStock))
                <div style="padding:10px 14px;color:var(--c-muted);font-size:12px;">
                    Pehle {{ count($lowStock) }} dikh rahe hain, total {{ $lowStockCount }}.
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head" style="display:flex;justify-content:space-between;align-items:center;">
                <span>Recent bills</span>
                <a href="{{ route('billing.create') }}" class="btn btn-sm">+ New bill</a>
            </div>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th class="num">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $inv)
                            <tr>
                                <td style="font-family:monospace;">
                                    {{ $inv->invoice_no }}
                                    @if ($inv->status === 'cancelled')
                                        <span class="badge badge-danger">Cancelled</span>
                                    @endif
                                </td>
                                <td>{{ $inv->customer_name ?? 'Walk-in' }}</td>
                                <td class="num">₹{{ number_format($inv->total, 2) }}</td>
                                <td style="text-align:right;">
                                    <a href="{{ route('invoices.show', $inv) }}" target="_blank"
                                        class="btn btn-light btn-sm">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;color:var(--c-muted);padding:22px;">Abhi koi
                                    bill nahi bana.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
