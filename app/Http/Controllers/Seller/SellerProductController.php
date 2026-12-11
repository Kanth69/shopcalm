<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageOptimizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerProductController extends Controller
{
    public function __construct(
        protected ImageOptimizerService $imageOptimizer
    ) {}

    protected function getSellerProfile()
    {
        $user = Auth::guard('seller')->user();
        return $user->sellerProfile;
    }

    /**
     * Display seller catalog products.
     */
    public function index(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = Product::where('seller_id', $sellerId)
            ->with(['category', 'brand', 'latestRejectionReason']);

        // Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'Active') {
                $query->where('status', 'Active');
            } elseif ($status === 'Pending_Approval') {
                $query->where('status', 'Pending_Approval');
            } elseif ($status === 'Rejected') {
                $query->where('status', 'Rejected');
            } elseif ($status === 'low_stock') {
                $query->where('stock', '<=', 5);
            }
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        $activeCount = Product::where('seller_id', $sellerId)->where('status', 'Active')->count();
        $pendingCount = Product::where('seller_id', $sellerId)->where('status', 'Pending_Approval')->count();
        $rejectedCount = Product::where('seller_id', $sellerId)->where('status', 'Rejected')->count();
        $totalCount = Product::where('seller_id', $sellerId)->count();

        return view('seller.products.index', compact(
            'products',
            'activeCount',
            'pendingCount',
            'rejectedCount',
            'totalCount',
            'profile'
        ));
    }

    /**
     * Show form to add new product (locked until Stage 2 KYC is filled).
     */
    public function create(): View|RedirectResponse
    {
        $profile = $this->getSellerProfile();
        if (!$profile || !$profile->hasCompletedKyc()) {
            return redirect()->route('seller.profile')->with('warning', 'Please complete your Pickup Address, Bank Account, and PAN details (takes 2 mins) to unlock Product Uploads!');
        }

        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $brands = $profile->authorizedBrands()->where('brands.status', 1)->orderBy('brands.name')->get();

        return view('seller.products.create', compact('categories', 'brands', 'profile'));
    }

    /**
     * Validate Seller product create/update submission (Admin-parity fields, commission-wise).
     */
    protected function validateProductRequest(Request $request, ?Product $product = null): array
    {
        $isUpdate = $product !== null;

        return $request->validate([
            'name'                    => ['required', 'string', 'max:255'],
            'category_id'             => ['required', 'exists:categories,id'],
            'brand_id'                => ['nullable', 'exists:brands,id'],
            'sku'                     => [$isUpdate ? 'required' : 'nullable', 'string', 'max:100', 'unique:products,sku' . ($isUpdate ? ",{$product->id}" : '')],
            'seller_sku'              => ['nullable', 'string', 'max:100'],
            'short_description'       => ['nullable', 'string', 'max:500'],
            'description'             => ['nullable', 'string'],
            'video_url'               => ['nullable', 'string', 'max:3000'],
            'mrp'                     => ['required', 'numeric', 'min:0'],
            'price'                   => ['required', 'numeric', 'min:0', 'lte:mrp'],
            'stock'                   => ['required', 'integer', 'min:0'],
            'main_image'              => [$isUpdate ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp,jfif,avif', 'max:10240'],
            'gallery_images'          => ['nullable', 'array'],
            'gallery_images.*'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,jfif,avif', 'max:10240'],
            'weight'                  => ['nullable', 'numeric', 'min:0'],
            'length'                  => ['nullable', 'numeric', 'min:0'],
            'width'                   => ['nullable', 'numeric', 'min:0'],
            'height'                  => ['nullable', 'numeric', 'min:0'],
            'hsn_code'                => ['nullable', 'string', 'max:20'],
            'tax_rate'                => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_replaceable'          => ['nullable', 'boolean'],
            'replacement_window_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'has_options'             => ['nullable', 'boolean'],
            'option_type'             => ['nullable', 'string', 'max:50'],
            'option_keys'             => ['nullable', 'array'],
            'option_values'           => ['nullable', 'array'],
            'option_existing_images'  => ['nullable', 'array'],
            'option_image_files'      => ['nullable', 'array'],
            'option_image_files.*'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,jfif,avif', 'max:10240'],
            'option_stocks'           => ['nullable', 'array'],
        ], [
            'price.lte'           => 'Selling Price cannot be higher than MRP as per marketplace compliance.',
            'main_image.required' => 'Please upload a primary product photo.',
        ]);
    }

    /**
     * Parse dynamic variant matrix (Admin parity) or legacy option_stocks input into clean arrays.
     */
    protected function extractOptionsAndStock(Request $request): array
    {
        $hasOptions = $request->boolean('has_options');
        $totalStock = max(0, (int) $request->input('stock', 0));

        if (!$hasOptions) {
            return [
                'has_options'   => false,
                'option_type'   => null,
                'option_stocks' => null,
                'option_images' => null,
                'stock'         => $totalStock,
            ];
        }

        $stocksMap = [];
        $optionImagesMap = [];

        if ($request->filled('option_keys') && is_array($request->input('option_keys'))) {
            $keys = $request->input('option_keys', []);
            $values = $request->input('option_values', []);
            $existingImages = $request->input('option_existing_images', []);

            foreach ($keys as $idx => $keyName) {
                $trimmedKey = trim((string) $keyName);
                if ($trimmedKey !== '') {
                    $stocksMap[$trimmedKey] = max(0, (int) ($values[$idx] ?? 0));
                    if (!empty($existingImages[$idx])) {
                        $optionImagesMap[$trimmedKey] = $existingImages[$idx];
                    }
                }
            }

            if ($request->hasFile('option_image_files')) {
                foreach ($request->file('option_image_files') as $idx => $file) {
                    if ($file && $file->isValid()) {
                        $trimmedKey = trim((string) ($keys[$idx] ?? ''));
                        if ($trimmedKey !== '') {
                            $optionImagesMap[$trimmedKey] = $this->imageOptimizer->optimizeAndStore($file, 'products/variants');
                        }
                    }
                }
            }

            foreach ($optionImagesMap as $k => $imgPath) {
                if (str_contains($k, ' - ')) {
                    $colorPart = trim(explode(' - ', $k, 2)[0] ?? '');
                    if ($colorPart !== '' && !isset($optionImagesMap[$colorPart])) {
                        $optionImagesMap[$colorPart] = $imgPath;
                    }
                }
            }
        } elseif (is_array($request->input('option_stocks'))) {
            foreach ($request->input('option_stocks') as $optKey => $optQty) {
                $qty = max(0, (int) $optQty);
                $trimmedKey = trim((string) $optKey);
                if ($trimmedKey !== '' && $qty > 0) {
                    $stocksMap[$trimmedKey] = $qty;
                }
            }
        }

        if (empty($stocksMap)) {
            return [
                'has_options'   => false,
                'option_type'   => null,
                'option_stocks' => null,
                'option_images' => null,
                'stock'         => $totalStock,
            ];
        }

        return [
            'has_options'   => true,
            'option_type'   => $request->input('option_type') ?: 'size',
            'option_stocks' => $stocksMap,
            'option_images' => !empty($optionImagesMap) ? $optionImagesMap : null,
            'stock'         => array_sum($stocksMap),
        ];
    }

    /**
     * Save uploaded gallery photos to storage and link them to the product.
     */
    protected function storeGalleryImages(Request $request, Product $product): void
    {
        if (!$request->hasFile('gallery_images')) {
            return;
        }

        foreach ($request->file('gallery_images') as $image) {
            if ($image && $image->isValid()) {
                $path = $this->imageOptimizer->optimizeAndStore($image, 'products/gallery');
                $product->galleryImages()->create(['image' => $path]);
            }
        }
    }

    /**
     * Store new seller product (blocked until Stage 2 KYC is filled).
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->getSellerProfile();
        if (!$profile || !$profile->hasCompletedKyc()) {
            return redirect()->route('seller.profile')->with('warning', 'Please complete your Pickup Address, Bank Account, and PAN details before adding products.');
        }

        $user = Auth::guard('seller')->user();
        $this->validateProductRequest($request);

        if ($request->filled('brand_id') && !$profile->authorizedBrands()->where('brands.status', 1)->where('brands.id', (int) $request->brand_id)->exists()) {
            return back()->withInput()->withErrors(['brand_id' => 'You are not authorized to list products under this brand. Leave Brand blank for Own Shop / Generic or request Super Admin authorization.']);
        }

        $mainImagePath = $request->hasFile('main_image')
            ? $this->imageOptimizer->optimizeAndStore($request->file('main_image'), 'products/main')
            : null;

        $sku = trim((string) $request->input('sku'));
        if ($sku === '') {
            $sku = 'SC-' . strtoupper(Str::random(4)) . '-' . mt_rand(1000, 9999);
        }

        $slugBase = Str::slug($request->name) ?: 'product';
        $slug = $slugBase;
        $suffix = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $suffix++;
        }

        $optionPayload = $this->extractOptionsAndStock($request);
        $isReplaceable = $request->boolean('is_replaceable');

        $product = Product::create([
            'seller_id'               => $profile->id,
            'product_type'            => '3p',
            'submitted_by'            => $user->id,
            'category_id'             => $request->category_id,
            'brand_id'                => $request->brand_id ?: null,
            'name'                    => $request->name,
            'slug'                    => $slug,
            'sku'                     => strtoupper($sku),
            'seller_sku'              => $request->filled('seller_sku') ? strtoupper(trim($request->seller_sku)) : null,
            'short_description'       => $request->short_description,
            'description'             => $request->description,
            'video_url'               => $request->video_url,
            'mrp'                     => (float) $request->mrp,
            'price'                   => (float) $request->price,
            'cost_price'              => null, // 3P seller items sell commission-wise rather than 1P purchase cost
            'stock'                   => $optionPayload['stock'],
            'main_image'              => $mainImagePath,
            'weight'                  => (float) ($request->input('weight') ?? 0.5),
            'length'                  => $request->filled('length') ? (float) $request->length : 15.0,
            'width'                   => $request->filled('width') ? (float) $request->width : 10.0,
            'height'                  => $request->filled('height') ? (float) $request->height : 5.0,
            'hsn_code'                => $request->hsn_code,
            'tax_rate'                => $request->filled('tax_rate') ? (float) $request->tax_rate : 18.0,
            'status'                  => 'Pending_Approval',
            'is_replaceable'          => $isReplaceable,
            'replacement_window_days' => $isReplaceable ? ((int) $request->input('replacement_window_days', 7) ?: 7) : 0,
            'has_options'             => $optionPayload['has_options'],
            'option_type'             => $optionPayload['option_type'],
            'option_stocks'           => $optionPayload['option_stocks'],
            'option_images'           => $optionPayload['option_images'],
        ]);

        $this->storeGalleryImages($request, $product);

        return redirect()->route('seller.products.index')
            ->with('success', "Product '{$product->name}' submitted for review! Our ShopCalm team will verify and make it live shortly.");
    }

    /**
     * Show form to edit seller product.
     */
    public function edit(Product $product): View|RedirectResponse
    {
        $profile = $this->getSellerProfile();

        if ($product->seller_id !== $profile->id) {
            abort(403, 'Unauthorized access to this product.');
        }

        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $brands = $profile->authorizedBrands()->where('brands.status', 1)->orderBy('brands.name')->get();
        $product->load(['latestRejectionReason', 'galleryImages']);

        return view('seller.products.edit', compact('product', 'categories', 'brands', 'profile'));
    }

    /**
     * Update seller product.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $profile = $this->getSellerProfile();

        if ($product->seller_id !== $profile->id) {
            abort(403, 'Unauthorized access to this product.');
        }

        $this->validateProductRequest($request, $product);
        if ($request->filled('brand_id') && !$profile->authorizedBrands()->where('brands.status', 1)->where('brands.id', (int) $request->brand_id)->exists()) {
            return back()->withInput()->withErrors(['brand_id' => 'You are not authorized to list products under this brand. Leave Brand blank for Own Shop / Generic or request Super Admin authorization.']);
        }
        $optionPayload = $this->extractOptionsAndStock($request);
        $isReplaceable = $request->boolean('is_replaceable');

        $updateData = [
            'product_type'            => '3p',
            'category_id'             => $request->category_id,
            'brand_id'                => $request->brand_id ?: null,
            'name'                    => $request->name,
            'sku'                     => strtoupper(trim($request->sku)),
            'seller_sku'              => $request->filled('seller_sku') ? strtoupper(trim($request->seller_sku)) : null,
            'short_description'       => $request->short_description,
            'description'             => $request->description,
            'video_url'               => $request->video_url,
            'mrp'                     => (float) $request->mrp,
            'price'                   => (float) $request->price,
            'stock'                   => $optionPayload['stock'],
            'weight'                  => (float) ($request->input('weight') ?? $product->weight),
            'length'                  => $request->filled('length') ? (float) $request->length : $product->length,
            'width'                   => $request->filled('width') ? (float) $request->width : $product->width,
            'height'                  => $request->filled('height') ? (float) $request->height : $product->height,
            'hsn_code'                => $request->hsn_code,
            'tax_rate'                => $request->filled('tax_rate') ? (float) $request->tax_rate : $product->tax_rate,
            'is_replaceable'          => $isReplaceable,
            'replacement_window_days' => $isReplaceable ? ((int) $request->input('replacement_window_days', 7) ?: 7) : 0,
            'has_options'             => $optionPayload['has_options'],
            'option_type'             => $optionPayload['option_type'],
            'option_stocks'           => $optionPayload['option_stocks'],
            'option_images'           => $optionPayload['option_images'],
        ];

        if ($request->hasFile('main_image')) {
            if ($product->main_image) {
                Storage::disk(\App\Support\Media::disk())->delete($product->main_image);
            }
            $updateData['main_image'] = $this->imageOptimizer->optimizeAndStore($request->file('main_image'), 'products/main');
        }

        // If product was rejected, re-submitting changes status back to Pending_Approval.
        // If an Active product has its Title, Category, or Main Image altered, require Admin re-approval (price/stock stays instant).
        $needsReapproval = ($product->status === 'Active') && (
            trim($request->name) !== trim($product->name)
            || (int) $request->category_id !== (int) $product->category_id
            || $request->hasFile('main_image')
        );

        if ($product->status === 'Rejected' || $needsReapproval) {
            $updateData['status'] = 'Pending_Approval';
            $updateData['rejection_reason'] = null;
            $updateData['approved_by'] = null;
            $updateData['approved_at'] = null;
            $product->rejectionReasons()->where('status', 'active')->update(['status' => 'resolved']);
        }

        $product->update($updateData);
        $this->storeGalleryImages($request, $product);

        $msg = $needsReapproval
            ? "Product '{$product->name}' updated and sent for Admin re-approval because Title, Category, or Main Photo changed."
            : "Product '{$product->name}' updated successfully.";

        return redirect()->route('seller.products.index')
            ->with('success', $msg);
    }

    /**
     * Delete a gallery image belonging to one of this Seller's products.
     */
    public function deleteGalleryImage($id): JsonResponse
    {
        $profile = $this->getSellerProfile();
        $image = ProductImage::with('product')->findOrFail($id);

        if (!$image->product || (int) $image->product->seller_id !== (int) $profile->id) {
            abort(403, 'Unauthorized access to this gallery image.');
        }

        Storage::disk(\App\Support\Media::disk())->delete($image->image);
        $image->delete();

        return response()->json(['success' => true, 'message' => 'Gallery image deleted successfully.']);
    }

    /**
     * Delete seller product.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $profile = $this->getSellerProfile();

        if ($product->seller_id !== $profile->id) {
            abort(403, 'Unauthorized access to this product.');
        }

        $product->delete();

        return redirect()->route('seller.products.index')
            ->with('success', "Product '{$product->name}' has been deleted.");
    }

    /**
     * Quick Stock & Low-Stock Inventory Manager for Seller.
     */
    public function stockIndex(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = Product::where('seller_id', $sellerId)
            ->with(['category', 'brand']);

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        if ($request->input('filter') === 'low') {
            $query->where('stock', '<=', 5);
        } elseif ($request->input('filter') === 'out') {
            $query->where('stock', '<=', 0);
        }

        $products = $query->orderBy('stock', 'asc')->paginate(20)->withQueryString();
        $lowStockCount = Product::where('seller_id', $sellerId)->where('stock', '>', 0)->where('stock', '<=', 5)->count();
        $outOfStockCount = Product::where('seller_id', $sellerId)->where('stock', '<=', 0)->count();

        return view('seller.products.stock', compact('profile', 'products', 'lowStockCount', 'outOfStockCount'));
    }

    /**
     * Inline quick stock update for simple (non-variant) seller products.
     */
    public function stockUpdate(Request $request, Product $product): RedirectResponse
    {
        $profile = $this->getSellerProfile();
        if ($product->seller_id !== $profile->id) {
            abort(403, 'Unauthorized access to this product.');
        }

        if ($product->has_options) {
            return back()->with('warning', "'{$product->name}' uses variant options. Please update variant-wise stock in Edit Product.");
        }

        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $product->update(['stock' => (int) $validated['stock']]);

        return back()->with('success', "Stock for '{$product->name}' updated to {$validated['stock']} units.");
    }
}
