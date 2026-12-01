<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementType;
use App\Enums\StockSource;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockManagementController extends Controller
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    private function getAdminUser()
    {
        return Auth::guard('admin')->user() ?? Auth::user();
    }

    private function checkSuperAdmin(): void
    {
        $user = $this->getAdminUser();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized access. Only Admin or Super Admin has permission to manage Stock & Inventory.');
        }
    }

    private function scopedProductsQuery()
    {
        $user = $this->getAdminUser();
        $query = Product::query();
        if ($user && !$user->isSuperAdmin()) {
            $query->whereHas('seller', fn($sq) => $sq->visibleToAdmin($user));
        }
        return $query;
    }

    private function authorizeStockProduct(Product $product): void
    {
        $this->checkSuperAdmin();
        $user = $this->getAdminUser();
        if ($user->isSuperAdmin()) {
            return;
        }
        if (is_null($product->seller_id)) {
            abort(403, 'Unauthorized. Only Super Admin can manage ShopCalm 1P In-House stock.');
        }
        $product->loadMissing('seller');
        if (!$product->seller || !$product->seller->isAccessibleByAdmin($user)) {
            abort(403, 'Unauthorized. This product belongs to a seller outside your assigned account scope.');
        }
    }

    public function dashboard(Request $request)
    {
        $this->checkSuperAdmin();

        $baseQuery = $this->scopedProductsQuery();
        $query = (clone $baseQuery)->with(['category', 'brand']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filtering by stock status
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->where('stock', '<=', 5)->where('stock', '>', 0);
            } elseif ($request->stock_status === 'out') {
                $query->where('stock', '=', 0);
            }
        }

        // Filtering by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->latest('updated_at')->paginate(15)->withQueryString();

        // High level stats for the header
        $stats = [
            'total_products' => (clone $baseQuery)->count(),
            'total_stock' => (clone $baseQuery)->sum('stock'),
            'low_stock' => (clone $baseQuery)->where('stock', '<=', 5)->where('stock', '>', 0)->count(),
            'out_of_stock' => (clone $baseQuery)->where('stock', '=', 0)->count(),
            'total_value' => (clone $baseQuery)->sum(DB::raw('stock * price')),
        ];

        return view('admin.stock.dashboard', compact('products', 'stats'));
    }

    public function show(Product $product)
    {
        $this->authorizeStockProduct($product);

        $product->load(['category', 'brand', 'stockMovements.createdBy']);
        $movements = $product->stockMovements()->latest()->paginate(10);

        return view('admin.stock.show', compact('product', 'movements'));
    }

    public function history(Request $request)
    {
        $this->checkSuperAdmin();
        $user = $this->getAdminUser();

        $query = StockMovement::with(['product', 'createdBy', 'reference']);
        if ($user && !$user->isSuperAdmin()) {
            $query->whereHas('product.seller', fn($sq) => $sq->visibleToAdmin($user));
        }

        if ($request->filled('search')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('movement_type', $request->type);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $movements = $query->latest()->paginate(15)->withQueryString();

        return view('admin.stock.history', compact('movements'));
    }

    public function addStockForm(Product $product)
    {
        $this->authorizeStockProduct($product);

        if ($product->status !== 'Active') {
            return redirect()->route('admin.stock.dashboard')->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => 'Inactive products cannot receive stock.']);
        }

        $product->load(['category', 'brand']);
        return view('admin.stock.add', compact('product'));
    }

    public function addStock(Request $request, Product $product)
    {
        $this->authorizeStockProduct($product);

        $request->validate([
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $adminId = Auth::guard('admin')->id() ?? Auth::id();
            $this->stockService->addStock($product, $request->quantity, $request->notes, $adminId);
            return redirect()->route('admin.stock.dashboard')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => "Successfully added {$request->quantity} stock to {$product->name}."]);
        } catch (\Exception $e) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        }
    }

    public function reduceStockForm(Product $product)
    {
        $this->authorizeStockProduct($product);

        $product->load(['category', 'brand']);
        return view('admin.stock.reduce', compact('product'));
    }

    public function reduceStock(Request $request, Product $product)
    {
        $this->authorizeStockProduct($product);

        $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $product->stock,
            'notes' => 'required|string|max:500',
        ]);

        try {
            $newStock = $product->stock - $request->quantity;
            $adminId = Auth::guard('admin')->id() ?? Auth::id();
            $this->stockService->adjustStock($product, $newStock, $request->notes, $adminId);
            return redirect()->route('admin.stock.dashboard')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => "Successfully reduced stock for {$product->name} by {$request->quantity}."]);
        } catch (\Exception $e) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        }
    }

    public function adjustStockForm(Product $product)
    {
        $this->authorizeStockProduct($product);

        $product->load(['category', 'brand']);
        return view('admin.stock.adjust', compact('product'));
    }

    public function adjustStock(Request $request, Product $product)
    {
        $this->authorizeStockProduct($product);

        $request->validate([
            'new_stock' => 'required|integer|min:0',
            'notes' => 'required|string|max:500',
        ]);

        try {
            $adminId = Auth::guard('admin')->id() ?? Auth::id();
            $this->stockService->adjustStock($product, $request->new_stock, $request->notes, $adminId);
            return redirect()->route('admin.stock.dashboard')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => "Stock adjusted successfully for {$product->name}."]);
        } catch (\Exception $e) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        }
    }
}
