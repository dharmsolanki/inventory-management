<x-app-layout>
    <x-slot name="header">Admin: {{ $user->name }}</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div style="max-width:820px;display:grid;gap:16px;">

        <div class="card">
            <div class="card-body" style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:18px;font-weight:700;">{{ $user->name }}</div>
                    <div style="color:var(--c-muted);">{{ $user->email }}</div>
                    <div style="color:var(--c-muted);font-size:12px;">Register: {{ $user->created_at->format('d M Y, h:i A') }}</div>
                </div>
                <div style="text-align:right;">
                    <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-warn' }}">
                        {{ $user->is_active ? 'Active' : 'Pending' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Account</div>
            <div class="card-body">
                @if ($user->is_active)
                    <form method="POST" action="{{ route('admin.users.deactivate', $user) }}"
                          onsubmit="return confirm('Is user ko deactivate karna hai? Wo agle click par rok diya jayega.');">
                        @csrf
                        <button type="submit" class="btn btn-danger">Deactivate</button>
                    </form>
                    <div style="color:var(--c-muted);font-size:12px;margin-top:8px;">
                        Deactivate karne par user ka data surakshit rehta hai, bas wo login ke baad aage nahi ja sakta.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                        @csrf
                        <button type="submit" class="btn">Activate</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head">Business</div>
            <div class="card-body">
                @if ($user->businessProfile)
                    <div><strong>{{ $user->businessProfile->name }}</strong></div>
                    <div style="color:var(--c-muted);">
                        {{ collect([$user->businessProfile->phone, $user->businessProfile->city, $user->businessProfile->state])->filter()->implode(' · ') ?: '-' }}
                    </div>
                    <div style="color:var(--c-muted);font-size:12px;margin-top:4px;">
                        GST: {{ $user->businessProfile->gst_registered ? 'Registered (' . $user->businessProfile->gstin . ')' : 'Registered nahi' }}
                    </div>
                @else
                    <div style="color:var(--c-muted);">Abhi Business Profile nahi bhari.</div>
                @endif
            </div>
        </div>

        <div class="stats" style="margin-bottom:0;">
            <div class="card card-body"><div class="stat-label">Products</div><div class="stat-value">{{ $user->products_count }}</div></div>
            <div class="card card-body"><div class="stat-label">Customers</div><div class="stat-value">{{ $user->customers_count }}</div></div>
            <div class="card card-body"><div class="stat-label">Bills</div><div class="stat-value">{{ $user->bills_count }}</div></div>
            <div class="card card-body"><div class="stat-label">Purchases</div><div class="stat-value">{{ $user->purchases_count }}</div></div>
            <div class="card card-body">
                <div class="stat-label">Kul sale</div>
                <div class="stat-value">₹{{ number_format((float) ($user->sales_total ?? 0), 2) }}</div>
                <div style="color:var(--c-muted);font-size:12px;">
                    Aakhri bill: {{ $user->last_bill_at ? \Carbon\Carbon::parse($user->last_bill_at)->format('d M Y') : '-' }}
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Note (sirf admin ko dikhta hai)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <textarea class="textarea" id="admin_note" name="admin_note" rows="3" maxlength="500"
                                  placeholder="e.g. Fees mil gayi, 19 Dec">{{ old('admin_note', $user->admin_note) }}</textarea>
                        @error('admin_note') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn">Save note</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light">Back</a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>