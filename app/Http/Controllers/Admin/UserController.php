<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q      = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'all');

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
            ->when($status === 'active', fn($query) => $query->where('is_active', true))
            ->when($status === 'pending', fn($query) => $query->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $owners = fn() => User::where('is_admin', false)->whereNull('owner_id');

        $stats = [
            'total'   => $owners()->count(),
            'active'  => $owners()->where('is_active', true)->count(),
            'pending' => $owners()->where('is_active', false)->count(),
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

    public function activate(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $user->is_active  = true;
        $user->valid_till = null;
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'Account activate ho gaya.');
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

    public function enableStores(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $data = $request->validate([
            'months' => ['required', 'in:1,3,6,12'],
        ], [
            'months.required' => 'Kitne mahine jodne hain, chuno.',
            'months.in'       => 'List me se mahine chuno.',
        ]);

        // abhi chalu hai to bachi date ke upar jodo, warna aaj se
        $base = ($user->stores_until && $user->stores_until->gte(now()->startOfDay()))
            ? $user->stores_until->copy()
            : now()->startOfDay();

        $user->stores_until = $base->addMonthsNoOverflow((int) $data['months']);
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'Multi-store chalu ho gaya.');
    }

    public function disableStores(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        $user->stores_until = null;
        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'Multi-store band ho gaya.');
    }

    // admin aur staff accounts is panel se nahi chhede jaate
    private function guardTarget(User $user): void
    {
        abort_if($user->is_admin || $user->owner_id, 404);
    }
}
