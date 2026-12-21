<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q     = trim((string) $request->query('q'));
        $group = trim((string) $request->query('group'));

        $products = $request->user()->products()
            ->when($group !== '', fn ($query) => $query->where('group_name', $group))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('sku', 'like', "%{$q}%")
                      ->orWhere('barcode', 'like', "%{$q}%")
                      ->orWhere('group_name', 'like', "%{$q}%")
                      ->orWhere('variant_label', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'q'        => $q,
            'group'    => $group,
            'groups'   => $this->groupNames($request),
        ]);
    }

    public function create(Request $request): View
    {
        $product = new Product([
            'unit'      => 'pcs',
            'is_active' => true,
            'gst_rate'  => 0,
        ]);

        // "+ Variant": kisi product ki copy se shuru
        if ($fromId = $request->query('from')) {
            $src = $request->user()->products()->find($fromId);

            if ($src) {
                $base = $src->group_name ?: $src->name;

                $product->fill([
                    'name'            => $base,
                    'group_name'      => $src->group_name,
                    'unit'            => $src->unit,
                    'price'           => $src->price,
                    'low_stock_alert' => $src->low_stock_alert,
                    'hsn_code'        => $src->hsn_code,
                    'gst_rate'        => $src->gst_rate,
                ]);
            }
        }

        return view('products.create', [
            'product'       => $product,
            'gstRegistered' => $this->gstRegistered($request),
            'groups'        => $this->groupNames($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['image_path'] = $this->storeImage($request);

        try {
            DB::transaction(function () use ($request, $data) {
                $product = $request->user()->products()->create($data);

                if ($product->stock_qty > 0) {
                    $product->stockMovements()->create([
                        'user_id'       => $request->user()->id,
                        'type'          => 'opening',
                        'qty'           => $product->stock_qty,
                        'balance_after' => $product->stock_qty,
                        'note'          => 'Opening stock',
                    ]);
                }
            });
        } catch (\Throwable $e) {
            if ($data['image_path']) {
                Storage::disk('public')->delete($data['image_path']);
            }
            throw $e;
        }

        return redirect()->route('products.index')->with('status', 'Product added.');
    }

    public function edit(Request $request, Product $product): View
    {
        $this->ownerOrFail($request, $product);

        return view('products.edit', [
            'product'       => $product,
            'gstRegistered' => $this->gstRegistered($request),
            'groups'        => $this->groupNames($request),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->ownerOrFail($request, $product);

        $data = $this->validated($request, $product);
        $old  = $product->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request);
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        $product->update($data);

        if (array_key_exists('image_path', $data) && $old) {
            Storage::disk('public')->delete($old);
        }

        return redirect()->route('products.index')->with('status', 'Product updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->ownerOrFail($request, $product);

        // SKU free for reuse. Barcode aur photo rehte hain (purane bills ke liye).
        $product->update(['sku' => null]);
        $product->delete();

        return redirect()->route('products.index')->with('status', 'Product deleted.');
    }

    private function ownerOrFail(Request $request, Product $product): void
    {
        abort_unless($request->user()->owns($product), 404);
    }

    private function gstRegistered(Request $request): bool
    {
        return (bool) ($request->user()->businessProfile?->gst_registered ?? false);
    }

    private function groupNames(Request $request)
    {
        return $request->user()->products()
            ->whereNotNull('group_name')
            ->distinct()
            ->orderBy('group_name')
            ->pluck('group_name');
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        try {
            return ImageStore::saveProductImage($request->file('image'));
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'image' => 'Photo process nahi ho payi. Doosri photo try karo.',
            ]);
        }
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $userId = $request->user()->id;

        $rules = [
            'name'            => ['required', 'string', 'max:255'],
            'group_name'      => ['nullable', 'string', 'max:100'],
            'variant_label'   => ['nullable', 'string', 'max:100'],
            'image'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image'    => ['nullable', 'boolean'],
            'sku'             => ['nullable', 'string', 'max:50',
                                  Rule::unique('products', 'sku')->where('store_id', $request->user()->currentStoreId())->ignore($product?->id)],
            'unit'            => ['required', Rule::in(Product::UNITS)],
            'price'           => ['required', 'numeric', 'min:0', 'max:9999999'],
            'low_stock_alert' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'hsn_code'        => ['nullable', 'string', 'max:10'],
            'gst_rate'        => ['nullable', Rule::in(Product::GST_RATES)],
            'is_active'       => ['nullable', 'boolean'],
        ];

        if (! $product) {
            $rules['stock_qty'] = ['nullable', 'numeric', 'min:0', 'max:9999999'];
        }

        $data = $request->validate($rules, [
            'name.required'       => 'Product ka naam zaroori hai.',
            'group_name.max'      => 'Group naam 100 characters se chhota rakho.',
            'variant_label.max'   => 'Variant label 100 characters se chhota rakho.',
            'price.required'      => 'Selling price zaroori hai.',
            'price.numeric'       => 'Price number me daalo.',
            'sku.unique'          => 'Ye SKU pehle se kisi aur product me hai.',
            'unit.in'             => 'List me se unit chuno.',
            'gst_rate.in'         => 'List me se GST rate chuno.',
            'image.image'         => 'File ek photo honi chahiye.',
            'image.mimes'         => 'Photo sirf jpg, png ya webp ho sakti hai.',
            'image.max'           => 'Photo 4 MB se chhoti honi chahiye.',
            'image.uploaded'      => 'Photo upload nahi hui. 4 MB se chhoti file try karo.',
        ]);

        unset($data['image'], $data['remove_image']);

        $data['low_stock_alert'] = $data['low_stock_alert'] ?? 0;
        $data['is_active']       = $request->boolean('is_active');

        if (! $product) {
            $data['stock_qty'] = $data['stock_qty'] ?? 0;
        }

        if ($this->gstRegistered($request)) {
            $data['gst_rate'] = $data['gst_rate'] ?? 0;
        } else {
            $data['gst_rate'] = 0;
            $data['hsn_code'] = null;
        }

        return $data;
    }
}