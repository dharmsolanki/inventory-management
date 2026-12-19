<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Barcode labels</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; }
        .toolbar { padding: 10px 14px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; display: flex; gap: 12px; align-items: center; }
        .toolbar button { padding: 7px 16px; border: 0; border-radius: 6px; background: #4f46e5; color: #fff; font-size: 14px; cursor: pointer; }
        .toolbar span { font-size: 12px; color: #475569; }

        .label { text-align: center; overflow: hidden; display: flex; flex-direction: column; justify-content: center; }
        .label .nm { font-size: 10px; font-weight: 700; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .label svg { display: block; width: 100%; margin: 0.6mm 0; }
        .label .code { font-family: monospace; font-size: 9px; letter-spacing: 1px; line-height: 1.2; }
        .label .pr { font-size: 12px; font-weight: 700; line-height: 1.3; margin-top: 0.3mm; }

        @if ($size === 'thermal')
        @page { size: 50mm 25mm; margin: 0; }
        .label { width: 50mm; height: 25mm; padding: 1mm 3mm; page-break-after: always; }
        .label:last-child { page-break-after: auto; }
        .label svg { height: 9mm; }
        @else
        @page { size: A4; margin: 8mm; }
        .sheet { display: grid; grid-template-columns: repeat(3, 1fr); }
        .label { height: 32mm; padding: 2mm 4mm; border: 1px dashed #d1d5db; page-break-inside: avoid; }
        .label svg { height: 10mm; }
        @endif

        @media print {
            .toolbar { display: none; }
            .label { border: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <span>{{ count($labels) }} labels. Print dialog me <b>Margins: None</b> aur <b>Scale: 100%</b> rakho.</span>
    </div>

    <div class="sheet">
        @foreach ($labels as $l)
            <div class="label">
                <div class="nm">{{ $l['title'] }}</div>
                {!! $l['svg'] !!}
                <div class="code">{{ $l['barcode'] }}</div>
                @if ($l['price'] !== null)
                    <div class="pr">₹{{ number_format($l['price'], 2) }}</div>
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>