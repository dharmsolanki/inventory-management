<x-app-layout>
    <x-slot name="header">Reports
        @if (Auth::user()->currentStoreName())
            · {{ Auth::user()->currentStoreName() }}
        @endif
    </x-slot>

    <div style="color:var(--c-muted);margin-bottom:10px;">
        Store: <strong style="color:var(--c-text);">{{ Auth::user()->currentStoreName() }}</strong>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.index') }}"
                style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="from">From</label>
                    <input class="input" id="from" type="date" name="from" value="{{ $from }}">
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="label" for="to">To</label>
                    <input class="input" id="to" type="date" name="to" value="{{ $to }}">
                </div>
                <button type="submit" class="btn">Show report</button>
                <a href="{{ route('day-bill.show') }}" target="_blank" class="btn btn-light">Aaj ka din ka bill</a>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    @foreach ($presets as $label => [$pf, $pt])
                        <a class="btn btn-light btn-sm"
                            href="{{ route('reports.index', ['from' => $pf, 'to' => $pt]) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </form>
            @if ($errors->any())
                <div class="error" style="margin-top:8px;">{{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    <div class="stats">
        <div class="card card-body">
            <div class="stat-label">Sale (bill total)</div>
            <div class="stat-value">₹{{ number_format($summary['sale'], 2) }}</div>
            <div style="color:var(--c-muted);font-size:12px;">{{ $summary['bills'] }}
                {{ $summary['bills'] === 1 ? 'bill' : 'bills' }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Discount diya</div>
            <div class="stat-value">₹{{ number_format($summary['discount'], 2) }}</div>
        </div>
        <div class="card card-body">
            <div class="stat-label">Purchase</div>
            <div class="stat-value">₹{{ number_format($summary['purchase'], 2) }}</div>
            <div style="color:var(--c-muted);font-size:12px;">{{ $summary['purchases'] }}
                {{ $summary['purchases'] === 1 ? 'entry' : 'entries' }}</div>
        </div>
    </div>

    @if ($summary['tax'] > 0)
        <div class="card" style="margin-bottom:16px;max-width:420px;">
            <div class="card-head">GST (bills par liya hua)</div>
            <div class="card-body">
                <div class="sum-row"><span>Taxable amount (GST ke
                        bina)</span><span>₹{{ number_format($summary['taxable'], 2) }}</span></div>
                @if ($summary['cgst'] > 0 || $summary['sgst'] > 0)
                    <div class="sum-row"><span>CGST</span><span>₹{{ number_format($summary['cgst'], 2) }}</span></div>
                    <div class="sum-row"><span>SGST</span><span>₹{{ number_format($summary['sgst'], 2) }}</span></div>
                @endif
                @if ($summary['igst'] > 0)
                    <div class="sum-row"><span>IGST</span><span>₹{{ number_format($summary['igst'], 2) }}</span></div>
                @endif
                <div class="sum-row sum-total"><span>Total
                        GST</span><span>₹{{ number_format($summary['tax'], 2) }}</span></div>
                <div style="color:var(--c-muted);font-size:12px;margin-top:8px;">
                    Cancelled bills shamil nahi hain. Purchase par diya GST yahan nahi ginta.
                </div>
            </div>
        </div>
    @endif

    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">Product wise</div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">Sold qty</th>
                        <th class="num">Sold ₹</th>
                        <th class="num">Purchased qty</th>
                        <th class="num">Purchased ₹</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>
                                <div>{{ $r['name'] }}</div>
                                @if ($r['variant'])
                                    <div style="color:var(--c-muted);font-size:12px;">{{ $r['variant'] }}</div>
                                @endif
                            </td>
                            <td class="num">
                                {{ $r['sold_qty'] > 0 ? (float) $r['sold_qty'] . ' ' . $r['unit'] : '-' }}</td>
                            <td class="num">{{ $r['sold_amt'] > 0 ? '₹' . number_format($r['sold_amt'], 2) : '-' }}
                            </td>
                            <td class="num">{{ $r['buy_qty'] > 0 ? (float) $r['buy_qty'] . ' ' . $r['unit'] : '-' }}
                            </td>
                            <td class="num">{{ $r['buy_amt'] > 0 ? '₹' . number_format($r['buy_amt'], 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--c-muted);padding:28px;">
                                Is date range me koi sale ya purchase nahi hui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:10px 14px;color:var(--c-muted);font-size:12px;">
            Sold ₹ = GST ke bina (discount ke baad). Cancelled bills shamil nahi hain.
        </div>
    </div>

    <div class="card">
        <div class="card-head">Day wise</div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="num">Bills</th>
                        <th class="num">Sale (bill total)</th>
                        <th class="num">Purchase</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($days as $d)
                        <tr>
                            <td>{{ $d['date']->format('d M Y, D') }}</td>
                            <td class="num">{{ $d['bills'] ?: '-' }}</td>
                            <td class="num">{{ $d['sale'] > 0 ? '₹' . number_format($d['sale'], 2) : '-' }}</td>
                            <td class="num">{{ $d['purchase'] > 0 ? '₹' . number_format($d['purchase'], 2) : '-' }}
                            </td>
                            <td style="text-align:right;">
                                <a href="{{ route('day-bill.show', ['date' => $d['date']->toDateString()]) }}"
                                    target="_blank" class="btn btn-light btn-sm">Din ka bill</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--c-muted);padding:28px;">
                                Is date range me koi entry nahi hai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
