<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    protected function getAdminUser()
    {
        return auth('admin')->user() ?? auth()->user();
    }

    protected function scopedReviewsQuery()
    {
        $user = $this->getAdminUser();
        $query = ProductReview::query();
        if ($user && !$user->isSuperAdmin()) {
            $query->whereHas('product.seller', fn($sq) => $sq->visibleToAdmin($user));
        }
        return $query;
    }

    protected function authorizeReview(ProductReview $review): void
    {
        $user = $this->getAdminUser();
        if ($user && $user->isSuperAdmin()) {
            return;
        }
        $review->loadMissing('product.seller');
        if (!$user || !$review->product?->seller?->isAccessibleByAdmin($user)) {
            abort(403, 'Unauthorized. Review does not belong to your assigned sellers.');
        }
    }

    public function index(Request $request)
    {
        $baseQuery = $this->scopedReviewsQuery();
        $query = (clone $baseQuery)->with(['product', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('review', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('user', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $reviews = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'all'      => (clone $baseQuery)->count(),
            'pending'  => (clone $baseQuery)->where('status', 'Pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'Approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'Rejected')->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'stats'));
    }

    public function update(Request $request, ProductReview $review)
    {
        $this->authorizeReview($review);
        $request->validate(['status' => 'required|in:Approved,Rejected']);
        $review->update(['status' => $request->status]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Review updated to {$request->status}.",
                'status'  => $request->status
            ]);
        }

        return back()->with('success', 'Review status updated.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:product_reviews,id',
            'action' => 'required|in:approve,reject,delete'
        ]);

        $ids = $this->scopedReviewsQuery()->whereIn('id', $request->ids)->pluck('id')->toArray();
        $action = $request->action;

        if ($action === 'approve') {
            ProductReview::whereIn('id', $ids)->update(['status' => 'Approved']);
            $msg = count($ids) . ' review(s) approved successfully.';
        } elseif ($action === 'reject') {
            ProductReview::whereIn('id', $ids)->update(['status' => 'Rejected']);
            $msg = count($ids) . ' review(s) rejected successfully.';
        } elseif ($action === 'delete') {
            ProductReview::whereIn('id', $ids)->delete();
            $msg = count($ids) . ' review(s) deleted successfully.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg
        ]);
    }

    public function destroy(Request $request, ProductReview $review)
    {
        $this->authorizeReview($review);
        $review->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Review deleted successfully.'
            ]);
        }

        return back()->with('success', 'Review deleted successfully.');
    }
}
