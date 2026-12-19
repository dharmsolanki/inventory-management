<div class="card" style="margin-bottom:16px;">
    <div class="card-head">Product details</div>
    <div class="card-body">
        <div class="field">
            <label class="label" for="name">Name *</label>
            <input class="input" id="name" name="name" type="text"
                   value="{{ old('name', $product->name) }}" required autofocus>
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="field">
                <label class="label" for="group_name">Group (optional)</label>
                <input class="input" id="group_name" name="group_name" type="text" list="group-list"
                       value="{{ old('group_name', $product->group_name) }}" placeholder="e.g. Jhumka, T-shirt">
                <datalist id="group-list">
                    @foreach (($groups ?? []) as $g)
                        <option value="{{ $g }}">
                    @endforeach
                </datalist>
                @error('group_name') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="variant_label">Variant label (optional)</label>
                <input class="input" id="variant_label" name="variant_label" type="text"
                       value="{{ old('variant_label', $product->variant_label) }}" placeholder="e.g. Peacock, Red / M">
                @error('variant_label') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label class="label">Barcode</label>
                @if ($product->exists)
                    <div style="padding:8px 0;font-weight:600;font-family:monospace;">{{ $product->barcode }}</div>
                @else
                    <div style="padding:8px 0;color:var(--c-muted);">Save karne par auto generate hoga</div>
                @endif
            </div>
            <div class="field">
                <label class="label" for="sku">SKU</label>
                <input class="input" id="sku" name="sku" type="text"
                       value="{{ old('sku', $product->sku) }}">
                @error('sku') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="unit">Unit *</label>
                <select class="select" id="unit" name="unit" required>
                    @foreach (\App\Models\Product::UNITS as $u)
                        <option value="{{ $u }}" {{ old('unit', $product->unit) === $u ? 'selected' : '' }}>{{ $u }}</option>
                    @endforeach
                </select>
                @error('unit') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-head">Photo</div>
    <div class="card-body" x-data="{ preview: null }">
        <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
            <div>
                <template x-if="preview">
                    <img :src="preview" class="thumb" style="width:96px;height:96px;" alt="">
                </template>
                <template x-if="!preview">
                    <span>
                        <x-thumb :src="$product->image_url" :name="$product->name ?? ''" :size="96" />
                    </span>
                </template>
            </div>
            <div style="flex:1;min-width:220px;">
                <input class="input" type="file" name="image" accept=".jpg,.jpeg,.png,.webp"
                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                <div style="color:var(--c-muted);font-size:12px;margin-top:4px;">jpg, png ya webp, max 4 MB. Apne aap chhoti ho jayegi.</div>
                @error('image') <div class="error">{{ $message }}</div> @enderror

                @if ($product->image_path)
                    <label style="display:flex;align-items:center;gap:6px;margin-top:8px;cursor:pointer;">
                        <input type="checkbox" name="remove_image" value="1"> Current photo hatao
                    </label>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-head">Pricing & stock</div>
    <div class="card-body">
        <div class="form-grid">
            <div class="field">
                <label class="label" for="price">Selling price (₹, GST ke bina) *</label>
                <input class="input" id="price" name="price" type="number" step="0.01" min="0"
                       value="{{ old('price', $product->price) }}" required>
                @error('price') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="low_stock_alert">Low stock alert at</label>
                <input class="input" id="low_stock_alert" name="low_stock_alert" type="number" step="0.001" min="0"
                       value="{{ old('low_stock_alert', (float) $product->low_stock_alert) }}">
                @error('low_stock_alert') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                @if ($product->exists)
                    <label class="label">Current stock</label>
                    <div style="padding:8px 0;font-weight:600;">{{ (float) $product->stock_qty }} {{ $product->unit }}</div>
                    <div style="color:var(--c-muted);font-size:12px;">Naya maal aane par "+ Stock" use hoga.</div>
                @else
                    <label class="label" for="stock_qty">Opening stock</label>
                    <input class="input" id="stock_qty" name="stock_qty" type="number" step="0.001" min="0"
                           value="{{ old('stock_qty', 0) }}">
                    @error('stock_qty') <div class="error">{{ $message }}</div> @enderror
                @endif
            </div>
        </div>
    </div>
</div>

@if ($gstRegistered)
    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">GST</div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <label class="label" for="hsn_code">HSN code</label>
                    <input class="input" id="hsn_code" name="hsn_code" type="text" maxlength="10"
                           value="{{ old('hsn_code', $product->hsn_code) }}">
                    @error('hsn_code') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label class="label" for="gst_rate">GST rate</label>
                    <select class="select" id="gst_rate" name="gst_rate">
                        @foreach (\App\Models\Product::GST_RATES as $r)
                            <option value="{{ $r }}"
                                {{ (float) old('gst_rate', $product->gst_rate) === (float) $r ? 'selected' : '' }}>{{ $r }}%</option>
                        @endforeach
                    </select>
                    @error('gst_rate') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
            <div style="color:var(--c-muted);font-size:12px;">Billing me GST selling price ke upar add hoga.</div>
        </div>
    </div>
@endif

<div class="field">
    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
        <input type="checkbox" name="is_active" value="1"
               {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
        Active (billing me dikhega)
    </label>
</div>