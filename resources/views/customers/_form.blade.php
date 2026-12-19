<div class="card" style="margin-bottom:16px;">
    <div class="card-head">Customer details</div>
    <div class="card-body">
        <div class="form-grid">
            <div class="field">
                <label class="label" for="name">Name *</label>
                <input class="input" id="name" name="name" type="text"
                       value="{{ old('name', $customer->name) }}" required autofocus>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="phone">Phone</label>
                <input class="input" id="phone" name="phone" type="text"
                       value="{{ old('phone', $customer->phone) }}">
                @error('phone') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email"
                       value="{{ old('email', $customer->email) }}">
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label class="label" for="address">Address</label>
            <textarea class="textarea" id="address" name="address" rows="2">{{ old('address', $customer->address) }}</textarea>
            @error('address') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="field">
                <label class="label" for="city">City</label>
                <input class="input" id="city" name="city" type="text"
                       value="{{ old('city', $customer->city) }}">
                @error('city') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="state">State</label>
                <select class="select" id="state" name="state">
                    <option value="">-- Select --</option>
                    @foreach (\App\Support\IndianStates::LIST as $s)
                        <option value="{{ $s }}" {{ old('state', $customer->state) === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
                @error('state') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="label" for="pincode">Pincode</label>
                <input class="input" id="pincode" name="pincode" type="text" maxlength="6"
                       value="{{ old('pincode', $customer->pincode) }}">
                @error('pincode') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        @if ($gstRegistered)
            <div class="field" style="max-width:320px;margin-bottom:0;">
                <label class="label" for="gstin">Customer GSTIN (optional)</label>
                <input class="input" id="gstin" name="gstin" type="text" maxlength="15"
                       style="text-transform:uppercase;"
                       value="{{ old('gstin', $customer->gstin) }}" placeholder="24ABCDE1234F1Z5">
                @error('gstin') <div class="error">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>
</div>