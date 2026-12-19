<x-app-layout>
    <x-slot name="header">Business Profile</x-slot>

    @if (session('status') === 'saved')
        <div class="alert alert-success">Business profile saved.</div>
    @endif

    <form method="POST" action="{{ route('business-profile.update') }}" enctype="multipart/form-data"
          style="max-width:820px;">
        @csrf
        @method('PUT')

        <div class="card" style="margin-bottom:16px;">
            <div class="card-head">Business details</div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label class="label" for="name">Business name *</label>
                        <input class="input" id="name" name="name" type="text"
                               value="{{ old('name', $profile->name) }}" required>
                        @error('name') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="owner_name">Owner name</label>
                        <input class="input" id="owner_name" name="owner_name" type="text"
                               value="{{ old('owner_name', $profile->owner_name) }}">
                        @error('owner_name') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="phone">Phone</label>
                        <input class="input" id="phone" name="phone" type="text"
                               value="{{ old('phone', $profile->phone) }}">
                        @error('phone') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="email">Email</label>
                        <input class="input" id="email" name="email" type="email"
                               value="{{ old('email', $profile->email) }}">
                        @error('email') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="address">Address</label>
                    <textarea class="textarea" id="address" name="address" rows="2">{{ old('address', $profile->address) }}</textarea>
                    @error('address') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="label" for="city">City</label>
                        <input class="input" id="city" name="city" type="text"
                               value="{{ old('city', $profile->city) }}">
                        @error('city') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="state">State</label>
                        <select class="select" id="state" name="state">
                            <option value="">-- Select --</option>
                            @foreach (\App\Support\IndianStates::LIST as $s)
                                <option value="{{ $s }}" {{ old('state', $profile->state) === $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('state') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="pincode">Pincode</label>
                        <input class="input" id="pincode" name="pincode" type="text"
                               value="{{ old('pincode', $profile->pincode) }}">
                        @error('pincode') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:16px;">
            <div class="card-head">Logo</div>
            <div class="card-body">
                @if ($profile->logo_path)
                    <div style="margin-bottom:12px;">
                        <img src="{{ asset('storage/' . $profile->logo_path) }}" alt="Logo"
                             style="max-height:80px;max-width:240px;border:1px solid var(--c-border);border-radius:6px;padding:4px;background:#fff;">
                    </div>
                    <label style="display:flex;align-items:center;gap:6px;margin-bottom:12px;cursor:pointer;">
                        <input type="checkbox" name="remove_logo" value="1"> Remove current logo
                    </label>
                @endif
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="logo">Upload logo (jpg, png, webp, max 1 MB)</label>
                    <input class="input" id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp">
                    @error('logo') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

                <div class="card" style="margin-bottom:16px;"
             x-data="{ gst: {{ old('gst_registered', $profile->gst_registered) ? 'true' : 'false' }} }">
            <div class="card-head">GST (optional)</div>
            <div class="card-body">
                <div class="field">
                    <input type="hidden" name="gst_registered" value="0">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" name="gst_registered" value="1" x-model="gst"> My business is GST registered
                    </label>
                </div>
                <div class="field" x-show="gst" x-cloak style="max-width:320px;margin-bottom:0;">
                    <label class="label" for="gstin">GSTIN *</label>
                    <input class="input" id="gstin" name="gstin" type="text" maxlength="15"
                           style="text-transform:uppercase;"
                           value="{{ old('gstin', $profile->gstin) }}" placeholder="24ABCDE1234F1Z5">
                    @error('gstin') <div class="error">{{ $message }}</div> @enderror
                    <div style="color:var(--c-muted);font-size:12px;margin-top:4px;">GST registered ho to State bhi bharna zaroori hai.</div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:16px;">
            <div class="card-head">Invoice settings</div>
            <div class="card-body">
                <div class="field" style="max-width:240px;">
                    <label class="label" for="invoice_prefix">Invoice prefix *</label>
                    <input class="input" id="invoice_prefix" name="invoice_prefix" type="text"
                           value="{{ old('invoice_prefix', $profile->invoice_prefix) }}" required>
                    @error('invoice_prefix') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="invoice_footer">Invoice footer note</label>
                    <textarea class="textarea" id="invoice_footer" name="invoice_footer" rows="2"
                              placeholder="e.g. Thank you for shopping with us.">{{ old('invoice_footer', $profile->invoice_footer) }}</textarea>
                    @error('invoice_footer') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <button type="submit" class="btn">Save profile</button>
    </form>
</x-app-layout>