<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockController extends Controller
{
    public const REASONS = [
        'damaged'   => 'Kharaab / toota',
        'lost'      => 'Kho gaya / chori',
        'count_fix' => 'Ginti galat thi',
        'sample'    => 'Sample / gift diya',
        'other'     => 'Doosra',
    ];

    public function create(Request $request, Product $product): View
    {
        $this->ownerOrFail($request, $product);

        $movements = $product->stockMovements()
            ->latest('id')
            ->limit(20)
            ->get();

        return view('products.stock', [
            'product'   => $product,
            'movements' => $movements,
            'reasons'   => self::REASONS,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $this->ownerOrFail($request, $product);

        $data = $request->validate([
            'qty'  => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,3'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $locked->increment('stock_qty', $data['qty']);
            $locked->refresh();

            $locked->stockMovements()->create([
                'user_id'       => $request->user()->id,
                'type'          => 'in',
                'qty'           => $data['qty'],
                'balance_after' => $locked->stock_qty,
                'note'          => $data['note'] ?? null,
            ]);
        });

        return redirect()
            ->route('products.stock.create', $product)
            ->with('status', 'Stock added.');
    }

    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $this->ownerOrFail($request, $product);

        $data = $request->validate([
            'mode'   => ['required', Rule::in(['decrease', 'increase', 'set'])],
            'qty'    => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,3'],
            'reason' => ['required', Rule::in(array_keys(self::REASONS))],
            'note'   => ['nullable', 'string', 'max:200'],
        ], [
            'mode.required'   => 'Kya karna hai, ye chuno.',
            'mode.in'         => 'Galat option chuna.',
            'qty.required'    => 'Qty daalo.',
            'qty.numeric'     => 'Qty number me daalo.',
            'qty.min'         => 'Qty negative nahi ho sakti.',
            'qty.decimal'     => 'Qty me max 3 decimal allowed hain.',
            'reason.required' => 'Reason chuno.',
            'reason.in'       => 'List me se reason chuno.',
            'note.max'        => 'Note 200 characters se chhota rakho.',
        ]);

        DB::transaction(function () use ($request, $product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $cur = (int) round((float) $locked->stock_qty * 1000);
            $q   = (int) round((float) $data['qty'] * 1000);

            if ($data['mode'] === 'set') {
                $new = $q;
            } elseif ($data['mode'] === 'increase') {
                $new = $cur + $q;
            } else {
                $new = $cur - $q;
            }

            if ($data['mode'] !== 'set' && $q <= 0) {
                throw ValidationException::withMessages(['qty' => 'Qty 0 se zyada honi chahiye.']);
            }

            if ($new < 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Stock se zyada kam nahi kar sakte. Abhi stock: ' . (float) $locked->stock_qty . ' ' . $locked->unit . '.',
                ]);
            }

            $delta = $new - $cur;

            if ($delta === 0) {
                throw ValidationException::withMessages(['qty' => 'Stock pehle se yahi hai, koi badlav nahi.']);
            }

            $newStock = number_format($new / 1000, 3, '.', '');

            $locked->update(['stock_qty' => $newStock]);

            $note = self::REASONS[$data['reason']]
                . (! empty($data['note']) ? ': ' . $data['note'] : '');

            $locked->stockMovements()->create([
                'user_id'       => $request->user()->id,
                'type'          => 'adjust',
                'qty'           => number_format($delta / 1000, 3, '.', ''),
                'balance_after' => $newStock,
                'note'          => $note,
            ]);
        });

        return redirect()
            ->route('products.stock.create', $product)
            ->with('status', 'Stock adjust ho gaya.');
    }

    private function ownerOrFail(Request $request, Product $product): void
    {
        abort_unless($product->user_id === $request->user()->id, 404);
    }
}