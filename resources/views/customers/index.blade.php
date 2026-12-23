<x-app-layout>
    <x-slot name="header">Customers</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="page-head">
        <form method="GET" action="{{ route('customers.index') }}" style="display:flex;gap:8px;flex:1;max-width:420px;">
            <input class="input" type="text" name="q" value="{{ $q }}"
                placeholder="Search name or phone">
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '')
                <a href="{{ route('customers.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
        <a href="{{ route('customers.create') }}" class="btn">+ Add customer</a>
    </div>

    <div class="card">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>State</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td>{{ $c->name }}</td>
                            <td>{{ $c->phone ?? '-' }}</td>
                            <td>{{ $c->city ?? '-' }}</td>
                            <td>{{ $c->state ?? '-' }}</td>
                            <td style="white-space:nowrap;text-align:right;">
                                <a href="{{ route('customers.edit', $c) }}" class="btn btn-light btn-sm">Edit</a>
                                @if (!Auth::user()->isStaff())
                                    <form method="POST" action="{{ route('customers.destroy', $c) }}"
                                        style="display:inline;"
                                        onsubmit="return confirm('Delete {{ addslashes($c->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--c-muted);padding:28px;">
                                {{ $q !== '' ? 'Koi customer nahi mila.' : 'Abhi koi customer nahi hai.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:14px;">
        {{ $customers->links() }}
    </div>
</x-app-layout>
