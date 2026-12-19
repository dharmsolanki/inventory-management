<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\IndianStates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $customers = $request->user()->customers()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', compact('customers', 'q'));
    }

    public function create(Request $request): View
    {
        return view('customers.create', [
            'customer'      => new Customer(),
            'gstRegistered' => $this->gstRegistered($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->customers()->create($this->validated($request));

        return redirect()->route('customers.index')->with('status', 'Customer added.');
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->ownerOrFail($request, $customer);

        return view('customers.edit', [
            'customer'      => $customer,
            'gstRegistered' => $this->gstRegistered($request),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->ownerOrFail($request, $customer);

        $customer->update($this->validated($request));

        return redirect()->route('customers.index')->with('status', 'Customer updated.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->ownerOrFail($request, $customer);

        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Customer deleted.');
    }

    private function ownerOrFail(Request $request, Customer $customer): void
    {
        abort_unless($customer->user_id === $request->user()->id, 404);
    }

    private function gstRegistered(Request $request): bool
    {
        return (bool) ($request->user()->businessProfile?->gst_registered ?? false);
    }

    private function validated(Request $request): array
    {
        $rules = [
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city'    => ['nullable', 'string', 'max:255'],
            'state'   => ['nullable', Rule::in(IndianStates::LIST)],
            'pincode' => ['nullable', 'digits:6'],
        ];

        $withGstin = $this->gstRegistered($request);

        if ($withGstin) {
            $request->merge(['gstin' => strtoupper(trim((string) $request->input('gstin')))]);
            $rules['gstin'] = ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'];
        }

        $data = $request->validate($rules, [
            'phone.regex'  => 'Phone me sirf digits, + ya - daalo (7 se 20 characters).',
            'pincode.digits' => 'Pincode 6 digit ka hona chahiye.',
            'gstin.regex'  => 'GSTIN ka format galat hai.',
            'state.in'     => 'List me se state chuno.',
        ]);

        if ($withGstin) {
            $data['gstin'] = $data['gstin'] ?: null;
        }

        return $data;
    }
}