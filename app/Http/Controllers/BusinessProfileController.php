<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Support\IndianStates;
use Illuminate\Validation\Rule;
use App\Models\Store;

class BusinessProfileController extends Controller
{
    public function edit(Request $request): View
    {
        abort_if($request->user()->isStaff(), 403);
        $profile = $request->user()->businessProfile
            ?? new BusinessProfile([
                'name'           => \App\Models\Store::whereKey($request->user()->currentStoreId())->value('name'),
                'invoice_prefix' => 'INV',
            ]);

        return view('business-profile.edit', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_if($request->user()->isStaff(), 403);
        $request->merge(['gstin' => strtoupper(trim((string) $request->input('gstin')))]);
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'owner_name'     => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'email'          => ['nullable', 'email', 'max:255'],
            'address'        => ['nullable', 'string', 'max:1000'],
            'city'           => ['nullable', 'string', 'max:255'],
            'state'          => ['nullable', 'required_if:gst_registered,1', Rule::in(IndianStates::LIST)],
            'pincode'        => ['nullable', 'string', 'max:10'],
            'gst_registered' => ['nullable', 'boolean'],
            'gstin'          => ['nullable', 'required_if:gst_registered,1', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'invoice_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-]+$/'],
            'invoice_footer' => ['nullable', 'string', 'max:1000'],
            'logo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo'    => ['nullable', 'boolean'],
        ], [
            'name.required'           => 'Business name zaroori hai.',
            'email.email'             => 'Sahi email address daalo.',
            'state.required_if'       => 'GST registered business ke liye State chunna zaroori hai.',
            'state.in'                => 'List me se State chuno.',
            'gstin.required_if'       => 'GST registered business ke liye GSTIN daalna zaroori hai.',
            'gstin.regex'             => 'GSTIN ka format galat hai (jaise 24ABCDE1234F1Z5).',
            'invoice_prefix.required' => 'Invoice prefix zaroori hai.',
            'invoice_prefix.regex'    => 'Invoice prefix me sirf letters, numbers aur - allowed hai.',
            'invoice_prefix.max'      => 'Invoice prefix 10 characters se zyada nahi ho sakta.',
            'logo.image'              => 'Logo ek image file honi chahiye.',
            'logo.mimes'              => 'Logo sirf jpg, png ya webp ho sakta hai.',
            'logo.max'                => 'Logo 1 MB se chhota hona chahiye.',
            'logo.uploaded'           => 'Logo upload nahi hua. File chhoti karke dobara try karo.',
        ]);

        $data['gst_registered'] = $request->boolean('gst_registered');
        $data['gstin'] = $data['gst_registered'] ? ($data['gstin'] ?: null) : null;

        $profile = $request->user()->businessProfile;

        if ($request->hasFile('logo')) {
            if ($profile?->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        } elseif ($request->boolean('remove_logo') && $profile?->logo_path) {
            Storage::disk('public')->delete($profile->logo_path);
            $data['logo_path'] = null;
        }

        unset($data['logo'], $data['remove_logo']);

        $request->user()->businessProfile()->updateOrCreate([], $data);

        Store::whereKey($request->user()->currentStoreId())->update(['name' => $data['name']]);

        return redirect()
            ->route('business-profile.edit')
            ->with('status', 'saved');
    }
}
