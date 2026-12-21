<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\Store;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $purchases = $request->user()->purchases()
            ->withCount('items')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('supplier_name', 'like', "%{$q}%")
                        ->orWhere('bill_no', 'like', "%{$q}%")
                        ->orWhere('purchase_no', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', compact('purchases', 'q'));
    }

    public function create(Request $request): View
    {
        return view('purchases.create', [
            'cfg' => [
                'productsUrl' => route('billing.products'),
                'storeUrl'    => route('purchases.store'),
                'today'       => now()->toDateString(),
            ],
        ]);
    }

    public function show(Request $request, Purchase $purchase): View
    {
        abort_unless($request->user()->owns($purchase), 404);

        $purchase->load('items');

        return view('purchases.show', compact('purchase'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'purchase_date'      => ['required', 'date', 'before_or_equal:today'],
            'supplier_name'      => ['nullable', 'string', 'max:150'],
            'bill_no'            => ['nullable', 'string', 'max:50'],
            'notes'              => ['nullable', 'string', 'max:255'],
            'items'              => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty'        => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,3'],
            'items.*.rate'       => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,2'],
        ], [
            'purchase_date.required'        => 'Purchase ki date zaroori hai.',
            'purchase_date.date'            => 'Date sahi format me daalo.',
            'purchase_date.before_or_equal' => 'Date aaj ya pehle ki honi chahiye.',
            'supplier_name.max'             => 'Supplier naam 150 characters se chhota rakho.',
            'bill_no.max'                   => 'Bill no 50 characters se chhota rakho.',
            'notes.max'                     => 'Note 255 characters se chhota rakho.',
            'items.required'                => 'Kam se kam ek item chahiye.',
            'items.max'                     => 'Ek purchase me max 100 items.',
            'items.*.qty.gt'                => 'Qty 0 se zyada honi chahiye.',
            'items.*.qty.numeric'           => 'Qty number me daalo.',
            'items.*.qty.decimal'           => 'Qty me max 3 decimal allowed hain.',
            'items.*.rate.required'         => 'Har item ka rate daalo.',
            'items.*.rate.numeric'          => 'Rate number me daalo.',
            'items.*.rate.min'              => 'Rate negative nahi ho sakta.',
            'items.*.rate.decimal'          => 'Rate me max 2 decimal allowed hain.',
        ]);

        $user = $request->user();

        $purchase = DB::transaction(function () use ($user, $data) {
            // is user ke purchases ek ek karke chalenge (number safe rahe)
            Store::whereKey($user->currentStoreId())->lockForUpdate()->first();

            $ids = collect($data['items'])
                ->pluck('product_id')
                ->map(fn($i) => (int) $i)
                ->unique()
                ->sort()
                ->values();

            $products = Product::where('store_id', $user->currentStoreId())
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Kuch products ab available nahi hain. Page refresh karke dobara try karo.',
                ]);
            }

            // hisaab paise / hazaar-ve hisse (integer) me
            $lines = [];
            $totalPaise = 0;

            foreach ($data['items'] as $row) {
                $q1000      = (int) round((float) $row['qty'] * 1000);
                $ratePaise  = (int) round((float) $row['rate'] * 100);
                $amount     = (int) round($q1000 * $ratePaise / 1000);
                $totalPaise += $amount;

                $lines[] = [
                    'product'    => $products[(int) $row['product_id']],
                    'q1000'      => $q1000,
                    'ratePaise'  => $ratePaise,
                    'amount'     => $amount,
                ];
            }

            $money = fn(int $paise) => number_format($paise / 100, 2, '.', '');

            $seq = ((int) Purchase::where('store_id', $user->currentStoreId())->max('purchase_seq')) + 1;
            $no  = 'PUR' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);

            $purchase = Purchase::create([
                'user_id'       => $user->accountId(),
                'store_id'      => $user->currentStoreId(),
                'created_by'    => $user->id,
                'purchase_seq'  => $seq,
                'purchase_no'   => $no,
                'purchase_date' => $data['purchase_date'],
                'supplier_name' => $data['supplier_name'] ?? null,
                'bill_no'       => $data['bill_no'] ?? null,
                'notes'         => $data['notes'] ?? null,
                'total'         => $money($totalPaise),
            ]);

            $note = 'Purchase ' . $no . (! empty($data['bill_no']) ? ' / Bill ' . $data['bill_no'] : '');

            foreach ($lines as $l) {
                $p = $l['product'];

                $purchase->items()->create([
                    'product_id' => $p->id,
                    'name'       => $p->name,
                    'unit'       => $p->unit,
                    'qty'        => number_format($l['q1000'] / 1000, 3, '.', ''),
                    'rate'       => $money($l['ratePaise']),
                    'amount'     => $money($l['amount']),
                ]);

                $newStock1000 = (int) round((float) $p->stock_qty * 1000) + $l['q1000'];
                $newStock     = number_format($newStock1000 / 1000, 3, '.', '');

                $p->update(['stock_qty' => $newStock]);

                $p->stockMovements()->create([
                    'user_id'        => $user->id,
                    'type'           => 'in',
                    'qty'            => number_format($l['q1000'] / 1000, 3, '.', ''),
                    'balance_after'  => $newStock,
                    'cost_price'     => $money($l['ratePaise']),
                    'note'           => $note,
                    'reference_type' => Purchase::class,
                    'reference_id'   => $purchase->id,
                ]);
            }

            return $purchase;
        });

        return response()->json([
            'ok'  => true,
            'url' => route('purchases.show', $purchase),
        ]);
    }
}
