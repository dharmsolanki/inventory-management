<x-app-layout>
    <x-slot name="header">Admin: Users</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="stats">
        <div class="card card-body">
            <div class="stat-label">Total users</div>
            <div class="stat-value">{{ $stats['total'] }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Active</div>
            <div class="stat-value" style="color:var(--c-success);">{{ $stats['active'] }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Pending activation</div>
            <div class="stat-value" style="{{ $stats['pending'] > 0 ? 'color:var(--c-warn);' : '' }}">{{ $stats['pending'] }}</div>
        </div>
    </div>

    <div class="page-head">
        <form method="GET" action="{{ route('admin.users.index') }}"
              style="display:flex;gap:8px;flex:1;flex-wrap:wrap;max-width:620px;">
            <input class="input" type="text" name="q" value="{{ $q }}"
                   placeholder="Naam, email, business ya phone" style="flex:1;min-width:200px;">
            <select class="select" name="status" style="width:150px;" onchange="this.form.submit()">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Sab</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
            </select>
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '' || $status !== 'all')
                <a href="{{ route('admin.users.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
    </div>

    <div class="card">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Status</th>
                        <th class="num">Products</th>
                        <th class="num">Bills</th>
                        <th class="num">Sale</th>
                        <th>Last bill</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div>{{ $u->name }}</div>
                            <div style="color:var(--c-muted);font-size:12px;font-weight:400;">{{ $u->email }}</div>
                            @if ($u->stores->count())
                                <div style="color:var(--c-muted);font-size:12px;font-weight:400;">{{ $u->stores->pluck('name')->implode(', ') }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $u->is_active ? 'badge-success' : 'badge-warn' }}">
                                {{ $u->is_active ? 'Active' : 'Pending' }}
                            </span>
                        </td>
                        <td class="num">{{ $u->products_count }}</td>
                        <td class="num">{{ $u->bills_count }}</td>
                        <td class="num">₹{{ number_format((float) ($u->sales_total ?? 0), 2) }}</td>
                        <td>{{ $u->last_bill_at ? \Carbon\Carbon::parse($u->last_bill_at)->format('d M Y') : '-' }}</td>
                        <td style="text-align:right;">
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-light btn-sm">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--c-muted);padding:28px;">
                            Koi user nahi mila.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:14px;">
        {{ $users->links() }}
    </div>
</x-app-layout>