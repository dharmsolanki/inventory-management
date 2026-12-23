<x-app-layout>
    <x-slot name="header">Stores</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card" style="margin-bottom:16px;">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Store</th>
                        <th class="num">Products</th>
                        <th class="num">Bills</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stores as $s)
                        <tr>
                            <td>
                                {{ $s->name }}
                                @if ($s->id === $currentId)
                                    <span class="badge badge-success">Abhi khula</span>
                                @endif
                            </td>
                            <td class="num">{{ $s->products_count }}</td>
                            <td class="num">{{ $s->bills_count }}</td>
                            <td style="text-align:right;">
                                @if (!in_array($s->id, $allowedIds))
                                    <span class="badge badge-warn">Plan limit: band</span>
                                @elseif ($s->id !== $currentId)
                                    <form method="POST" action="{{ route('stores.switch') }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="store_id" value="{{ $s->id }}">
                                        <button type="submit" class="btn btn-light btn-sm">Is store par jao</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="max-width:560px;">
        <div class="card-head">Naya store jodo</div>
        <div class="card-body">
            @if ($stores->count() >= $max)
                <div style="color:var(--c-muted);">Aapke plan me max {{ $max }} stores ban sakte hain.</div>
            @else
                <form method="POST" action="{{ route('stores.store') }}">
                    @csrf

                    <div class="field">
                        <label class="label" for="name">Store ka naam *</label>
                        <input class="input" id="name" name="name" type="text" maxlength="150"
                            value="{{ old('name') }}" required placeholder="e.g. Ahmedabad Shop">
                        @error('name')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="copy_from">Products</label>
                        <select class="select" id="copy_from" name="copy_from">
                            <option value="">Khali store (products baad me jodunga)</option>
                            @foreach ($stores as $s)
                                <option value="{{ $s->id }}"
                                    {{ (string) old('copy_from') === (string) $s->id ? 'selected' : '' }}>
                                    Copy karo: {{ $s->name }} ({{ $s->products_count }} products)
                                </option>
                            @endforeach
                        </select>
                        <div style="color:var(--c-muted);font-size:12px;margin-top:4px;">
                            Copy me naam, price, GST, photo aate hain. Stock 0 rehta hai aur har product ka naya barcode
                            banta hai.
                        </div>
                    </div>

                    <button type="submit" class="btn">Store banao</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
