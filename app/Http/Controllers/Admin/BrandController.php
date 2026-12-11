<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function __construct(
        protected ImageOptimizerService $imageOptimizer
    ) {}
    private function checkSuperAdmin(): void
    {
        $user = auth('admin')->user() ?? auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized access. Only Admin or Super Admin can manage brands.');
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->checkSuperAdmin();

        $search = $request->input('search');
        $categoryId = $request->input('category_id');
        $status = $request->input('status');

        $brands = Brand::with('category')
            ->withCount('products')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('slug', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, function ($query, $categoryId) {
                return $query->where('category_id', $categoryId);
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                return $query->where('status', (bool) $status);
            })
            ->latest()
            ->paginate(10);

        $categories = Category::where('status', 'Active')->orderBy('name')->get();

        return view('admin.brands.index', compact('brands', 'categories', 'search', 'categoryId', 'status'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->checkSuperAdmin();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        return view('admin.brands.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BrandRequest $request)
    {
        $this->checkSuperAdmin();
        $validated = $request->validated();

        $cleanName = trim($validated['name']);
        if (Brand::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanName)])->exists()) {
            return back()->withInput()->withErrors(['name' => "Brand '{$cleanName}' already exists (case-insensitive duplicate check)."]);
        }
        $validated['name'] = $cleanName;

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        // Handle duplicate slug
        $originalSlug = $validated['slug'];
        $count = 1;
        while (Brand::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count;
            $count++;
        }

        if ($request->hasFile('logo')) {
            $logoPath = $this->imageOptimizer->optimizeAndStore($request->file('logo'), 'brands', 600);
            $validated['logo'] = $logoPath;
        }

        Brand::create($validated);

        return redirect()->route('admin.brands.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Brand created successfully.']);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Brand $brand)
    {
        $this->checkSuperAdmin();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        return view('admin.brands.edit', compact('brand', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BrandRequest $request, Brand $brand)
    {
        $this->checkSuperAdmin();
        $validated = $request->validated();

        $cleanName = trim($validated['name']);
        if (Brand::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanName)])->where('id', '!=', $brand->id)->exists()) {
            return back()->withInput()->withErrors(['name' => "Brand '{$cleanName}' already exists (case-insensitive duplicate check)."]);
        }
        $validated['name'] = $cleanName;

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        // Handle duplicate slug
        $originalSlug = $validated['slug'];
        $count = 1;
        while (Brand::where('slug', $validated['slug'])->where('id', '!=', $brand->id)->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count;
            $count++;
        }

        if ($request->hasFile('logo')) {
            if ($brand->logo) {
                Storage::disk(\App\Support\Media::disk())->delete($brand->logo);
            }

            $logoPath = $this->imageOptimizer->optimizeAndStore($request->file('logo'), 'brands', 600);
            $validated['logo'] = $logoPath;
        }

        $brand->update($validated);

        return redirect()->route('admin.brands.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Brand updated successfully.']);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Brand $brand)
    {
        $this->checkSuperAdmin();
        if ($brand->logo) {
            Storage::disk(\App\Support\Media::disk())->delete($brand->logo);
        }

        $brand->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Brand deleted successfully.'
            ]);
        }

        return redirect()->route('admin.brands.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Brand deleted successfully.']);
    }
}
