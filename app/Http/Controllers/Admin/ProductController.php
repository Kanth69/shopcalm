<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        protected ImageOptimizerService $imageOptimizer
    ) {}

    protected function getAdminUser()
    {
        return auth('admin')->user() ?? auth()->user();
    }

    protected function checkSuperAdmin(): void
    {
        $user = $this->getAdminUser();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized. Only Admin or Super Admin can manage products directly.');
        }
    }

    /**
     * Enforce seller scoping for Assigned Admin managers; Super Admin can access all (1P + 3P).
     */
    protected function authorizeProductAccess(Product $product): void
    {
        $user = $this->getAdminUser();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized.');
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        if (is_null($product->seller_id)) {
            abort(403, 'Unauthorized. Only Super Admin can access or modify ShopCalm 1P In-House products.');
        }

        $product->loadMissing('seller');
        if (!$product->seller || !$product->seller->isAccessibleByAdmin($user)) {
            abort(403, 'Unauthorized. This product belongs to a seller assigned to another Account Manager.');
        }
    }

    public function index(Request $request)
    {
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $baseQuery = Product::query();
        if (!$isSuperAdmin) {
            $baseQuery->whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        }

        $query = (clone $baseQuery)->with(['category', 'brand', 'seller.assignedAdmin', 'latestRejectionReason', 'submitter', 'approvedBy']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('seller_sku', 'like', "%{$search}%");
            });
        }

        // Filters
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('owner_type') && $isSuperAdmin) {
            if ($request->owner_type === 'in_house') {
                $query->whereNull('seller_id');
            } elseif ($request->owner_type === 'marketplace') {
                $query->whereNotNull('seller_id');
            }
        }
        if ($request->filled('assigned_admin_id') && $isSuperAdmin) {
            if ($request->assigned_admin_id === 'unassigned') {
                $query->whereHas('seller', fn($sq) => $sq->whereNull('assigned_admin_id'));
            } else {
                $query->whereHas('seller', fn($sq) => $sq->where('assigned_admin_id', (int) $request->assigned_admin_id));
            }
        }
        if ($request->filled('creator_type')) {
            if ($request->creator_type === 'seller') {
                $query->whereHas('submitter', fn($uq) => $uq->where('role_id', User::ROLE_SELLER));
            } elseif ($request->creator_type === 'admin') {
                $query->whereHas('submitter', fn($uq) => $uq->where('role_id', User::ROLE_ADMIN));
            } elseif ($request->creator_type === 'super_admin') {
                $query->where(function ($cq) {
                    $cq->whereNull('submitted_by')
                       ->orWhereHas('submitter', fn($uq) => $uq->where('role_id', User::ROLE_SUPER_ADMIN));
                });
            }
        }
        if ($request->input('stock_filter') === 'low') {
            $query->where('stock', '<=', 5);
        }
        if ($request->filled('seller_filter')) {
            if ($request->seller_filter === 'in_house' && $isSuperAdmin) {
                $query->whereNull('seller_id');
            } elseif ($request->seller_filter !== 'in_house') {
                $query->where('seller_id', (int) $request->seller_filter);
            }
        } elseif ($request->filled('submitted_by')) {
            if ($request->submitted_by === 'in_house' && $isSuperAdmin) {
                $query->whereNull('seller_id');
            } elseif ($request->submitted_by !== 'in_house') {
                $query->where('submitted_by', $request->submitted_by);
            }
        }

        // Sorting
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'oldest': $query->oldest(); break;
            case 'price_low': $query->orderBy('price', 'asc'); break;
            case 'price_high': $query->orderBy('price', 'desc'); break;
            default: $query->latest(); break;
        }

        $products = $query->paginate(10)->withQueryString();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $brands = Brand::where('status', 1)->orderBy('name')->get();
        $sellers = \App\Models\SellerProfile::with('authorizedBrands:id')->visibleToAdmin($adminUser)->where('status', 'approved')->orderBy('shop_name')->get();
        $adminManagers = $isSuperAdmin
            ? User::whereIn('role_id', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])->where('status', 'Active')->orderBy('name')->get()
            : collect();

        $totalCount = (clone $baseQuery)->count();
        $activeCount = (clone $baseQuery)->where('status', 'Active')->count();
        $pendingCount = (clone $baseQuery)->where('status', 'Pending_Approval')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'Rejected')->count();
        $inactiveCount = (clone $baseQuery)->where('status', 'Inactive')->count();

        $inHouseCount = $isSuperAdmin ? (clone $baseQuery)->whereNull('seller_id')->count() : 0;
        $marketplaceCount = (clone $baseQuery)->whereNotNull('seller_id')->count();
        $lowStockCount = (clone $baseQuery)->where('stock', '<=', 5)->count();
        $sellerSubmittedCount = (clone $baseQuery)->whereHas('submitter', fn($uq) => $uq->where('role_id', User::ROLE_SELLER))->count();
        $adminCreatedCount = (clone $baseQuery)->where(function ($cq) {
            $cq->whereNull('submitted_by')
               ->orWhereHas('submitter', fn($uq) => $uq->whereIn('role_id', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN]));
        })->count();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'brands',
            'sellers',
            'adminManagers',
            'isSuperAdmin',
            'totalCount',
            'activeCount',
            'pendingCount',
            'rejectedCount',
            'inactiveCount',
            'inHouseCount',
            'marketplaceCount',
            'lowStockCount',
            'sellerSubmittedCount',
            'adminCreatedCount'
        ));
    }

    /**
     * Approve a pending product and make it live on the storefront.
     */
    public function approve(Request $request, Product $product)
    {
        $this->authorize('approve-products');
        $this->authorizeProductAccess($product);

        // Ensure 3P marketplace seller has completed Stage 2 Pickup Address, Bank & PAN before products go Live
        if ($product->seller && !$product->seller->hasCompletedKyc()) {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'Seller KYC / Pickup Address Incomplete',
                'message' => "Cannot publish '{$product->name}' yet because seller '{$product->seller->shop_name}' has not completed their Stage 2 Pickup Address, Bank, and PAN.",
            ]);
        }

        $updateData = [
            'status'           => 'Active',
            'rejection_reason' => null,
            'approved_by'      => $this->getAdminUser()?->id,
            'approved_at'      => now(),
        ];
        if ($request->filled('price')) {
            $updateData['price'] = (float) $request->price;
        }
        if (is_null($product->seller_id) && $request->filled('cost_price')) {
            $updateData['cost_price'] = (float) $request->cost_price;
        }

        // Prevent 1P In-House products from going Live without a Cost Price
        if (is_null($product->seller_id)) {
            $effectiveCost = $updateData['cost_price'] ?? $product->cost_price;
            $effectivePrice = $updateData['price'] ?? $product->price;
            if (is_null($effectiveCost) || (float) $effectiveCost <= 0) {
                return back()->with('toast', [
                    'type'    => 'error',
                    'title'   => 'Cost Price Required',
                    'message' => 'In-House ShopCalm products must have a valid Cost Price before going Live.',
                ]);
            }
            if ((float) $effectivePrice <= (float) $effectiveCost) {
                return back()->with('toast', [
                    'type'    => 'error',
                    'title'   => 'Margin Warning',
                    'message' => 'Selling Price must be greater than Cost Price for In-House products.',
                ]);
            }
        }

        $product->update($updateData);

        $product->rejectionReasons()->where('status', 'active')->update(['status' => 'resolved']);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Product Approved',
            'message' => "Product '{$product->name}' is now approved and live on the storefront.",
        ]);
    }

    /**
     * Reject a product with mandatory feedback reason.
     */
    public function reject(Request $request, Product $product)
    {
        $this->authorize('approve-products');
        $this->authorizeProductAccess($product);

        $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Please provide a clear reason for rejecting this product.',
            'rejection_reason.min'      => 'Rejection reason must be at least 5 characters.',
        ]);

        $product->update([
            'status'           => 'Rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        $product->rejectionReasons()->create([
            'rejected_by' => $this->getAdminUser()?->id,
            'reason'      => $request->rejection_reason,
            'status'      => 'active',
        ]);

        return back()->with('toast', [
            'type'    => 'info',
            'title'   => 'Product Rejected',
            'message' => "Product '{$product->name}' has been marked as rejected and feedback sent to the seller.",
        ]);
    }

    public function create()
    {
        $this->checkSuperAdmin();
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();
        $sellers = \App\Models\SellerProfile::with('authorizedBrands:id')->visibleToAdmin($adminUser)->where('status', 'approved')->orderBy('shop_name')->get();

        if (!$isSuperAdmin && $sellers->isEmpty()) {
            return redirect()->route('admin.products.index')->with('toast', [
                'type'    => 'error',
                'title'   => 'No Assigned Sellers',
                'message' => 'You currently have no approved sellers assigned to you. Ask Super Admin to assign a seller first.',
            ]);
        }

        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $brands = Brand::where('status', 1)->orderBy('name')->get();
        return view('admin.products.create', compact('categories', 'brands', 'sellers', 'isSuperAdmin'));
    }

    public function store(ProductRequest $request)
    {
        $this->checkSuperAdmin();
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $validated = $request->validated();

        if ($request->filled('brand_id') && !Brand::where('id', $request->input('brand_id'))->where('status', 1)->exists()) {
            return back()->withInput()->withErrors(['brand_id' => 'Please select a valid active global brand.']);
        }

        $sellerId = $request->filled('seller_id') ? (int) $request->input('seller_id') : null;
        if ($isSuperAdmin) {
            $productType = $request->input('product_type');
            if ($productType === '1p') {
                $sellerId = null;
            } elseif ($productType === '3p' && !$sellerId) {
                return back()->withInput()->withErrors(['seller_id' => 'Please select a 3P Seller for Marketplace 3P products.']);
            }
        }
        if (!$isSuperAdmin) {
            if (!$sellerId || !\App\Models\SellerProfile::visibleToAdmin($adminUser)->where('id', $sellerId)->exists()) {
                abort(403, 'Unauthorized. You can only create products for sellers assigned to you.');
            }
        }
        $validated['seller_id'] = $sellerId;
        $validated['product_type'] = $sellerId ? '3p' : '1p';

        if ($sellerId && $request->filled('brand_id')) {
            $isAuthorizedBrand = \App\Models\SellerProfile::where('id', $sellerId)
                ->whereHas('authorizedBrands', fn($q) => $q->where('brands.id', (int) $request->input('brand_id'))->where('brands.status', 1))
                ->exists();
            if (!$isAuthorizedBrand) {
                return back()->withInput()->withErrors(['brand_id' => 'This 3P seller is not authorized to list under the selected brand. Leave Brand blank for Own Shop / Generic or authorize the brand on the Seller profile first.']);
            }
        }

        $validated['slug'] = !empty($validated['slug']) ? $validated['slug'] : Str::slug($validated['name']);

        // Handle duplicate slug
        $originalSlug = $validated['slug'];
        $count = 1;
        while (Product::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count;
            $count++;
        }

        if ($request->hasFile('main_image')) {
            $validated['main_image'] = $this->imageOptimizer->optimizeAndStore($request->file('main_image'), 'products/main');
        }

        $validated['mrp'] = $request->filled('mrp') ? (float)$request->mrp : null;
        $validated['cost_price'] = $request->filled('cost_price') ? (float)$request->cost_price : null;
        $validated['price'] = $request->filled('price') ? (float)$request->price : 0;

        if (is_null($sellerId)) {
            if (is_null($validated['cost_price']) || $validated['cost_price'] <= 0) {
                return back()->withInput()->withErrors(['cost_price' => 'Cost Price is required for ShopCalm In-House products to prevent loss/negative margins.']);
            }
            if ($validated['price'] <= $validated['cost_price']) {
                return back()->withInput()->withErrors(['price' => 'Selling Price must be greater than Cost Price for ShopCalm In-House products.']);
            }
        }

        $validated['status'] = $validated['status'] ?? 'Active';
        $validated['is_replaceable'] = $request->boolean('is_replaceable');
        $validated['replacement_window_days'] = $validated['is_replaceable'] ? ($request->input('replacement_window_days', 7) ?: 7) : 0;
        $validated['submitted_by'] = $this->getAdminUser()?->id;
        if ($validated['status'] === 'Active') {
            $validated['approved_by'] = $this->getAdminUser()?->id;
            $validated['approved_at'] = now();
        }
        $validated['featured'] = $request->has('featured');
        $validated['trending'] = $request->has('trending');
        $validated['has_options'] = $request->boolean('has_options');

        if ($validated['has_options'] && $request->filled('option_keys') && $request->filled('option_values')) {
            $keys = $request->input('option_keys', []);
            $values = $request->input('option_values', []);
            $existingImages = $request->input('option_existing_images', []);
            $stocksMap = [];
            $optionImagesMap = [];

            foreach ($keys as $idx => $keyName) {
                $trimmedKey = trim($keyName);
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
                        $trimmedKey = trim($keys[$idx] ?? '');
                        if ($trimmedKey !== '') {
                            $path = $this->imageOptimizer->optimizeAndStore($file, 'products/variants');
                            $optionImagesMap[$trimmedKey] = $path;
                        }
                    }
                }
            }

            // Also map by primary color name for quick lookup
            foreach ($optionImagesMap as $k => $imgPath) {
                if (str_contains($k, ' - ')) {
                    $colorPart = trim(explode(' - ', $k, 2)[0] ?? '');
                    if ($colorPart !== '' && !isset($optionImagesMap[$colorPart])) {
                        $optionImagesMap[$colorPart] = $imgPath;
                    }
                }
            }

            $validated['option_stocks'] = $stocksMap;
            $validated['option_images'] = !empty($optionImagesMap) ? $optionImagesMap : null;
            if (!empty($stocksMap)) {
                $validated['stock'] = array_sum($stocksMap);
            }
        } elseif (!$validated['has_options']) {
            $validated['option_stocks'] = null;
            $validated['option_images'] = null;
            $validated['option_type'] = null;
        }

        $product = Product::create($validated);

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $image) {
                $path = $this->imageOptimizer->optimizeAndStore($image, 'products/gallery');
                $product->galleryImages()->create(['image' => $path]);
            }
        }

        return redirect()->route('admin.products.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Product created successfully.']);
    }

    public function show(Product $product, \App\Services\OfferService $offerService)
    {
        $this->authorizeProductAccess($product);
        $product->load([
            'category',
            'brand',
            'seller.assignedAdmin',
            'submitter',
            'approvedBy',
            'galleryImages',
            'reviews.user',
            'stockMovements.createdBy',
            'rejectionReasons.rejector',
        ]);
        $product = $offerService->applyOfferDiscountToProduct($product);
        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $this->checkSuperAdmin();
        $this->authorizeProductAccess($product);
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();
        $sellers = \App\Models\SellerProfile::with('authorizedBrands:id')->visibleToAdmin($adminUser)->where('status', 'approved')->orderBy('shop_name')->get();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $brands = Brand::where('status', 1)->orderBy('name')->get();
        $product->load('galleryImages');
        return view('admin.products.edit', compact('product', 'categories', 'brands', 'sellers', 'isSuperAdmin'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->checkSuperAdmin();
        $this->authorizeProductAccess($product);
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $validated = $request->validated();

        if ($request->filled('brand_id') && !Brand::where('id', $request->input('brand_id'))->where('status', 1)->exists()) {
            return back()->withInput()->withErrors(['brand_id' => 'Please select a valid active global brand.']);
        }

        if ($isSuperAdmin && ($request->has('product_type') || $request->has('seller_id'))) {
            $productType = $request->input('product_type');
            if ($productType === '1p') {
                $validated['seller_id'] = null;
            } elseif ($productType === '3p' && !$request->filled('seller_id')) {
                return back()->withInput()->withErrors(['seller_id' => 'Please select a 3P Seller for Marketplace 3P products.']);
            } else {
                $validated['seller_id'] = $request->filled('seller_id') ? (int) $request->input('seller_id') : null;
            }
        } elseif (!$isSuperAdmin) {
            $targetSellerId = $request->filled('seller_id') ? (int) $request->input('seller_id') : (int) $product->seller_id;
            if (!\App\Models\SellerProfile::visibleToAdmin($adminUser)->where('id', $targetSellerId)->exists()) {
                abort(403, 'Unauthorized seller assignment.');
            }
            $validated['seller_id'] = $targetSellerId;
        }
        $effectiveSellerId = array_key_exists('seller_id', $validated) ? $validated['seller_id'] : $product->seller_id;
        $validated['product_type'] = $effectiveSellerId ? '3p' : '1p';

        if ($effectiveSellerId && $request->filled('brand_id')) {
            $isAuthorizedBrand = \App\Models\SellerProfile::where('id', $effectiveSellerId)
                ->whereHas('authorizedBrands', fn($q) => $q->where('brands.id', (int) $request->input('brand_id'))->where('brands.status', 1))
                ->exists();
            if (!$isAuthorizedBrand) {
                return back()->withInput()->withErrors(['brand_id' => 'This 3P seller is not authorized to list under the selected brand. Leave Brand blank for Own Shop / Generic or authorize the brand on the Seller profile first.']);
            }
        }
        $validated['slug'] = !empty($validated['slug']) ? $validated['slug'] : Str::slug($validated['name']);

        // Handle duplicate slug
        $originalSlug = $validated['slug'];
        $count = 1;
        while (Product::where('slug', $validated['slug'])->where('id', '!=', $product->id)->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count;
            $count++;
        }

        if ($request->hasFile('main_image')) {
            if ($product->main_image) {
                Storage::disk(\App\Support\Media::disk())->delete($product->main_image);
            }
            $validated['main_image'] = $this->imageOptimizer->optimizeAndStore($request->file('main_image'), 'products/main');
        }

        $validated['mrp'] = $request->filled('mrp') ? (float)$request->mrp : null;
        $validated['cost_price'] = $request->filled('cost_price') ? (float)$request->cost_price : null;
        $validated['price'] = $request->filled('price') ? (float)$request->price : (float)$product->price;

        if (is_null($effectiveSellerId)) {
            if (is_null($validated['cost_price']) || $validated['cost_price'] <= 0) {
                return back()->withInput()->withErrors(['cost_price' => 'Cost Price is required for ShopCalm In-House products to prevent loss/negative margins.']);
            }
            if ($validated['price'] <= $validated['cost_price']) {
                return back()->withInput()->withErrors(['price' => 'Selling Price must be greater than Cost Price for ShopCalm In-House products.']);
            }
        }

        $validated['status'] = $validated['status'] ?? $product->status;
        $validated['is_replaceable'] = $request->boolean('is_replaceable');
        $validated['replacement_window_days'] = $validated['is_replaceable'] ? ($request->input('replacement_window_days', 7) ?: 7) : 0;
        $validated['submitted_by'] = $product->submitted_by ?? $this->getAdminUser()?->id;
        $validated['featured'] = $request->has('featured');
        $validated['trending'] = $request->has('trending');
        $validated['has_options'] = $request->boolean('has_options');

        if ($validated['has_options'] && $request->filled('option_keys') && $request->filled('option_values')) {
            $keys = $request->input('option_keys', []);
            $values = $request->input('option_values', []);
            $existingImages = $request->input('option_existing_images', []);
            $stocksMap = [];
            $optionImagesMap = [];

            foreach ($keys as $idx => $keyName) {
                $trimmedKey = trim($keyName);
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
                        $trimmedKey = trim($keys[$idx] ?? '');
                        if ($trimmedKey !== '') {
                            $path = $this->imageOptimizer->optimizeAndStore($file, 'products/variants');
                            $optionImagesMap[$trimmedKey] = $path;
                        }
                    }
                }
            }

            // Also map by primary color name for quick lookup
            foreach ($optionImagesMap as $k => $imgPath) {
                if (str_contains($k, ' - ')) {
                    $colorPart = trim(explode(' - ', $k, 2)[0] ?? '');
                    if ($colorPart !== '' && !isset($optionImagesMap[$colorPart])) {
                        $optionImagesMap[$colorPart] = $imgPath;
                    }
                }
            }

            $validated['option_stocks'] = $stocksMap;
            $validated['option_images'] = !empty($optionImagesMap) ? $optionImagesMap : null;
            if (!empty($stocksMap)) {
                $validated['stock'] = array_sum($stocksMap);
            }
        } elseif (!$validated['has_options']) {
            $validated['option_stocks'] = null;
            $validated['option_images'] = null;
            $validated['option_type'] = null;
        }

        $product->update($validated);

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $image) {
                $path = $this->imageOptimizer->optimizeAndStore($image, 'products/gallery');
                $product->galleryImages()->create(['image' => $path]);
            }
        }

        return redirect()->route('admin.products.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Product updated successfully.']);
    }

    public function destroy(Request $request, Product $product)
    {
        $this->authorizeProductAccess($product);
        $product->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Product deleted successfully.'
            ]);
        }

        return redirect()->route('admin.products.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Product deleted successfully.']);
    }

    public function deleteGalleryImage($id)
    {
        $this->checkSuperAdmin();
        $image = ProductImage::with('product.seller')->findOrFail($id);
        if ($image->product) {
            $this->authorizeProductAccess($image->product);
        }
        Storage::disk(\App\Support\Media::disk())->delete($image->image);
        $image->delete();

        return response()->json(['success' => 'Gallery image deleted successfully.']);
    }
}
