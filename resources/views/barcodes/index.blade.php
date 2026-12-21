<x-app-layout>
    <x-slot name="header">Generate Barcode</x-slot>

    <div class="page-head">
        <form method="GET" action="{{ route('barcodes.index') }}" style="display:flex;gap:8px;flex:1;max-width:420px;">
            <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Search name, variant or barcode">
            <button type="submit" class="btn btn-light">Search</button>
            @if ($q !== '')
                <a href="{{ route('barcodes.index') }}" class="btn btn-light">Clear</a>
            @endif
        </form>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <div id="pick-error" class="alert alert-danger" style="display:none;">
        Kam se kam ek product select karo.
    </div>

    <form id="print-form" method="POST" action="{{ route('barcodes.print') }}" target="_blank">
        @csrf

        <div class="card" style="margin-bottom:16px;">
            <div class="card-body" style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-end;">
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="size">Label size</label>
                    <select class="select" id="size" name="size" style="min-width:240px;">
                        {{-- <option value="thermal">Thermal 50 x 25 mm (label printer)</option> --}}
                        <option value="a4">A4 sheet, 3 columns</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="title">Label ke upar</label>
                    <select class="select" id="title" name="title" style="min-width:180px;">
                        <option value="name">Product naam</option>
                        <option value="variant">Variant label</option>
                    </select>
                </div>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;padding-bottom:8px;">
                    <input type="checkbox" name="show_price" value="1" checked> Label par price dikhao
                </label>
                <button type="submit" class="btn">Print labels</button>
            </div>
            <div style="padding:0 18px 14px;color:var(--c-muted);font-size:12px;">
                "Variant label" chuna aur kisi product me label nahi hai to uska naam aayega.
            </div>
        </div>

        <div class="card">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:40px;"><input type="checkbox" id="check-all" aria-label="Select all"></th>
                            <th>Product</th>
                            <th>Barcode</th>
                            <th class="num">Stock</th>
                            <th style="width:110px;">Copies</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td><input type="checkbox" class="row-check" name="ids[]" value="{{ $p->id }}"></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <x-thumb :src="$p->image_url" :name="$p->name" :size="36" />
                                    <div>
                                        <div>{{ $p->name }}</div>
                                        @if ($p->variant_label)
                                            <div style="color:var(--c-muted);font-size:12px;">{{ $p->variant_label }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td style="font-family:monospace;">{{ $p->barcode }}</td>
                            <td class="num">{{ (float) $p->stock_qty }} {{ $p->unit }}</td>
                            <td>
                                <input class="input" type="number" name="copies[{{ $p->id }}]"
                                       value="1" min="1" max="200" style="padding:5px 8px;">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--c-muted);padding:28px;">
                                {{ $q !== '' ? 'Koi product nahi mila.' : 'Pehle product add karo.' }}
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div style="margin-top:10px;color:var(--c-muted);font-size:12px;">
            Ek baar me max 100 products dikhte hain (search use karo) aur max 500 labels print hote hain.
        </div>
    </form>

    <script>
        document.getElementById('check-all')?.addEventListener('change', function () {
            document.querySelectorAll('.row-check').forEach(function (c) { c.checked = this.checked; }, this);
        });

        document.getElementById('print-form').addEventListener('submit', function (e) {
            var box = document.getElementById('pick-error');
            if (!document.querySelector('.row-check:checked')) {
                e.preventDefault();
                box.style.display = 'block';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                box.style.display = 'none';
            }
        });
    </script>
</x-app-layout>