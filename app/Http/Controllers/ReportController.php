<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date'           => 'From date sahi format me daalo.',
            'to.date'             => 'To date sahi format me daalo.',
            'to.after_or_equal'   => 'To date, From date se pehle ki nahi ho sakti.',
        ]);

        $today = now()->startOfDay();
        $from  = ! empty($data['from']) ? Carbon::parse($data['from'])->startOfDay() : $today->copy()->startOfMonth();
        $to    = ! empty($data['to'])   ? Carbon::parse($data['to'])->startOfDay()   : $today->copy();

        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'to' => 'Ek baar me max 366 din ka report dekh sakte ho.',
            ]);
        }

        $f      = $from->toDateString();
        $t      = $to->toDateString();
        $storeId = $request->user()->currentStoreId();

        // ---- din ke hisaab se ----
        $salesByDay = DB::table('invoices')
            ->where('store_id', $storeId)
            ->where('status', 'active')
            ->whereBetween('invoice_date', [$f, $t])
            ->groupBy('invoice_date')
            ->selectRaw('invoice_date as d, COUNT(*) as bills, SUM(total) as amount, SUM(discount_total) as discount, SUM(taxable_total) as taxable, SUM(cgst_total) as cgst, SUM(sgst_total) as sgst, SUM(igst_total) as igst, SUM(tax_total) as tax')
            ->get()
            ->keyBy('d');

        $buyByDay = DB::table('purchases')
            ->where('store_id', $storeId)
            ->whereBetween('purchase_date', [$f, $t])
            ->groupBy('purchase_date')
            ->selectRaw('purchase_date as d, COUNT(*) as n, SUM(total) as amount')
            ->get()
            ->keyBy('d');

        $days = [];
        foreach ($salesByDay->keys()->merge($buyByDay->keys())->unique() as $d) {
            $days[] = [
                'date'     => Carbon::parse($d),
                'bills'    => (int) ($salesByDay[$d]->bills ?? 0),
                'sale'     => (float) ($salesByDay[$d]->amount ?? 0),
                'purchase' => (float) ($buyByDay[$d]->amount ?? 0),
            ];
        }
        usort($days, fn ($a, $b) => $b['date']->timestamp <=> $a['date']->timestamp);

        $summary = [
            'sale'      => (float) $salesByDay->sum('amount'),
            'bills'     => (int) $salesByDay->sum('bills'),
            'discount'  => (float) $salesByDay->sum('discount'),
            'taxable'   => (float) $salesByDay->sum('taxable'),
            'tax'       => (float) $salesByDay->sum('tax'),
            'cgst'      => (float) $salesByDay->sum('cgst'),
            'sgst'      => (float) $salesByDay->sum('sgst'),
            'igst'      => (float) $salesByDay->sum('igst'),
            'purchase'  => (float) $buyByDay->sum('amount'),
            'purchases' => (int) $buyByDay->sum('n'),
        ];

        // ---- product ke hisaab se ----
        $sold = DB::table('invoice_items as ii')
            ->join('invoices as i', 'i.id', '=', 'ii.invoice_id')
            ->where('i.store_id', $storeId)
            ->where('i.status', 'active')
            ->whereBetween('i.invoice_date', [$f, $t])
            ->groupBy('ii.product_id')
            ->selectRaw('ii.product_id, MAX(ii.name) as name, MAX(ii.unit) as unit, SUM(ii.qty) as qty, SUM(ii.taxable_amount) as amount')
            ->get();

        $bought = DB::table('purchase_items as pi')
            ->join('purchases as p', 'p.id', '=', 'pi.purchase_id')
            ->where('p.store_id', $storeId)
            ->whereBetween('p.purchase_date', [$f, $t])
            ->groupBy('pi.product_id')
            ->selectRaw('pi.product_id, MAX(pi.name) as name, MAX(pi.unit) as unit, SUM(pi.qty) as qty, SUM(pi.amount) as amount')
            ->get();

        $rows = [];

        foreach ($sold as $r) {
            $k = $r->product_id ?? 'n:' . $r->name;
            $rows[$k] = [
                'id'       => $r->product_id,
                'name'     => $r->name,
                'unit'     => $r->unit,
                'sold_qty' => (float) $r->qty,
                'sold_amt' => (float) $r->amount,
                'buy_qty'  => 0.0,
                'buy_amt'  => 0.0,
            ];
        }

        foreach ($bought as $r) {
            $k = $r->product_id ?? 'n:' . $r->name;

            if (! isset($rows[$k])) {
                $rows[$k] = [
                    'id'       => $r->product_id,
                    'name'     => $r->name,
                    'unit'     => $r->unit,
                    'sold_qty' => 0.0,
                    'sold_amt' => 0.0,
                    'buy_qty'  => 0.0,
                    'buy_amt'  => 0.0,
                ];
            }

            $rows[$k]['buy_qty'] = (float) $r->qty;
            $rows[$k]['buy_amt'] = (float) $r->amount;
        }

        // abhi ka naam + variant label dikhane ke liye
        $ids = collect($rows)->pluck('id')->filter()->all();
        $current = Product::withTrashed()
            ->where('store_id', $storeId)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        foreach ($rows as $k => $r) {
            $p = $r['id'] ? $current->get($r['id']) : null;
            if ($p) {
                $rows[$k]['name']    = $p->name;
                $rows[$k]['variant'] = $p->variant_label;
            } else {
                $rows[$k]['variant'] = null;
            }
        }

        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => [$b['sold_amt'], $b['buy_amt']] <=> [$a['sold_amt'], $a['buy_amt']]);

        $presets = [
            'Today'        => [$today->toDateString(), $today->toDateString()],
            'This month'   => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
            'Last 30 days' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
        ];

        return view('reports.index', [
            'from'    => $f,
            'to'      => $t,
            'summary' => $summary,
            'days'    => $days,
            'rows'    => $rows,
            'presets' => $presets,
        ]);
    }
}