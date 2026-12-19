<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class BarcodeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $products = $request->user()->products()
            ->where('is_active', true)
            ->whereNotNull('barcode')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('barcode', 'like', "%{$q}%")
                      ->orWhere('variant_label', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('barcodes.index', compact('products', 'q'));
    }

    public function print(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'ids'        => ['required', 'array', 'min:1', 'max:100'],
            'ids.*'      => ['integer'],
            'copies'     => ['nullable', 'array'],
            'copies.*'   => ['nullable', 'integer', 'min:1', 'max:200'],
            'size'       => ['required', Rule::in(['thermal', 'a4'])],
            'title'      => ['nullable', Rule::in(['name', 'variant'])],
            'show_price' => ['nullable', 'boolean'],
        ], [
            'ids.required'     => 'Kam se kam ek product select karo.',
            'ids.min'          => 'Kam se kam ek product select karo.',
            'ids.max'          => 'Ek baar me max 100 products select karo.',
            'copies.*.integer' => 'Copies number me daalo.',
            'copies.*.min'     => 'Copies kam se kam 1 honi chahiye.',
            'copies.*.max'     => 'Ek product ki max 200 copies.',
            'size.required'    => 'Label size chuno.',
            'size.in'          => 'Label size galat hai.',
            'title.in'         => 'Label ke upar kya dikhana hai, list me se chuno.',
        ]);

        $products = $request->user()->products()
            ->whereIn('id', $data['ids'])
            ->whereNotNull('barcode')
            ->orderBy('name')
            ->get();

        if ($products->isEmpty()) {
            return back()->withErrors(['ids' => 'Selected products nahi mile.']);
        }

        $copiesFor = fn ($p) => max(1, (int) ($data['copies'][$p->id] ?? 1));

        $total = $products->sum($copiesFor);
        if ($total > 500) {
            return back()->withErrors(['ids' => "Total {$total} labels ho rahe hain. Ek baar me max 500."]);
        }

        $gst        = (bool) ($request->user()->businessProfile?->gst_registered ?? false);
        $showPrice  = $request->boolean('show_price');
        $useVariant = ($data['title'] ?? 'name') === 'variant';
        $generator  = new BarcodeGeneratorSVG();

        $labels = [];

        foreach ($products as $p) {
            $price = (float) $p->price;
            if ($gst) {
                $price = round($price * (1 + ((float) $p->gst_rate / 100)), 2);
            }

            $title = ($useVariant && $p->variant_label) ? $p->variant_label : $p->name;
            $svg   = $generator->getBarcode($p->barcode, $generator::TYPE_CODE_128, 2, 40);

            for ($i = 0; $i < $copiesFor($p); $i++) {
                $labels[] = [
                    'title'   => $title,
                    'barcode' => $p->barcode,
                    'svg'     => $svg,
                    'price'   => $showPrice ? $price : null,
                ];
            }
        }

        return view('barcodes.print', [
            'labels' => $labels,
            'size'   => $data['size'],
        ]);
    }
}