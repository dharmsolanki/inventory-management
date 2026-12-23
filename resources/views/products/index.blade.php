<x-app-layout>
    <x-slot name="header">Products</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="page-head">
        <form method="GET" action="{{ route('products.index') }}"
            style="display:flex;gap:8px;flex:1;flex-wrap:wrap;max-width:620px;">
            <input class="input" type="text" name="q" value="{{ $q }}"
                placeholder="Search name, SKU, barcode, group" style="flex:1;min-width:200px;">
            <select class="select" name="group" style="width:180px;" onchange="this.form.submit()">
                <option value="">All groups</option>
                @foreach ($groups as $g)
                    <option value="{{ $g }}" {{ $group === $g ? 'selected' : '' }}>{{ $g }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '' || $group !== '')
                <a href="{{ route('products.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
        @if (!Auth::user()->isStaff())
            <a href="{{ route('products.create') }}" class="btn">+ Add product</a>
        @endif
    </div>

    <div class="card">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>SKU</th>
                        <th>Barcode</th>
                        <th class="num">Price</th>
                        <th class="num">Stock</th>
                        <th class="num">GST %</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <x-thumb :src="$p->image_url" :name="$p->name" />
                                    <div>
                                        <div>{{ $p->name }}</div>
                                        @if ($p->group_name || $p->variant_label)
                                            <div style="color:var(--c-muted);font-size:12px;">
                                                {{ collect([$p->group_name, $p->variant_label])->filter()->implode(' · ') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $p->sku ?? '-' }}</td>
                            <td style="font-family:monospace;">{{ $p->barcode ?? '-' }}</td>
                            <td class="num">₹{{ number_format($p->price, 2) }}</td>
                            <td class="num">
                                {{ (float) $p->stock_qty }} {{ $p->unit }}
                                @if ($p->isLowStock())
                                    <span class="badge badge-warn">Low</span>
                                @endif
                            </td>
                            <td class="num">{{ (float) $p->gst_rate }}</td>
                            <td>
                                @if ($p->is_active)
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge">Inactive</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;text-align:right;">
                                @if (!Auth::user()->isStaff())
                                    <a href="{{ route('products.stock.create', $p) }}" class="btn btn-light btn-sm">+
                                        Stock</a>
                                    <a href="{{ route('products.create', ['from' => $p->id]) }}"
                                        class="btn btn-light btn-sm">+ Variant</a>
                                    <a href="{{ route('products.edit', $p) }}" class="btn btn-light btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('products.destroy', $p) }}"
                                        style="display:inline;"
                                        onsubmit="return confirm('Delete {{ addslashes($p->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;color:var(--c-muted);padding:28px;">
                                {{ $q !== '' || $group !== '' ? 'Koi product nahi mila.' : 'Abhi koi product nahi hai.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:14px;">
        {{ $products->links() }}
    </div>
</x-app-layout>
