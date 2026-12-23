<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->invoice_no }}</title>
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

        .toolbar a,
        .toolbar button {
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

        .toolbar .on {
            background: #e0e7ff;
            border-color: #4f46e5;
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

            .center {
                text-align: center;
            }

            .biz {
                font-size: 14px;
                font-weight: 700;
            }

            .line {
                border-top: 1px dashed #000;
                margin: 6px 0;
            }

            .row {
                display: flex;
                justify-content: space-between;
                gap: 8px;
            }

            .item {
                margin-bottom: 5px;
            }

            .big {
                font-size: 14px;
                font-weight: 700;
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
                text-align: right;
                font-size: 18px;
                font-weight: 700;
            }

            .meta {
                display: flex;
                justify-content: space-between;
                gap: 20px;
                margin: 12px 0;
            }

            .items th {
                background: #f1f5f9;
                border: 1px solid #94a3b8;
                padding: 6px;
                text-align: left;
                font-size: 12px;
            }

            .items td {
                border: 1px solid #cbd5e1;
                padding: 6px;
                vertical-align: top;
            }

            .items th.r,
            .items td.r {
                text-align: right;
            }

            .totals {
                width: 300px;
                margin-left: auto;
                margin-top: 12px;
            }

            .totals td {
                padding: 4px 0;
            }

            .totals .grand td {
                border-top: 2px solid #000;
                font-size: 16px;
                font-weight: 700;
                padding-top: 8px;
            }

            .footer {
                margin-top: 24px;
                border-top: 1px solid #cbd5e1;
                padding-top: 8px;
            }
        @endif

        .doc {
            position: relative;
        }

        .cancel-mark {
            position: absolute;
            top: 30%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-weight: 700;
            color: rgba(220, 38, 38, .35);
            border: 5px solid rgba(220, 38, 38, .35);
            padding: 4px 18px;
            pointer-events: none;
            white-space: nowrap;
            font-size: {{ $format === 'thermal' ? '26px' : '60px' }};
        }

        @media print {

            .toolbar,
            .noprint {
                display: none;
            }
        }
    </style>
</head>

<body>
    @php
        $gst = $invoice->is_gst_invoice;
        $name = $profile?->name ?? 'Business';
        $addr = collect([$profile?->address, $profile?->city, $profile?->state, $profile?->pincode])
            ->filter()
            ->implode(', ');
        $money = fn($v) => number_format((float) $v, 2);
        $hasDisc = (float) $invoice->discount_total > 0;
    @endphp

    <div class="toolbar">
        <button type="button" class="primary" onclick="window.print()">Print</button>
        <a href="{{ route('invoices.show', ['invoice' => $invoice, 'format' => 'a4']) }}"
            class="{{ $format === 'a4' ? 'on' : '' }}">A4</a>
        <a href="{{ route('invoices.show', ['invoice' => $invoice, 'format' => 'thermal']) }}"
            class="{{ $format === 'thermal' ? 'on' : '' }}">Thermal 80mm</a>
        <a href="{{ route('invoices.index') }}">All invoices</a>
        @if ($invoice->status !== 'cancelled' && !Auth::user()->isStaff())
            <form method="POST" action="{{ route('invoices.cancel', $invoice) }}"
                style="display:flex;gap:6px;margin:0;"
                onsubmit="return confirm('Ye bill cancel karna hai? Stock wapas jud jayega.');">
                @csrf
                <input type="text" name="reason" maxlength="255" placeholder="Reason (optional)"
                    style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                <button type="submit" style="color:#b91c1c;">Cancel bill</button>
            </form>
        @endif
        <small>Print dialog me Margins: Default/None, Scale: 100% rakho.</small>
    </div>

    @if (session('status'))
        <div class="noprint" style="padding:8px 14px;background:#dcfce7;color:#166534;">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="noprint" style="padding:8px 14px;background:#fee2e2;color:#991b1b;">{{ session('error') }}</div>
    @endif
    @if ($invoice->status === 'cancelled')
        <div class="noprint" style="padding:8px 14px;background:#fee2e2;color:#991b1b;">
            Cancelled: {{ $invoice->cancelled_at->format('d M Y, h:i A') }}@if ($invoice->cancel_reason)
                · {{ $invoice->cancel_reason }}
            @endif
        </div>
    @endif

    <div class="doc">
        @if ($invoice->status === 'cancelled')
            <div class="cancel-mark">CANCELLED</div>
        @endif

        @if ($format === 'thermal')

            <div class="center">
                <div class="biz">{{ $name }}</div>
                @if ($addr)
                    <div>{{ $addr }}</div>
                @endif
                @if ($profile?->phone)
                    <div>Ph: {{ $profile->phone }}</div>
                @endif
                @if ($gst && $profile?->gstin)
                    <div>GSTIN: {{ $profile->gstin }}</div>
                @endif
                <div style="margin-top:4px;font-weight:700;">{{ $gst ? 'TAX INVOICE' : 'INVOICE' }}</div>
            </div>

            <div class="line"></div>
            <div class="row"><span>No:
                    {{ $invoice->invoice_no }}</span><span>{{ $invoice->invoice_date->format('d/m/Y') }}</span></div>
            <div>Customer: {{ $invoice->customer_name ?? 'Walk-in' }}</div>
            @if ($invoice->customer_gstin)
                <div>GSTIN: {{ $invoice->customer_gstin }}</div>
            @endif
            <div class="line"></div>

            @foreach ($invoice->items as $it)
                <div class="item">
                    <div>{{ $it->name }}</div>
                    <div class="row">
                        <span>{{ (float) $it->qty }} {{ $it->unit }} x {{ $money($it->price) }}@if ($gst && $it->gst_rate > 0)
                                ({{ (float) $it->gst_rate }}%)
                            @endif
                        </span>
                        <span>{{ $money($it->line_total) }}</span>
                    </div>
                    @if ((float) $it->total_discount > 0)
                        <div class="row muted">
                            <span>Discount</span>
                            <span>-{{ $money($it->total_discount) }}</span>
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="line"></div>
            @if ($hasDisc)
                <div class="row"><span>Discount</span><span>-{{ $money($invoice->discount_total) }}</span></div>
            @endif
            <div class="row"><span>Taxable</span><span>{{ $money($invoice->taxable_total) }}</span></div>
            @if ($gst)
                @if ($invoice->is_igst)
                    <div class="row"><span>IGST</span><span>{{ $money($invoice->igst_total) }}</span></div>
                @else
                    <div class="row"><span>CGST</span><span>{{ $money($invoice->cgst_total) }}</span></div>
                    <div class="row"><span>SGST</span><span>{{ $money($invoice->sgst_total) }}</span></div>
                @endif
            @endif
            @if ((float) $invoice->round_off != 0)
                <div class="row"><span>Round off</span><span>{{ $money($invoice->round_off) }}</span></div>
            @endif
            <div class="line"></div>
            <div class="row big"><span>TOTAL</span><span>₹{{ $money($invoice->total) }}</span></div>
            <div class="row muted"><span>Paid by</span><span>{{ strtoupper($invoice->payment_method) }}</span></div>

            @if ($profile?->invoice_footer)
                <div class="line"></div>
                <div class="center">{{ $profile->invoice_footer }}</div>
            @endif
        @else
            <div class="head">
                <div style="display:flex;gap:12px;align-items:center;">
                    @if ($profile?->logo_path)
                        <img src="{{ asset('storage/' . $profile->logo_path) }}" alt=""
                            style="max-height:60px;max-width:140px;">
                    @endif
                    <div>
                        <div class="biz">{{ $name }}</div>
                        @if ($addr)
                            <div>{{ $addr }}</div>
                        @endif
                        @if ($profile?->phone)
                            <div>Phone: {{ $profile->phone }}</div>
                        @endif
                        @if ($profile?->email)
                            <div>Email: {{ $profile->email }}</div>
                        @endif
                        @if ($gst && $profile?->gstin)
                            <div><b>GSTIN: {{ $profile->gstin }}</b></div>
                        @endif
                    </div>
                </div>
                <div class="title">{{ $gst ? 'TAX INVOICE' : 'INVOICE' }}</div>
            </div>

            <div class="meta">
                <div>
                    <div class="muted">Bill to</div>
                    <div><b>{{ $invoice->customer_name ?? 'Walk-in customer' }}</b></div>
                    @if ($invoice->customer_phone)
                        <div>Phone: {{ $invoice->customer_phone }}</div>
                    @endif
                    @if ($invoice->customer_gstin)
                        <div>GSTIN: {{ $invoice->customer_gstin }}</div>
                    @endif
                    @if ($gst && ($invoice->customer_state ?? $profile?->state))
                        <div>Place of supply: {{ $invoice->customer_state ?? $profile?->state }}</div>
                    @endif
                </div>
                <div style="text-align:right;">
                    <div>Invoice no: <b>{{ $invoice->invoice_no }}</b></div>
                    <div>Date: {{ $invoice->invoice_date->format('d M Y') }}</div>
                    <div>Payment: {{ strtoupper($invoice->payment_method) }}</div>
                </div>
            </div>

            <table class="items">
                <thead>
                    <tr>
                        <th style="width:28px;">#</th>
                        <th>Item</th>
                        @if ($gst)
                            <th>HSN</th>
                        @endif
                        <th class="r">Qty</th>
                        <th class="r">Rate</th>
                        @if ($hasDisc)
                            <th class="r">Disc</th>
                        @endif
                        @if ($gst)
                            <th class="r">Taxable</th>
                            <th class="r">GST %</th>
                            <th class="r">Tax</th>
                        @endif
                        <th class="r">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $i => $it)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $it->name }}</td>
                            @if ($gst)
                                <td>{{ $it->hsn_code ?? '-' }}</td>
                            @endif
                            <td class="r">{{ (float) $it->qty }} {{ $it->unit }}</td>
                            <td class="r">{{ $money($it->price) }}</td>
                            @if ($hasDisc)
                                <td class="r">
                                    {{ (float) $it->total_discount > 0 ? '-' . $money($it->total_discount) : '-' }}
                                </td>
                            @endif
                            @if ($gst)
                                <td class="r">{{ $money($it->taxable_amount) }}</td>
                                <td class="r">{{ (float) $it->gst_rate }}</td>
                                <td class="r">{{ $money($it->cgst + $it->sgst + $it->igst) }}</td>
                            @endif
                            <td class="r">{{ $money($it->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="totals">
                @if ($hasDisc)
                    <tr>
                        <td>Total discount</td>
                        <td class="r">-₹{{ $money($invoice->discount_total) }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Taxable amount</td>
                    <td class="r">₹{{ $money($invoice->taxable_total) }}</td>
                </tr>
                @if ($gst)
                    @if ($invoice->is_igst)
                        <tr>
                            <td>IGST</td>
                            <td class="r">₹{{ $money($invoice->igst_total) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td>CGST</td>
                            <td class="r">₹{{ $money($invoice->cgst_total) }}</td>
                        </tr>
                        <tr>
                            <td>SGST</td>
                            <td class="r">₹{{ $money($invoice->sgst_total) }}</td>
                        </tr>
                    @endif
                @endif
                @if ((float) $invoice->round_off != 0)
                    <tr>
                        <td>Round off</td>
                        <td class="r">{{ $money($invoice->round_off) }}</td>
                    </tr>
                @endif
                <tr class="grand">
                    <td>Total</td>
                    <td class="r">₹{{ $money($invoice->total) }}</td>
                </tr>
            </table>

            @if ($profile?->invoice_footer)
                <div class="footer">{{ $profile->invoice_footer }}</div>
            @endif

        @endif
    </div>
</body>

</html>
