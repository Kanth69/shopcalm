<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageOptimizerService;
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
        $brands = Brand::orderBy('name')->get();

        return view('seller.products.create', compact('categories', 'brands', 'profile'));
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

        $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'category_id'       => ['required', 'exists:categories,id'],
            'brand_id'          => ['nullable', 'exists:brands,id'],
            'sku'               => ['nullable', 'string', 'max:100', 'unique:products,sku'],
            'seller_sku'        => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description'       => ['nullable', 'string'],
            'mrp'               => ['required', 'numeric', 'min:0'],
            'price'             => ['required', 'numeric', 'min:0', 'lte:mrp'],
            'stock'             => ['required', 'integer', 'min:0'],
            'main_image'        => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'weight'            => ['nullable', 'numeric', 'min:0'],
            'is_replaceable'    => ['nullable', 'boolean'],
            'replacement_window_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'has_options'       => ['nullable', 'boolean'],
            'option_type'       => ['nullable', 'string', 'max:50'],
            'option_stocks'     => ['nullable', 'array'],
        ], [
            'price.lte'         => 'Selling Price cannot be higher than MRP as per marketplace compliance.',
            'main_image.required' => 'Please upload a clear product photo.',
        ]);

        $mainImagePath = null;
        if ($request->hasFile('main_image')) {
            $mainImagePath = $this->imageOptimizer->optimizeAndStore($request->file('main_image'), 'products/main');
        }

        // Generate clean SKU if omitted
        $sku = $request->sku;
        if (empty($sku)) {
            $sku = 'SC-' . strtoupper(Str::random(4)) . '-' . mt_rand(1000, 9999);
        }

        $hasOptions = $request->boolean('has_options');
        $cleanOptionStocks = null;
        $totalStock = (int) $request->stock;
        if ($hasOptions && is_array($request->option_stocks)) {
            $cleanOptionStocks = [];
            foreach ($request->option_stocks as $optKey => $optQty) {
                $qty = max(0, (int) $optQty);
                if ($qty > 0) {
                    $cleanOptionStocks[trim((string) $optKey)] = $qty;
                }
            }
            if (!empty($cleanOptionStocks)) {
                $totalStock = array_sum($cleanOptionStocks);
            } else {
                $cleanOptionStocks = null;
                $hasOptions = false;
            }
        }

        $product = Product::create([
            'seller_id'               => $profile->id,
            'submitted_by'            => $user->id,
            'category_id'             => $request->category_id,
            'brand_id'                => $request->brand_id,
            'name'                    => $request->name,
            'sku'                     => $sku,
            'seller_sku'              => $request->seller_sku,
            'short_description'       => $request->short_description,
            'description'             => $request->description,
            'mrp'                     => (float) $request->mrp,
            'price'                   => (float) $request->price,
            'cost_price'              => null, // 3P seller items use commission % rather than 1P purchase cost
            'stock'                   => $totalStock,
            'main_image'              => $mainImagePath,
            'weight'                  => (float) ($request->weight ?? 0.5),
            'status'                  => 'Pending_Approval', // Undergoes Admin quality review
            'is_replaceable'          => $request->boolean('is_replaceable', true),
            'replacement_window_days' => (int) ($request->replacement_window_days ?? 7),
            'has_options'             => $hasOptions,
            'option_type'             => $hasOptions ? $request->option_type : null,
            'option_stocks'           => $cleanOptionStocks,
        ]);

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
        $brands = Brand::orderBy('name')->get();
        $product->load(['latestRejectionReason']);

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

        $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'category_id'       => ['required', 'exists:categories,id'],
            'brand_id'          => ['nullable', 'exists:brands,id'],
            'sku'               => ['required', 'string', 'max:100', "unique:products,sku,{$product->id}"],
            'seller_sku'        => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description'       => ['nullable', 'string'],
            'mrp'               => ['required', 'numeric', 'min:0'],
            'price'             => ['required', 'numeric', 'min:0', 'lte:mrp'],
            'stock'             => ['required', 'integer', 'min:0'],
            'main_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'weight'            => ['nullable', 'numeric', 'min:0'],
            'is_replaceable'    => ['nullable', 'boolean'],
            'replacement_window_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'has_options'       => ['nullable', 'boolean'],
            'option_type'       => ['nullable', 'string', 'max:50'],
            'option_stocks'     => ['nullable', 'array'],
        ]);

        $hasOptions = $request->boolean('has_options');
        $cleanOptionStocks = null;
        $totalStock = (int) $request->stock;
        if ($hasOptions && is_array($request->option_stocks)) {
            $cleanOptionStocks = [];
            foreach ($request->option_stocks as $optKey => $optQty) {
                $qty = max(0, (int) $optQty);
                if ($qty > 0) {
                    $cleanOptionStocks[trim((string) $optKey)] = $qty;
                }
            }
            if (!empty($cleanOptionStocks)) {
                $totalStock = array_sum($cleanOptionStocks);
            } else {
                $cleanOptionStocks = null;
                $hasOptions = false;
            }
        }

        $updateData = [
            'category_id'             => $request->category_id,
            'brand_id'                => $request->brand_id,
            'name'                    => $request->name,
            'sku'                     => $request->sku,
            'seller_sku'              => $request->seller_sku,
            'short_description'       => $request->short_description,
            'description'             => $request->description,
            'mrp'                     => (float) $request->mrp,
            'price'                   => (float) $request->price,
            'stock'                   => $totalStock,
            'weight'                  => (float) ($request->weight ?? $product->weight),
            'is_replaceable'          => $request->boolean('is_replaceable', true),
            'replacement_window_days' => (int) ($request->replacement_window_days ?? 7),
            'has_options'             => $hasOptions,
            'option_type'             => $hasOptions ? $request->option_type : null,
            'option_stocks'           => $cleanOptionStocks,
        ];

        if ($request->hasFile('main_image')) {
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

        $msg = $needsReapproval
            ? "Product '{$product->name}' updated and sent for Admin re-approval because Title, Category, or Photo changed."
            : "Product '{$product->name}' updated successfully.";

        return redirect()->route('seller.products.index')
            ->with('success', $msg);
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
}
