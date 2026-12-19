<x-app-layout>
    <x-slot name="header">Purchases</x-slot>

    <div class="page-head">
        <form method="GET" action="{{ route('purchases.index') }}" style="display:flex;gap:8px;flex:1;max-width:420px;">
            <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Supplier, bill no ya purchase no">
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '')
                <a href="{{ route('purchases.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
        <a href="{{ route('purchases.create') }}" class="btn">+ New purchase</a>
    </div>

    <div class="card">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Purchase</th>
                        <th>Date</th>
                        <th>Supplier</th>
                        <th>Bill no</th>
                        <th class="num">Items</th>
                        <th class="num">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($purchases as $p)
                    <tr>
                        <td style="font-family:monospace;">{{ $p->purchase_no }}</td>
                        <td>{{ $p->purchase_date->format('d M Y') }}</td>
                        <td>{{ $p->supplier_name ?? '-' }}</td>
                        <td>{{ $p->bill_no ?? '-' }}</td>
                        <td class="num">{{ $p->items_count }}</td>
                        <td class="num">₹{{ number_format($p->total, 2) }}</td>
                        <td style="text-align:right;">
                            <a href="{{ route('purchases.show', $p) }}" class="btn btn-light btn-sm">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--c-muted);padding:28px;">
                            {{ $q !== '' ? 'Koi purchase nahi mila.' : 'Abhi koi purchase entry nahi hai.' }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:14px;">
        {{ $purchases->links() }}
    </div>
</x-app-layout>