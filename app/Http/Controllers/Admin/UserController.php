<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q      = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'all');
        $today  = now()->toDateString();

        $running = fn($query) => $query->where('is_active', true)->where(function ($w) use ($today) {
            $w->whereNull('valid_till')->orWhere('valid_till', '>=', $today);
        });

        $expiredScope = fn($query) => $query->where('is_active', true)
            ->whereNotNull('valid_till')
            ->where('valid_till', '<', $today);

        $users = User::query()
            ->where('is_admin', false)
            ->whereNull('owner_id')
            ->with('stores.businessProfile')
            ->withCount('ownedProducts as products_count')
            ->withCount(['ownedInvoices as bills_count' => fn($query) => $query->where('status', 'active')])
            ->withSum(['ownedInvoices as sales_total' => fn($query) => $query->where('status', 'active')], 'total')
            ->withMax('ownedInvoices as last_bill_at', 'created_at')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('stores', function ($s) use ($q) {
                            $s->where('name', 'like', "%{$q}%")
                                ->orWhereHas('businessProfile', fn($b) => $b->where('phone', 'like', "%{$q}%"));
                        });
                });
            })
            ->when($status === 'active', fn($query) => $running($query))
            ->when($status === 'pending', fn($query) => $query->where('is_active', false))
            ->when($status === 'expired', fn($query) => $expiredScope($query))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $owners = fn() => User::where('is_admin', false)->whereNull('owner_id');

        $stats = [
            'total'    => $owners()->count(),
            'active'   => $running($owners())->count(),
            'pending'  => $owners()->where('is_active', false)->count(),
            'expired'  => $expiredScope($owners())->count(),
            'expiring' => $running($owners())->whereBetween('valid_till', [$today, now()->addDays(7)->toDateString()])->count(),
        ];

        return view('admin.users.index', compact('users', 'q', 'status', 'stats'));
    }

    public function show(User $user): View
    {
        $this->guardTarget($user);

        $user->load('stores.businessProfile')
            ->loadCount([
                'ownedProducts as products_count',
                'ownedCustomers as customers_count',
                'ownedPurchases as purchases_count',
                'ownedInvoices as bills_count' => fn($query) => $query->where('status', 'active'),
            ])
            ->loadSum(['ownedInvoices as sales_total' => fn($query) => $query->where('status', 'active')], 'total')
            ->loadMax('ownedInvoices as last_bill_at', 'created_at');

        return view('admin.users.show', compact('user'));
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $data = $request->validate([
            'plan'   => ['required', Rule::in(array_keys(config('plans')))],
            'period' => ['required', Rule::in(['trial', '1m', '3m', '6m', '1y', '3y', '5y'])],
        ], [
            'plan.required'   => 'Plan chuno.',
            'plan.in'         => 'List me se plan chuno.',
            'period.required' => 'Kitne time ke liye, chuno.',
            'period.in'       => 'List me se time chuno.',
        ]);

        // abhi plan chal raha ho to bachi date ke upar jodo, warna aaj se
        $base = ($user->is_active && $user->valid_till && $user->valid_till->gte(now()->startOfDay()))
            ? $user->valid_till->copy()
            : now()->startOfDay();

        $till = match ($data['period']) {
            'trial' => $base->copy()->addDays(7),
            '1m'    => $base->copy()->addMonthsNoOverflow(1),
            '3m'    => $base->copy()->addMonthsNoOverflow(3),
            '6m'    => $base->copy()->addMonthsNoOverflow(6),
            '1y'    => $base->copy()->addYearsNoOverflow(1),
            '3y'    => $base->copy()->addYearsNoOverflow(3),
            '5y'    => $base->copy()->addYearsNoOverflow(5),
        };

        // chalte hue paid plan me extra 7 din dene se wo trial nahi banta
        $paidRunning = $user->is_active && ! $user->is_trial
            && (! $user->valid_till || $user->valid_till->gte(now()->startOfDay()));

        $user->is_trial = $data['period'] === 'trial' && ! $paidRunning;

        $user->plan       = $data['plan'];
        $user->is_active  = true;
        $user->valid_till = $till;
        $user->save();

        return redirect()->route('admin.users.show', $user)
            ->with('status', config('plans.' . $data['plan'] . '.name') . ' plan chalu, ' . $till->format('d M Y') . ' tak.');
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $user->is_active = false;
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'Account deactivate ho gaya.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'admin_note.max' => 'Note 500 characters se chhota rakho.',
        ]);

        $user->admin_note = $data['admin_note'] ?? null;
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'Note save ho gaya.');
    }

    // admin aur staff accounts is panel se nahi chhede jaate
    private function guardTarget(User $user): void
    {
        abort_if($user->is_admin || $user->owner_id, 404);
    }
}
