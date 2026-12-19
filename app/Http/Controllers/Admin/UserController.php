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
            ->with('businessProfile')
            ->withCount('products')
            ->withCount(['invoices as bills_count' => fn ($query) => $query->where('status', 'active')])
            ->withSum(['invoices as sales_total' => fn ($query) => $query->where('status', 'active')], 'total')
            ->withMax('invoices as last_bill_at', 'created_at')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%")
                      ->orWhereHas('businessProfile', function ($b) use ($q) {
                          $b->where('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                      });
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'pending', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total'   => User::where('is_admin', false)->count(),
            'active'  => User::where('is_admin', false)->where('is_active', true)->count(),
            'pending' => User::where('is_admin', false)->where('is_active', false)->count(),
        ];

        return view('admin.users.index', compact('users', 'q', 'status', 'stats'));
    }

    public function show(User $user): View
    {
        $this->guardTarget($user);

        $user->load('businessProfile')
            ->loadCount([
                'products',
                'customers',
                'purchases',
                'invoices as bills_count' => fn ($query) => $query->where('status', 'active'),
            ])
            ->loadSum(['invoices as sales_total' => fn ($query) => $query->where('status', 'active')], 'total')
            ->loadMax('invoices as last_bill_at', 'created_at');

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

    // admin accounts is panel se nahi chhede jaate (khud ko lock out hone se bachane ke liye)
    private function guardTarget(User $user): void
    {
        abort_if($user->is_admin, 404);
    }
}