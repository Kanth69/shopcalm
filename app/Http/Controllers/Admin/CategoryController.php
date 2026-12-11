<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function __construct(
        protected ImageOptimizerService $imageOptimizer
    ) {}
    private function checkSuperAdmin(): void
    {
        $user = auth('admin')->user() ?? auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized. Only Admin or Super Admin can manage product categories.');
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->checkSuperAdmin();

        $search = $request->input('search');
        $status = $request->input('status');

        $categories = Category::query()
            ->withCount('products')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->latest()
            ->paginate(10);

        return view('admin.categories.index', compact('categories', 'search', 'status'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->checkSuperAdmin();
        return view('admin.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoryRequest $request)
    {
        $this->checkSuperAdmin();
        $validated = $request->validated();

        if (empty($validated['slug'])) {
             $validated['slug'] = Str::slug($validated['name']);
        }

        if ($request->hasFile('image')) {
            $imagePath = $this->imageOptimizer->optimizeAndStore($request->file('image'), 'categories', 600);
            $validated['image'] = $imagePath;
        }

        Category::create($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        $this->checkSuperAdmin();
        return view('admin.categories.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoryRequest $request, Category $category)
    {
        $this->checkSuperAdmin();
        $validated = $request->validated();

        if (empty($validated['slug'])) {
             $validated['slug'] = Str::slug($validated['name']);
        }

        if ($request->hasFile('image')) {
            // Delete old image
            if ($category->image) {
                Storage::disk(\App\Support\Media::disk())->delete($category->image);
            }

            $imagePath = $this->imageOptimizer->optimizeAndStore($request->file('image'), 'categories', 600);
            $validated['image'] = $imagePath;
        }

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Category $category)
    {
        $this->checkSuperAdmin();
        if ($category->image) {
            Storage::disk(\App\Support\Media::disk())->delete($category->image);
        }

        $category->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully.'
            ]);
        }

        return redirect()->route('admin.categories.index')->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Category deleted successfully.']);
    }
}
