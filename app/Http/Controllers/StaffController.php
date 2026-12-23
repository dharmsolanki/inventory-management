<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $this->ownerOnly($request);

        $user = $request->user();

        return view('staff.index', [
            'staff'      => User::where('owner_id', $user->id)->orderByDesc('id')->get(),
            'stores'     => $user->stores()->whereKey($user->allowedStoreIds())->orderBy('id')->get(['id', 'name']),
            'storeNames' => $user->stores()->pluck('name', 'id'),
            'max'        => $user->maxStaff(),
            'allowedIds' => $user->allowedStaffIds(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ownerOnly($request);

        $user = $request->user();

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'store_id' => ['required', 'integer'],
        ], [
            'name.required'     => 'Staff ka naam zaroori hai.',
            'email.required'    => 'Email zaroori hai.',
            'email.email'       => 'Sahi email daalo.',
            'email.unique'      => 'Ye email pehle se kisi account me hai.',
            'password.required' => 'Password zaroori hai.',
            'password.min'      => 'Password kam se kam 8 characters ka rakho.',
            'store_id.required' => 'Store chuno.',
        ]);

        if (! in_array((int) $data['store_id'], $user->allowedStoreIds())) {
            throw ValidationException::withMessages(['store_id' => 'List me se store chuno.']);
        }

        DB::transaction(function () use ($user, $data) {
            $this->ensureSeatFree($user);

            $staff = new User();
            $staff->forceFill([
                'name'              => $data['name'],
                'email'             => $data['email'],
                'password'          => Hash::make($data['password']),
                'owner_id'          => $user->id,
                'store_id'          => $data['store_id'],
                'is_active'         => true,
                'is_admin'          => false,
                'email_verified_at' => now(),
            ])->save();
        });

        return redirect()->route('staff.index')->with('status', 'Staff ban gaya. Email aur password unhe de do.');
    }

    public function toggle(Request $request, User $staff): RedirectResponse
    {
        $this->ownerOnly($request);

        abort_unless((int) $staff->owner_id === (int) $request->user()->id, 404);

        DB::transaction(function () use ($request, $staff) {
            // deactivate hamesha allowed, activate sirf seat khali ho tab
            if (! $staff->is_active) {
                $this->ensureSeatFree($request->user());
            }

            $staff->is_active = ! $staff->is_active;
            $staff->save();
        });

        return redirect()->route('staff.index')
            ->with('status', $staff->is_active ? 'Staff activate ho gaya.' : 'Staff deactivate ho gaya.');
    }

    private function ownerOnly(Request $request): void
    {
        abort_if($request->user()->isStaff(), 403);
    }

    // plan ki limit = ek saath kitne ACTIVE staff
    private function ensureSeatFree(User $owner): void
    {
        User::whereKey($owner->id)->lockForUpdate()->first();

        if (User::where('owner_id', $owner->id)->where('is_active', true)->count() >= $owner->maxStaff()) {
            throw ValidationException::withMessages([
                'name' => 'Aapke ' . $owner->planName() . ' plan me max ' . $owner->maxStaff() . ' active staff ho sakte hain.',
            ]);
        }
    }
}