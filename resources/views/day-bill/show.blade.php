<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Din ka bill {{ $date }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
            background: #fff;
            font-size: 13px;
        }

        .toolbar {
            padding: 10px 14px;
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .toolbar input,
        .toolbar select {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            background: #fff;
        }

        .toolbar button,
        .toolbar a {
            padding: 7px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            color: #0f172a;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
        }

        .toolbar .primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
        }

        .toolbar small {
            color: #475569;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .r {
            text-align: right;
        }

        .muted {
            color: #475569;
        }

        .sec {
            margin: 16px 0 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .sum td {
            padding: 4px 0;
        }

        .sum .grand td {
            border-top: 2px solid #000;
            font-weight: 700;
            font-size: 15px;
            padding-top: 6px;
        }

        .grid th {
            background: #f1f5f9;
            border: 1px solid #94a3b8;
            padding: 5px 6px;
            font-size: 12px;
            text-align: left;
        }

        .grid td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
        }

        .grid th.r,
        .grid td.r {
            text-align: right;
        }

        .grid tfoot td {
            font-weight: 700;
            background: #f8fafc;
        }

        .bill {
            page-break-after: always;
        }

        .bill:last-of-type {
            page-break-after: auto;
        }

        @if ($format === 'thermal')
            @page {
                size: 80mm auto;
                margin: 2mm;
            }

            .doc {
                width: 72mm;
                margin: 0 auto;
                padding: 6px 0;
                font-size: 11px;
            }

            .head {
                text-align: center;
                border-bottom: 1px dashed #000;
                padding-bottom: 6px;
            }

            .biz {
                font-size: 14px;
                font-weight: 700;
            }

            .title {
                font-weight: 700;
                margin-top: 4px;
                font-size: 13px;
            }

            .meta {
                margin: 6px 0;
            }

            .grid th,
            .grid td {
                padding: 3px 4px;
                font-size: 11px;
            }

            .c-no {
                display: none;
            }
        @else
            @page {
                size: A4;
                margin: 12mm;
            }

            .doc {
                max-width: 190mm;
                margin: 0 auto;
                padding: 16px;
            }

            .head {
                display: flex;
                justify-content: space-between;
                gap: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
            }

            .biz {
                font-size: 20px;
                font-weight: 700;
            }

            .title {
                font-size: 18px;
                font-weight: 700;
                text-align: right;
            }

            .meta {
                display: flex;
                justify-content: space-between;
                gap: 16px;
                margin: 12px 0;
            }
        @endif

        @media print {
            .toolbar {
                display: none;
            }
        }
    </style>
</head>

<body>
    @php
        $money = fn($v) => number_format((float) $v, 2);
        $name = $profile?->name ?? ($storeName ?? 'Business');
        $addr = collect([$profile?->address, $profile?->city, $profile?->state, $profile?->pincode])
            ->filter()
            ->implode(', ');
        $dateLabel = \Carbon\Carbon::parse($date)->format('d M Y');
        $payNames = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'];
    @endphp

    <div class="toolbar">
        <form method="GET" action="{{ route('day-bill.show') }}"
            style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0;">
            <input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}">
            <select name="mode">
                <option value="all" {{ $mode === 'all' ? 'selected' : '' }}>Sab (ek bill)</option>
                <option value="offline" {{ $mode === 'offline' ? 'selected' : '' }}>Sirf offline (Cash)</option>
                <option value="online" {{ $mode === 'online' ? 'selected' : '' }}>Sirf online (UPI + Card)</option>
                <option value="split" {{ $mode === 'split' ? 'selected' : '' }}>Alag alag (2 bill)</option>
            </select>
            <select name="format">
                <option value="a4" {{ $format === 'a4' ? 'selected' : '' }}>A4</option>
                <option value="thermal" {{ $format === 'thermal' ? 'selected' : '' }}>Thermal 80mm</option>
            </select>
            <button type="submit">Dikhao</button>
        </form>
        <button type="button" class="primary" onclick="window.print()">Print</button>
        @if (!Auth::user()->isStaff())
            <a href="{{ route('reports.index') }}">Reports</a>
        @endif
        <small>Offline = Cash, Online = UPI + Card. Cancelled bills shamil nahi ({{ $cancelled }}
            cancelled).</small>
        @if ($errors->any())
            <small style="color:#b91c1c;">{{ $errors->first() }}</small>
        @endif
    </div>

    @foreach ($bills as $b)
        @php
            $itemsTotal = (float) $b['items']->sum('amount');
            $offCount = $b['payments']['cash']['count'] ?? 0;
            $offTotal = $b['payments']['cash']['total'] ?? 0;
            $onCount = ($b['payments']['upi']['count'] ?? 0) + ($b['payments']['card']['count'] ?? 0);
            $onTotal = ($b['payments']['upi']['total'] ?? 0) + ($b['payments']['card']['total'] ?? 0);
        @endphp

        <div class="doc bill">
            <div class="head">
                <div>
                    <div class="biz">{{ $name }}</div>
                    @if ($addr)
                        <div>{{ $addr }}</div>
                    @endif
                    @if ($profile?->phone)
                        <div>Phone: {{ $profile->phone }}</div>
                    @endif
                    @if ($profile?->gst_registered && $profile?->gstin)
                        <div><b>GSTIN: {{ $profile->gstin }}</b></div>
                    @endif
                </div>
                <div class="title">{{ $b['title'] }}</div>
            </div>

            <div class="meta">
                <div>Tareekh: <b>{{ $dateLabel }}</b></div>
                <div>
                    Bills: <b>{{ $b['count'] }}</b>
                    @if ($b['first'])
                        ({{ $b['first'] }} se {{ $b['last'] }})
                    @endif
                </div>
            </div>

            @if ($b['count'] === 0)
                <p class="muted">Is din is tarah ka koi bill nahi hai.</p>
            @else
                <table class="sum">
                    <tr>
                        <td>Kul bills</td>
                        <td class="r">{{ $b['count'] }}</td>
                    </tr>
                    @if ($b['discount'] > 0)
                        <tr>
                            <td>Total discount</td>
                            <td class="r">-₹{{ $money($b['discount']) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td>{{ $b['tax'] > 0 ? 'Taxable amount (GST ke bina)' : 'Sale (discount ke baad)' }}</td>
                        <td class="r">₹{{ $money($b['taxable']) }}</td>
                    </tr>
                    @if ($b['cgst'] > 0 || $b['sgst'] > 0)
                        <tr>
                            <td>CGST</td>
                            <td class="r">₹{{ $money($b['cgst']) }}</td>
                        </tr>
                        <tr>
                            <td>SGST</td>
                            <td class="r">₹{{ $money($b['sgst']) }}</td>
                        </tr>
                    @endif
                    @if ($b['igst'] > 0)
                        <tr>
                            <td>IGST</td>
                            <td class="r">₹{{ $money($b['igst']) }}</td>
                        </tr>
                    @endif
                    @if (abs($b['round']) > 0.004)
                        <tr>
                            <td>Round off</td>
                            <td class="r">{{ $money($b['round']) }}</td>
                        </tr>
                    @endif
                    <tr class="grand">
                        <td>Kul sale</td>
                        <td class="r">₹{{ $money($b['total']) }}</td>
                    </tr>
                </table>

                @if ($b['showSplit'])
                    <div class="sec">Payment ke hisaab se</div>
                    <table class="grid">
                        <thead>
                            <tr>
                                <th>Tarika</th>
                                <th class="r">Bills</th>
                                <th class="r">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($b['payments'] as $m => $p)
                                <tr>
                                    <td>{{ $payNames[$m] ?? strtoupper($m) }}</td>
                                    <td class="r">{{ $p['count'] }}</td>
                                    <td class="r">₹{{ $money($p['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>Offline (Cash)</td>
                                <td class="r">{{ $offCount }}</td>
                                <td class="r">₹{{ $money($offTotal) }}</td>
                            </tr>
                            <tr>
                                <td>Online (UPI + Card)</td>
                                <td class="r">{{ $onCount }}</td>
                                <td class="r">₹{{ $money($onTotal) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif

                <div class="sec">Product ke hisaab se</div>
                <table class="grid">
                    <thead>
                        <tr>
                            <th class="c-no" style="width:28px;">#</th>
                            <th>Product</th>
                            <th class="r">Qty</th>
                            <th class="r">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($b['items'] as $i => $it)
                            <tr>
                                <td class="c-no">{{ $i + 1 }}</td>
                                <td>{{ $it->name }}</td>
                                <td class="r">{{ (float) $it->qty }} {{ $it->unit }}</td>
                                <td class="r">{{ $money($it->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="c-no"></td>
                            <td colspan="2">Products ka total</td>
                            <td class="r">{{ $money($itemsTotal) }}</td>
                        </tr>
                        @if (abs($b['round']) > 0.004)
                            <tr>
                                <td class="c-no"></td>
                                <td colspan="2">Round off</td>
                                <td class="r">{{ $money($b['round']) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="c-no"></td>
                            <td colspan="2">Kul sale</td>
                            <td class="r">₹{{ $money($b['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @endif
        </div>
    @endforeach

</body>

</html>
