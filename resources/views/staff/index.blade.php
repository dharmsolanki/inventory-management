<x-app-layout>
    <x-slot name="header">Staff</x-slot>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @error('name')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div style="margin-bottom:10px;color:var(--c-muted);">
        Active staff: {{ $staff->where('is_active', true)->count() }} / {{ $max }}
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Store</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $s)
                        <tr>
                            <td>
                                <div>{{ $s->name }}</div>
                                <div style="color:var(--c-muted);font-size:12px;font-weight:400;">{{ $s->email }}
                                </div>
                            </td>
                            <td>{{ $storeNames[$s->store_id] ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $s->is_active ? 'badge-success' : 'badge' }}">
                                    {{ $s->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if ($s->is_active && (!in_array($s->id, $allowedIds) || !$stores->contains('id', $s->store_id)))
                                    <span class="badge badge-warn">Plan limit: login band</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <form method="POST" action="{{ route('staff.toggle', $s) }}" style="display:inline;"
                                    onsubmit="return confirm('{{ $s->is_active ? 'Is staff ko deactivate karna hai?' : 'Is staff ko activate karna hai?' }}');">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-sm {{ $s->is_active ? 'btn-danger' : 'btn-light' }}">
                                        {{ $s->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;color:var(--c-muted);padding:28px;">
                                Abhi koi staff nahi hai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="max-width:560px;">
        <div class="card-head">Naya staff</div>
        <div class="card-body">
            @if ($staff->where('is_active', true)->count() >= $max)
                <div style="color:var(--c-muted);">Plan me {{ $max }} active staff allowed hain. Naya banane
                    ke liye kisi ko deactivate karo.</div>
            @else
                <form method="POST" action="{{ route('staff.store') }}" autocomplete="off">
                    @csrf

                    <div class="field">
                        <label class="label" for="name">Naam *</label>
                        <input class="input" id="name" name="name" type="text" maxlength="255"
                            value="{{ old('name') }}" required>
                        @error('name')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="email">Email (login ke liye) *</label>
                        <input class="input" id="email" name="email" type="email" maxlength="255"
                            value="{{ old('email') }}" required autocomplete="off">
                        @error('email')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="password">Password *</label>
                        <input class="input" id="password" name="password" type="text" minlength="8"
                            maxlength="100" required autocomplete="new-password">
                        <div style="color:var(--c-muted);font-size:12px;margin-top:4px;">
                            Kam se kam 8 character. Ye staff ko bata do, wo baad me apna password badal sakta hai.
                        </div>
                        @error('password')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="store_id">Kaun se store ka staff *</label>
                        <select class="select" id="store_id" name="store_id" required>
                            @foreach ($stores as $st)
                                <option value="{{ $st->id }}"
                                    {{ (string) old('store_id') === (string) $st->id ? 'selected' : '' }}>
                                    {{ $st->name }}</option>
                            @endforeach
                        </select>
                        @error('store_id')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn">Staff banao</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
