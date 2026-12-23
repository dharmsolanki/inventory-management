<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $invoices = $request->user()->invoices()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('invoice_no', 'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'q'));
    }

    public function show(Request $request, Invoice $invoice): View
    {
        abort_unless($request->user()->owns($invoice), 404);

        $invoice->load('items');

        return view('invoices.show', [
            'invoice' => $invoice,
            'profile' => $invoice->printProfile() ?? $request->user()->businessProfile,
            'format'  => $request->query('format') === 'thermal' ? 'thermal' : 'a4',
        ]);
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->owns($invoice), 404);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'reason.max' => 'Reason 255 characters se zyada nahi ho sakta.',
        ]);

        $done = DB::transaction(function () use ($request, $invoice, $data) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($inv->status === 'cancelled') {
                return false;
            }

            $inv->load('items');

            $ids = $inv->items->pluck('product_id')->filter()->unique()->sort()->values();

            $products = Product::withTrashed()
                ->where('store_id', $request->user()->currentStoreId())
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($inv->items as $item) {
                $p = $item->product_id ? $products->get($item->product_id) : null;
                if (! $p) {
                    continue;
                }

                $newStock1000 = (int) round((float) $p->stock_qty * 1000) + (int) round((float) $item->qty * 1000);
                $newStock     = number_format($newStock1000 / 1000, 3, '.', '');

                $p->update(['stock_qty' => $newStock]);

                $p->stockMovements()->create([
                    'user_id'        => $request->user()->id,
                    'type'           => 'return',
                    'qty'            => number_format((float) $item->qty, 3, '.', ''),
                    'balance_after'  => $newStock,
                    'note'           => 'Cancelled ' . $inv->invoice_no,
                    'reference_type' => Invoice::class,
                    'reference_id'   => $inv->id,
                ]);
            }

            $inv->update([
                'status'        => 'cancelled',
                'cancelled_at'  => now(),
                'cancel_reason' => $data['reason'] ?? null,
            ]);

            return true;
        });

        if (! $done) {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'Ye bill pehle hi cancel ho chuka hai.');
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('status', 'Bill cancel ho gaya. Stock wapas jud gaya.');
    }
}
