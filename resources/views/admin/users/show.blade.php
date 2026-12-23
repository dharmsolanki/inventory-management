<x-app-layout>
    <x-slot name="header">Admin: {{ $user->name }}</x-slot>

    @php
        $has     = $user->hasAccess();
        $expired = $user->isExpired();
    @endphp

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
                    <span class="badge {{ $has ? 'badge-success' : ($expired ? 'badge-danger' : 'badge-warn') }}">
                        {{ $has ? 'Active' : ($expired ? 'Expired' : 'Pending') }}
                    </span>
                    <div style="margin-top:6px;color:var(--c-muted);">
                        Plan: <strong>{{ $user->planName() }}</strong><br>
                        Valid till:
                        <strong>{{ $user->valid_till ? $user->valid_till->format('d M Y') : ($user->is_active ? 'No expiry' : '-') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">Plan chalu / Renew karo</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.users.activate', $user) }}"
                      style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                    @csrf
                    <div class="field" style="margin-bottom:0;">
                        <label class="label" for="plan">Plan</label>
                        <select class="select" id="plan" name="plan" style="min-width:150px;">
                            @foreach (config('plans') as $key => $p)
                                <option value="{{ $key }}" {{ $user->planKey() === $key ? 'selected' : '' }}>
                                    {{ $p['name'] }} ({{ $p['stores'] }} store, {{ $p['staff'] }} staff)
                                </option>
                            @endforeach
                        </select>
                        @error('plan') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field" style="margin-bottom:0;">
                        <label class="label" for="period">Kitne time ke liye</label>
                        <select class="select" id="period" name="period" style="min-width:160px;">
                            <option value="trial">7 din trial</option>
                            <option value="1m">1 mahina</option>
                            <option value="3m">3 mahine</option>
                            <option value="6m">6 mahine</option>
                            <option value="1y">1 saal</option>
                            <option value="3y">3 saal</option>
                            <option value="5y">5 saal</option>
                        </select>
                        @error('period') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn">{{ $user->is_active ? 'Renew / Badlo' : 'Activate' }}</button>
                </form>
                <div style="color:var(--c-muted);font-size:12px;margin-top:8px;">
                    Plan abhi chal raha ho to naya time bachi hui date ke upar jud jata hai, warna aaj se.
                </div>

                @if ($user->is_active)
                    <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" style="margin-top:14px;"
                          onsubmit="return confirm('Is user ko deactivate karna hai? Wo agle click par rok diya jayega.');">
                        @csrf
                        <button type="submit" class="btn btn-danger">Deactivate</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head">Stores ({{ $user->stores->count() }})</div>
            <div class="card-body">
                @forelse ($user->stores as $s)
                    @php $bp = $s->businessProfile; @endphp
                    <div style="padding:8px 0;{{ ! $loop->last ? 'border-bottom:1px solid var(--c-border);' : '' }}">
                        <strong>{{ $bp?->name ?? $s->name }}</strong>
                        <div style="color:var(--c-muted);">
                            {{ collect([$bp?->phone, $bp?->city, $bp?->state])->filter()->implode(' · ') ?: 'Business Profile abhi nahi bhari' }}
                        </div>
                        @if ($bp)
                            <div style="color:var(--c-muted);font-size:12px;">
                                GST: {{ $bp->gst_registered ? 'Registered (' . $bp->gstin . ')' : 'Registered nahi' }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div style="color:var(--c-muted);">Abhi koi store nahi.</div>
                @endforelse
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
                                  placeholder="e.g. Plus 1 saal, 1999 UPI se mila, 19 Dec">{{ old('admin_note', $user->admin_note) }}</textarea>
                        @error('admin_note') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn">Save note</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light">Back</a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>