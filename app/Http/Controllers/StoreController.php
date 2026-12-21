<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreController extends Controller
{
    public const MAX_STORES = 10;

    public function index(Request $request): View
    {
        $this->ownerOnly($request);

        if (! $request->user()->hasStoreFeature()) {
            return view('stores.locked');
        }

        $stores = $request->user()->stores()
            ->withCount([
                'products',
                'invoices as bills_count' => fn($query) => $query->where('status', 'active'),
            ])
            ->orderBy('id')
            ->get();

        return view('stores.index', [
            'stores'    => $stores,
            'currentId' => $request->user()->currentStoreId(),
            'max'       => self::MAX_STORES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ownerOrFail($request);

        $user = $request->user();

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'copy_from' => ['nullable', 'integer'],
        ], [
            'name.required' => 'Store ka naam zaroori hai.',
            'name.max'      => 'Store ka naam 150 characters se chhota rakho.',
        ]);

        if ($user->stores()->count() >= self::MAX_STORES) {
            throw ValidationException::withMessages([
                'name' => 'Ek account me max ' . self::MAX_STORES . ' stores ban sakte hain.',
            ]);
        }

        $store = DB::transaction(function () use ($user, $data) {
            $store = Store::create(['user_id' => $user->id, 'name' => $data['name']]);

            if (! empty($data['copy_from'])) {
                $source = Store::where('user_id', $user->id)->find($data['copy_from']);

                if ($source) {
                    $this->copyProducts($user->id, $source, $store);
                }
            }

            return $store;
        });

        // naya store turant khul jaye
        session(['current_store_id' => $store->id]);

        return redirect()
            ->route('business-profile.edit')
            ->with('status', 'Naya store ban gaya. Ab is store ka Business Profile bharo.');
    }

    public function switchStore(Request $request): RedirectResponse
    {
        $this->ownerOrFail($request);

        $data = $request->validate(['store_id' => ['required', 'integer']]);

        $store = Store::where('user_id', $request->user()->id)->findOrFail($data['store_id']);

        session(['current_store_id' => $store->id]);

        return redirect()->route('dashboard');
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

    private function copyProducts(int $ownerId, Store $from, Store $to): void
    {
        Product::where('store_id', $from->id)
            ->orderBy('id')
            ->chunkById(100, function ($products) use ($ownerId, $to) {
                foreach ($products as $p) {
                    $copy = new Product();
                    $copy->forceFill([
                        'user_id'         => $ownerId,
                        'store_id'        => $to->id,
                        'name'            => $p->name,
                        'group_name'      => $p->group_name,
                        'variant_label'   => $p->variant_label,
                        'sku'             => $p->sku,
                        'unit'            => $p->unit,
                        'price'           => $p->price,
                        'cost_price'      => $p->cost_price,
                        'stock_qty'       => 0,
                        'low_stock_alert' => $p->low_stock_alert,
                        'hsn_code'        => $p->hsn_code,
                        'gst_rate'        => $p->gst_rate,
                        'is_active'       => $p->is_active,
                        'image_path'      => $this->copyImage($p->image_path),
                    ])->save();
                }
            });
    }

    // photo ki alag copy, taaki ek store me photo badalne se dusre ki na toote
    private function copyImage(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $new = 'products/' . Str::uuid() . '.jpg';

        return Storage::disk('public')->copy($path, $new) ? $new : null;
    }
}
