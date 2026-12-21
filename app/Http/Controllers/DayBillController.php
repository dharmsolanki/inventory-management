<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DayBillController extends Controller
{
    private const OFFLINE = ['cash'];
    private const ONLINE  = ['upi', 'card'];

    public function show(Request $request): View
    {
        $data = $request->validate([
            'date'   => ['nullable', 'date', 'before_or_equal:today'],
            'mode'   => ['nullable', Rule::in(['all', 'offline', 'online', 'split'])],
            'format' => ['nullable', Rule::in(['a4', 'thermal'])],
        ], [
            'date.date'            => 'Date sahi format me daalo.',
            'date.before_or_equal' => 'Aaj se aage ki date nahi chalegi.',
        ]);

        $date   = $data['date'] ?? now()->toDateString();
        $mode   = $data['mode'] ?? 'all';
        $format = $data['format'] ?? 'a4';

        $user = $request->user();

        $invoices = $user->invoices()
            ->where('status', 'active')
            ->where('invoice_date', $date)
            ->orderBy('invoice_seq')
            ->get();

        $cancelled = $user->invoices()
            ->where('status', 'cancelled')
            ->where('invoice_date', $date)
            ->count();

        $bills = match ($mode) {
            'offline' => [$this->bill('Offline bill (Cash)', $invoices, self::OFFLINE)],
            'online'  => [$this->bill('Online bill (UPI + Card)', $invoices, self::ONLINE)],
            'split'   => [
                $this->bill('Offline bill (Cash)', $invoices, self::OFFLINE),
                $this->bill('Online bill (UPI + Card)', $invoices, self::ONLINE),
            ],
            default   => [$this->bill('Din ka bill', $invoices, array_merge(self::OFFLINE, self::ONLINE), true)],
        };

        return view('day-bill.show', [
            'bills'     => $bills,
            'date'      => $date,
            'mode'      => $mode,
            'format'    => $format,
            'cancelled' => $cancelled,
            'profile'   => $user->businessProfile,
            'storeName' => $user->currentStoreName(),
        ]);
    }

    private function bill(string $title, Collection $all, array $methods, bool $showSplit = false): array
    {
        $inv = $all->whereIn('payment_method', $methods)->values();
        $ids = $inv->pluck('id');

        $items = $ids->isEmpty()
            ? collect()
            : InvoiceItem::query()
                ->whereIn('invoice_id', $ids)
                ->groupBy('product_id')
                ->selectRaw('product_id, MAX(name) as name, MAX(unit) as unit, SUM(qty) as qty, SUM(line_total) as amount')
                ->orderByDesc('amount')
                ->get();

        $payments = [];
        foreach ($methods as $m) {
            $g = $inv->where('payment_method', $m);
            $payments[$m] = ['count' => $g->count(), 'total' => (float) $g->sum('total')];
        }

        return [
            'title'     => $title,
            'count'     => $inv->count(),
            'first'     => $inv->first()?->invoice_no,
            'last'      => $inv->last()?->invoice_no,
            'discount'  => (float) $inv->sum('discount_total'),
            'taxable'   => (float) $inv->sum('taxable_total'),
            'cgst'      => (float) $inv->sum('cgst_total'),
            'sgst'      => (float) $inv->sum('sgst_total'),
            'igst'      => (float) $inv->sum('igst_total'),
            'tax'       => (float) $inv->sum('tax_total'),
            'round'     => (float) $inv->sum('round_off'),
            'total'     => (float) $inv->sum('total'),
            'items'     => $items,
            'payments'  => $payments,
            'showSplit' => $showSplit,
        ];
    }
}