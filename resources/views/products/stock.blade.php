<x-app-layout>
    <x-slot name="header">Stock</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div style="max-width:820px;display:grid;gap:16px;">

        <div class="card">
            <div class="card-body" style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:18px;font-weight:700;">{{ $product->name }}</div>
                    <div style="color:var(--c-muted);font-family:monospace;">{{ $product->barcode }}</div>
                </div>
                <div style="text-align:right;">
                    <div class="stat-label">Current stock</div>
                    <div class="stat-value">{{ (float) $product->stock_qty }} <span style="font-size:14px;font-weight:500;">{{ $product->unit }}</span></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">New stock received</div>
            <div class="card-body">
                <form method="POST" action="{{ route('products.stock.store', $product) }}">
                    @csrf
                    <div class="field" style="max-width:260px;">
                        <label class="label" for="qty">Quantity aaya ({{ $product->unit }}) *</label>
                        <input class="input" id="qty" name="qty" type="number" step="0.001" min="0.001"
                               value="{{ old('qty') }}" required>
                        @error('qty') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="note">Note (optional)</label>
                        <input class="input" id="note" name="note" type="text" maxlength="255"
                               value="{{ old('note') }}" placeholder="e.g. Supplier name / bill no.">
                        @error('note') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div style="color:var(--c-muted);font-size:12px;margin-bottom:14px;">
                        Total nahi, sirf naya aaya hua qty daalo. Stock apne aap jud jayega.
                        Rate ke saath entry karni ho to <a href="{{ route('purchases.create') }}">Purchases</a> use karo.
                    </div>
                    <button type="submit" class="btn">Add stock</button>
                    <a href="{{ route('products.index') }}" class="btn btn-light">Back</a>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Adjust stock (kharaabi / ginti galat)</div>
            <div class="card-body"
                 x-data="{
                     mode: '{{ old('mode', 'decrease') }}',
                     cur: {{ (float) $product->stock_qty }},
                     qty: '{{ old('qty') }}',
                     after() {
                         const q = Number(this.qty);
                         if (this.qty === '' || isNaN(q)) return '-';
                         const r = this.mode === 'set' ? q : (this.mode === 'increase' ? this.cur + q : this.cur - q);
                         return Math.round(r * 1000) / 1000;
                     }
                 }">
                <form method="POST" action="{{ route('products.stock.adjust', $product) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label class="label" for="mode">Kya karna hai *</label>
                            <select class="select" id="mode" name="mode" x-model="mode">
                                <option value="decrease">Stock kam karo</option>
                                <option value="increase">Stock badhao</option>
                                <option value="set">Ginti ke baad sahi stock set karo</option>
                            </select>
                            @error('mode') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label class="label" for="adj_qty">
                                <span x-show="mode !== 'set'">Kitna ({{ $product->unit }}) *</span>
                                <span x-show="mode === 'set'" x-cloak>Sahi stock ({{ $product->unit }}) *</span>
                            </label>
                            <input class="input" id="adj_qty" name="qty" type="number" step="0.001" min="0"
                                   x-model="qty" required>
                            @error('qty') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label class="label" for="reason">Reason *</label>
                            <select class="select" id="reason" name="reason" required>
                                <option value="">-- Select --</option>
                                @foreach ($reasons as $key => $label)
                                    <option value="{{ $key }}" {{ old('reason') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('reason') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="adj_note">Note (optional)</label>
                        <input class="input" id="adj_note" name="note" type="text" maxlength="200"
                               value="{{ old('note') }}">
                        @error('note') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div style="margin-bottom:14px;font-weight:600;">
                        Stock: {{ (float) $product->stock_qty }} → <span x-text="after()"></span> {{ $product->unit }}
                    </div>

                    <button type="submit" class="btn btn-danger">Adjust stock</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Recent stock history</div>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th class="num">Qty</th>
                            <th class="num">Balance</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td>{{ $m->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                @if ($m->type === 'sale')
                                    <span class="badge badge-danger">Sale</span>
                                @elseif ($m->type === 'adjust')
                                    <span class="badge badge-warn">Adjust</span>
                                @elseif ($m->type === 'opening')
                                    <span class="badge">Opening</span>
                                @elseif ($m->type === 'return')
                                    <span class="badge badge-success">Return</span>
                                @else
                                    <span class="badge badge-success">Stock in</span>
                                @endif
                            </td>
                            <td class="num">{{ $m->qty > 0 ? '+' : '' }}{{ (float) $m->qty }}</td>
                            <td class="num">{{ (float) $m->balance_after }}</td>
                            <td>{{ $m->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--c-muted);padding:22px;">Abhi koi history nahi.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>