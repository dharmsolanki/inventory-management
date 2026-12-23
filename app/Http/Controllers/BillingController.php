<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\Store;

class BillingController extends Controller
{
    public function create(Request $request): View
    {
        $profile = $request->user()->businessProfile;

        $customers = $request->user()->customers()
            ->orderBy('name')
            ->limit(500)
            ->get()
            ->map(fn($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'phone' => $c->phone,
                'state' => $c->state,
                'gstin' => $c->gstin,
            ])
            ->values();

        $cfg = [
            'gstOn'         => (bool) ($profile?->gst_registered ?? false),
            'businessState' => $profile?->state,
            'productsUrl'   => route('billing.products'),
            'storeUrl'      => route('billing.store'),
            'customers'     => $customers,
        ];

        return view('billing.create', compact('cfg'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items'               => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id'  => ['required', 'integer'],
            'items.*.qty'         => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,3'],
            'items.*.discount_type'  => ['nullable', Rule::in(['percent', 'amount'])],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'bill_discount_type'  => ['nullable', Rule::in(['percent', 'amount'])],
            'bill_discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
            'customer_id'         => ['nullable', 'integer'],
            'payment_method'      => ['required', Rule::in(Invoice::PAYMENT_METHODS)],
        ], [
            'items.required'                 => 'Bill me kam se kam ek item chahiye.',
            'items.max'                      => 'Ek bill me max 100 items.',
            'items.*.qty.gt'                 => 'Qty 0 se zyada honi chahiye.',
            'items.*.qty.decimal'            => 'Qty me max 3 decimal allowed hain.',
            'items.*.qty.numeric'            => 'Qty number me daalo.',
            'items.*.discount_type.in'       => 'Discount type galat hai.',
            'items.*.discount_value.numeric' => 'Discount number me daalo.',
            'items.*.discount_value.min'     => 'Discount negative nahi ho sakta.',
            'items.*.discount_value.decimal' => 'Discount me max 2 decimal allowed hain.',
            'bill_discount_type.in'          => 'Bill discount type galat hai.',
            'bill_discount_value.numeric'    => 'Bill discount number me daalo.',
            'bill_discount_value.min'        => 'Bill discount negative nahi ho sakta.',
            'bill_discount_value.decimal'    => 'Bill discount me max 2 decimal allowed hain.',
            'payment_method.in'              => 'Payment method galat hai.',
        ]);

        $user = $request->user();

        $invoice = DB::transaction(function () use ($user, $data) {
            // is user ke bills ek ek karke chalenge (invoice number safe rahe)
            Store::whereKey($user->currentStoreId())->lockForUpdate()->first();

            $profile = $user->businessProfile()->first();
            if (! $profile) {
                throw ValidationException::withMessages([
                    'items' => $user->isStaff()
                        ? 'Is store ka Business Profile abhi nahi bhara. Apne owner se bharwao.'
                        : 'Bill banane se pehle Business Profile bharo.',
                ]);
            }

            $gstOn = (bool) $profile->gst_registered;

            // same product do baar aaye to qty jod do (qty hazaar-ve hisse me, integer)
            $wanted = [];   // product id => qty
            $disc   = [];   // product id => [type, value]

            foreach ($data['items'] as $row) {
                $id = (int) $row['product_id'];
                $wanted[$id] = ($wanted[$id] ?? 0) + (int) round((float) $row['qty'] * 1000);

                if (! isset($disc[$id])) {
                    $type = $row['discount_type'] ?? null;
                    $val  = (float) ($row['discount_value'] ?? 0);
                    $disc[$id] = ($type && $val > 0) ? [$type, $val] : [null, 0.0];
                }
            }

            $products = Product::where('store_id', $user->currentStoreId())
                ->where('is_active', true)
                ->whereIn('id', array_keys($wanted))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($wanted)) {
                throw ValidationException::withMessages([
                    'items' => 'Kuch products ab available nahi hain (delete ya inactive). Page refresh karke dobara bill banao.',
                ]);
            }

            $short = [];
            foreach ($wanted as $id => $q1000) {
                $p = $products[$id];
                if ($q1000 > (int) round((float) $p->stock_qty * 1000)) {
                    $short[] = $p->name . ' (stock ' . (float) $p->stock_qty . ' ' . $p->unit . ')';
                }
            }
            if ($short) {
                throw ValidationException::withMessages([
                    'items' => 'Stock kam hai: ' . implode(', ', $short),
                ]);
            }

            $customer = null;
            if (! empty($data['customer_id'])) {
                $customer = $user->customers()->find($data['customer_id']);
                if (! $customer) {
                    throw ValidationException::withMessages(['customer_id' => 'Customer nahi mila.']);
                }
            }

            $isIgst = $gstOn && $customer && $customer->state && $profile->state
                && $customer->state !== $profile->state;

            // ---- pass 1: item amount aur item discount (sab paise / integer me) ----
            $lines = [];

            foreach ($wanted as $id => $q1000) {
                $p          = $products[$id];
                $pricePaise = (int) round((float) $p->price * 100);
                $gross      = (int) round($q1000 * $pricePaise / 1000);

                [$dType, $dVal] = $disc[$id];
                $discPaise = 0;

                if ($dType === 'percent') {
                    if ($dVal > 100) {
                        throw ValidationException::withMessages([
                            'items' => "Discount 100% se zyada nahi ho sakta: {$p->name}",
                        ]);
                    }
                    $discPaise = (int) round($gross * $dVal / 100);
                } elseif ($dType === 'amount') {
                    $discPaise = (int) round($dVal * 100);
                }

                if ($discPaise > $gross) {
                    throw ValidationException::withMessages([
                        'items' => "Discount item ki amount se zyada hai: {$p->name}",
                    ]);
                }

                $lines[] = [
                    'p'          => $p,
                    'q1000'      => $q1000,
                    'pricePaise' => $pricePaise,
                    'discPaise'  => $discPaise,
                    'dType'      => $dType,
                    'dVal'       => $dVal,
                    'base'       => $gross - $discPaise,
                ];
            }

            // ---- bill discount ----
            $baseTotal = array_sum(array_column($lines, 'base'));
            $bType     = $data['bill_discount_type'] ?? null;
            $bVal      = (float) ($data['bill_discount_value'] ?? 0);
            $billDisc  = 0;

            if ($bType && $bVal > 0) {
                if ($bType === 'percent') {
                    if ($bVal > 100) {
                        throw ValidationException::withMessages([
                            'items' => 'Bill discount 100% se zyada nahi ho sakta.',
                        ]);
                    }
                    $billDisc = (int) round($baseTotal * $bVal / 100);
                } else {
                    $billDisc = (int) round($bVal * 100);
                }

                if ($billDisc > $baseTotal) {
                    throw ValidationException::withMessages([
                        'items' => 'Bill discount bill ki amount se zyada hai.',
                    ]);
                }
            } else {
                $bType = null;
                $bVal  = 0.0;
            }

            // bill discount items par baanto (largest remainder, total exact rahega)
            $shares = array_fill(0, count($lines), 0);

            if ($billDisc > 0 && $baseTotal > 0) {
                $frac = [];
                foreach ($lines as $i => $l) {
                    $prod       = $billDisc * $l['base'];
                    $shares[$i] = intdiv($prod, $baseTotal);
                    $frac[$i]   = $prod % $baseTotal;
                }

                $rem   = $billDisc - array_sum($shares);
                $order = array_keys($frac);
                usort($order, fn($a, $b) => [$frac[$b], $a] <=> [$frac[$a], $b]);

                for ($k = 0; $k < $rem; $k++) {
                    $shares[$order[$k]]++;
                }
            }

            // ---- pass 2: taxable, GST ----
            $sumTaxable = $sumCgst = $sumSgst = $sumIgst = $sumItemDisc = 0;

            foreach ($lines as $i => $l) {
                $taxable = $l['base'] - $shares[$i];
                $rate    = $gstOn ? (float) $l['p']->gst_rate : 0.0;
                $tax     = (int) round($taxable * $rate / 100);

                if ($isIgst) {
                    $cgst = 0;
                    $sgst = 0;
                    $igst = $tax;
                } else {
                    $cgst = (int) round($tax / 2);
                    $sgst = $tax - $cgst;
                    $igst = 0;
                }

                $sumTaxable  += $taxable;
                $sumCgst     += $cgst;
                $sumSgst     += $sgst;
                $sumIgst     += $igst;
                $sumItemDisc += $l['discPaise'];

                $lines[$i] += [
                    'share'   => $shares[$i],
                    'taxable' => $taxable,
                    'rate'    => $rate,
                    'cgst'    => $cgst,
                    'sgst'    => $sgst,
                    'igst'    => $igst,
                ];
            }

            $rawTotal = $sumTaxable + $sumCgst + $sumSgst + $sumIgst;
            $total    = ((int) round($rawTotal / 100)) * 100;
            $roundOff = $total - $rawTotal;

            $money = fn(int $paise) => number_format($paise / 100, 2, '.', '');

            $seq       = ((int) Invoice::where('store_id', $user->currentStoreId())->max('invoice_seq')) + 1;
            $invoiceNo = $profile->invoice_prefix . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'user_id'              => $user->accountId(),
                'store_id'             => $user->currentStoreId(),
                'created_by'           => $user->id,
                'customer_id'          => $customer?->id,
                'invoice_seq'          => $seq,
                'invoice_no'           => $invoiceNo,
                'invoice_date'         => now()->toDateString(),
                'customer_name'        => $customer?->name,
                'customer_phone'       => $customer?->phone,
                'customer_gstin'       => $customer?->gstin,
                'customer_state'       => $customer?->state,
                'is_gst_invoice'       => $gstOn,
                'is_igst'              => $isIgst,
                'discount_total'       => $money($sumItemDisc + $billDisc),
                'bill_discount_type'   => $bType,
                'bill_discount_value'  => number_format($bVal, 2, '.', ''),
                'bill_discount_amount' => $money($billDisc),
                'taxable_total'        => $money($sumTaxable),
                'cgst_total'           => $money($sumCgst),
                'sgst_total'           => $money($sumSgst),
                'igst_total'           => $money($sumIgst),
                'tax_total'            => $money($sumCgst + $sumSgst + $sumIgst),
                'round_off'            => $money($roundOff),
                'total'                => $money($total),
                'payment_method'       => $data['payment_method'],
                'business_snapshot'    => $profile->only(Invoice::SNAPSHOT_FIELDS),
            ]);

            foreach ($lines as $l) {
                $p = $l['p'];

                $invoice->items()->create([
                    'product_id'          => $p->id,
                    'name'                => $p->name,
                    'barcode'             => $p->barcode,
                    'hsn_code'            => $gstOn ? $p->hsn_code : null,
                    'unit'                => $p->unit,
                    'qty'                 => number_format($l['q1000'] / 1000, 3, '.', ''),
                    'price'               => $money($l['pricePaise']),
                    'discount_type'       => $l['dType'],
                    'discount_value'      => number_format($l['dVal'], 2, '.', ''),
                    'discount_amount'     => $money($l['discPaise']),
                    'bill_discount_share' => $money($l['share']),
                    'gst_rate'            => number_format($l['rate'], 2, '.', ''),
                    'taxable_amount'      => $money($l['taxable']),
                    'cgst'                => $money($l['cgst']),
                    'sgst'                => $money($l['sgst']),
                    'igst'                => $money($l['igst']),
                    'line_total'          => $money($l['taxable'] + $l['cgst'] + $l['sgst'] + $l['igst']),
                ]);

                // stock deduct (row locked hai, integer hisaab)
                $newStock1000 = (int) round((float) $p->stock_qty * 1000) - $l['q1000'];
                $newStock     = number_format($newStock1000 / 1000, 3, '.', '');

                $p->update(['stock_qty' => $newStock]);

                $p->stockMovements()->create([
                    'user_id'        => $user->id,
                    'type'           => 'sale',
                    'qty'            => number_format(-$l['q1000'] / 1000, 3, '.', ''),
                    'balance_after'  => $newStock,
                    'note'           => $invoiceNo,
                    'reference_type' => Invoice::class,
                    'reference_id'   => $invoice->id,
                ]);
            }

            return $invoice;
        });

        return response()->json([
            'ok'         => true,
            'invoice_no' => $invoice->invoice_no,
            'total'      => (float) $invoice->total,
            'url'        => route('invoices.show', $invoice),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));

        if ($q === '') {
            return response()->json(['exact' => false, 'items' => []]);
        }

        $base = $request->user()->products()->where('is_active', true);

        $exact = (clone $base)->where('barcode', $q)->first();

        if ($exact) {
            return response()->json(['exact' => true, 'items' => [$this->payload($request, $exact)]]);
        }

        $items = (clone $base)
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn($p) => $this->payload($request, $p))
            ->values();

        return response()->json(['exact' => false, 'items' => $items]);
    }

    private function payload(Request $request, Product $p): array
    {
        $gstOn = (bool) ($request->user()->businessProfile?->gst_registered ?? false);

        return [
            'id'       => $p->id,
            'name'     => $p->name,
            'image'    => $p->image_url,
            'barcode'  => $p->barcode,
            'unit'     => $p->unit,
            'price'    => (float) $p->price,
            'gst_rate' => $gstOn ? (float) $p->gst_rate : 0,
            'stock'    => (float) $p->stock_qty,
        ];
    }
}
