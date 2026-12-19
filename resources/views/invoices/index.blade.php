<x-app-layout>
    <x-slot name="header">Invoices</x-slot>

    <div class="page-head">
        <form method="GET" action="{{ route('invoices.index') }}" style="display:flex;gap:8px;flex:1;max-width:420px;">
            <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Invoice no, customer ya phone">
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '')
                <a href="{{ route('invoices.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
        <a href="{{ route('billing.create') }}" class="btn">+ New bill</a>
    </div>

    <div class="card">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Payment</th>
                        <th class="num">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td style="font-family:monospace;">
                            {{ $inv->invoice_no }}
                            @if ($inv->status === 'cancelled') <span class="badge badge-danger">Cancelled</span> @endif
                        </td>
                        <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                        <td>{{ $inv->customer_name ?? 'Walk-in' }}</td>
                        <td>{{ strtoupper($inv->payment_method) }}</td>
                        <td class="num" style="{{ $inv->status === 'cancelled' ? 'text-decoration:line-through;color:var(--c-muted);' : '' }}">₹{{ number_format($inv->total, 2) }}</td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a href="{{ route('invoices.show', $inv) }}" target="_blank" class="btn btn-light btn-sm">View / Print</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--c-muted);padding:28px;">
                            {{ $q !== '' ? 'Koi invoice nahi mila.' : 'Abhi koi bill nahi bana.' }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:14px;">
        {{ $invoices->links() }}
    </div>
</x-app-layout>