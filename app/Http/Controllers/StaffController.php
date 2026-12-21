<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public const MAX_STAFF = 20;

    public function index(Request $request): View
    {
        $this->ownerOnly($request);

        $user = $request->user();

        if (! $user->hasStoreFeature()) {
            return view('stores.locked');
        }

        return view('staff.index', [
            'staff'      => User::where('owner_id', $user->id)->orderByDesc('id')->get(),
            'stores'     => $user->stores()->orderBy('id')->get(['id', 'name']),
            'storeNames' => $user->stores()->pluck('name', 'id'),
            'max'        => self::MAX_STAFF,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ownerOrFail($request);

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

        if (! $user->stores()->whereKey($data['store_id'])->exists()) {
            throw ValidationException::withMessages(['store_id' => 'List me se store chuno.']);
        }

        if (User::where('owner_id', $user->id)->count() >= self::MAX_STAFF) {
            throw ValidationException::withMessages([
                'name' => 'Max ' . self::MAX_STAFF . ' staff ban sakte hain.',
            ]);
        }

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

        return redirect()->route('staff.index')->with('status', 'Staff ban gaya. Email aur password unhe de do.');
    }

    public function toggle(Request $request, User $staff): RedirectResponse
    {
        $this->ownerOrFail($request);

        abort_unless((int) $staff->owner_id === (int) $request->user()->id, 404);

        $staff->is_active = ! $staff->is_active;
        $staff->save();

        return redirect()->route('staff.index')
            ->with('status', $staff->is_active ? 'Staff activate ho gaya.' : 'Staff deactivate ho gaya.');
    }

    private function ownerOnly(Request $request): void
    {
        abort_if($request->user()->isStaff(), 403);
    }

    private function ownerOrFail(Request $request): void
    {
        $this->ownerOnly($request);

        abort_unless($request->user()->hasStoreFeature(), 403);
    }
}