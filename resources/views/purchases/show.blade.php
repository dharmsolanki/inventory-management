<x-app-layout>
    <x-slot name="header">Purchase {{ $purchase->purchase_no }}</x-slot>

    <div style="max-width:900px;display:grid;gap:16px;">

        <div class="card">
            <div class="card-body" style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                <div>
                    <div class="stat-label">Supplier</div>
                    <div style="font-weight:600;">{{ $purchase->supplier_name ?? '-' }}</div>
                </div>
                <div>
                    <div class="stat-label">Bill no</div>
                    <div style="font-weight:600;">{{ $purchase->bill_no ?? '-' }}</div>
                </div>
                <div>
                    <div class="stat-label">Date</div>
                    <div style="font-weight:600;">{{ $purchase->purchase_date->format('d M Y') }}</div>
                </div>
                <div style="text-align:right;">
                    <div class="stat-label">Total</div>
                    <div class="stat-value" style="margin-top:0;">₹{{ number_format($purchase->total, 2) }}</div>
                </div>
            </div>
            @if ($purchase->notes)
                <div style="padding:0 18px 16px;color:var(--c-muted);">Note: {{ $purchase->notes }}</div>
            @endif
        </div>

        <div class="card">
            <div class="card-head">Items</div>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="num">Qty</th>
                            <th class="num">Rate</th>
                            <th class="num">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($purchase->items as $it)
                        <tr>
                            <td>{{ $it->name }}</td>
                            <td class="num">{{ (float) $it->qty }} {{ $it->unit }}</td>
                            <td class="num">₹{{ number_format($it->rate, 2) }}</td>
                            <td class="num">₹{{ number_format($it->amount, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <a href="{{ route('purchases.index') }}" class="btn btn-light">Back to purchases</a>
            <a href="{{ route('purchases.create') }}" class="btn">+ New purchase</a>
        </div>
    </div>
</x-app-layout>