@extends('customer.account.layout')

@section('title', 'My Reviews')

@section('account_content')

{{-- Hero Banner --}}
<div class="card border-0 shadow-sm rounded-4 mb-3 mb-md-4 overflow-hidden"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
    <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width: 48px; height: 48px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <i class="bi bi-star-fill text-white fs-4"></i>
            </div>
            <div>
                <h5 class="fw-bold text-white mb-0.5" style="font-size: clamp(1.1rem, 3vw, 1.3rem);">My Reviews</h5>
                <p class="text-white-50 small mb-0" style="font-size: 0.8rem;">Your product feedback &amp; ratings</p>
            </div>
        </div>
        <a href="{{ route('shop') }}" class="btn btn-outline-light rounded-pill px-3.5 py-2 fw-semibold btn-sm d-inline-flex align-items-center justify-content-center gap-1.5 w-100 w-sm-auto" style="font-size: 0.8rem;">
            <i class="bi bi-bag"></i> <span>Shop &amp; Review</span>
        </a>
    </div>
</div>

@if($reviews->isNotEmpty())
    <div class="d-flex flex-column gap-3 gap-md-4 mb-4" id="reviews-list">
        @foreach($reviews as $review)
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="account-review-row-{{ $review->id }}"
             style="background: #ffffff; border: 1.5px solid #e2e8f0 !important; transition: all 0.3s ease;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex align-items-start gap-3 flex-wrap">

                    {{-- Rating Circle --}}
                    <div class="rounded-3 d-flex flex-column align-items-center justify-content-center flex-shrink-0"
                         style="width:60px; height:60px; background: {{ $review->rating >= 4 ? 'linear-gradient(135deg,#d1fae5,#a7f3d0)' : ($review->rating == 3 ? 'linear-gradient(135deg,#fef3c7,#fde68a)' : 'linear-gradient(135deg,#fee2e2,#fca5a5)') }};">
                        <span class="fw-bold fs-5" style="color:{{ $review->rating >= 4 ? '#065f46' : ($review->rating == 3 ? '#92400e' : '#991b1b') }};">{{ $review->rating }}</span>
                        <i class="bi bi-star-fill small" style="color:{{ $review->rating >= 4 ? '#065f46' : ($review->rating == 3 ? '#92400e' : '#991b1b') }};"></i>
                    </div>

                    {{-- Review Info --}}
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            @if($review->product)
                                <a href="{{ route('product.show', $review->product->slug) }}"
                                   class="fw-bold text-dark text-decoration-none"
                                   style="font-size: 0.95rem;">
                                    {{ $review->product->name }}
                                </a>
                            @else
                                <span class="fw-bold text-secondary" style="font-size: 0.95rem;">
                                    Product (Archived/Removed)
                                </span>
                            @endif
                            @if($review->status == 'Approved')
                                <span class="badge rounded-pill px-2 py-1 fw-bold" style="background:#d1fae5; color:#065f46; font-size:0.7rem;">
                                    <i class="bi bi-check-circle me-1"></i>Approved
                                </span>
                            @else
                                <span class="badge rounded-pill px-2 py-1 fw-bold" style="background:#fef3c7; color:#92400e; font-size:0.7rem;">
                                    <i class="bi bi-clock me-1"></i>Pending
                                </span>
                            @endif
                        </div>

                        {{-- Star display --}}
                        <div class="text-warning mb-1" style="font-size: 0.85rem; letter-spacing:1px;">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                            @endfor
                        </div>

                        @if($review->title)
                        <p class="fw-semibold text-secondary mb-1" style="font-size:0.875rem;">
                            "{{ $review->title }}"
                        </p>
                        @endif

                        @if($review->body ?? $review->comment ?? null)
                        <p class="text-muted small mb-1" style="font-size:0.82rem; line-height:1.5;">
                            {{ Str::limit($review->body ?? $review->comment, 120) }}
                        </p>
                        @endif

                        <span class="text-muted" style="font-size:0.75rem;">
                            <i class="bi bi-calendar3 me-1"></i>{{ $review->created_at->format('d M, Y') }}
                        </span>
                    </div>

                    {{-- Delete Action --}}
                    <div class="flex-shrink-0 ms-auto">
                        <div class="d-flex align-items-center gap-2">
                            @if($review->status !== 'Approved')
                                <span class="text-muted small d-none d-sm-inline-flex align-items-center gap-1" style="font-size:0.75rem;">
                                    <i class="bi bi-clock-history"></i> Submitted
                                </span>
                            @endif
                            <button type="button"
                                    class="btn btn-sm btn-light text-danger border rounded-pill px-3 fw-semibold"
                                    style="font-size:0.78rem;"
                                    onclick="confirmDeleteAccountReview({{ $review->id }}, '{{ route('reviews.destroy', $review) }}', this)">
                                <i class="bi bi-trash me-1"></i>Delete
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        @endforeach
    </div>

    @if($reviews->hasPages())
    <div class="mt-4">
        {{ $reviews->links() }}
    </div>
    @endif

@else
    @include('customer.account.components.empty-state', [
        'icon'        => 'bi-star',
        'title'       => 'No Reviews Yet',
        'message'     => "You haven't written any reviews yet. Share your experience with products you've bought!",
        'button_text' => 'Review a Product',
        'button_url'  => route('shop')
    ])
@endif

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDeleteAccountReview(id, deleteUrl, btnElement) {
    Swal.fire({
        title: 'Delete Review?',
        text: 'This review will be permanently deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel'
    }).then(result => {
        if (result.isConfirmed) executeAccountReviewDelete(id, deleteUrl, btnElement);
    });
}

function executeAccountReviewDelete(id, deleteUrl, btnElement) {
    btnElement.disabled = true;
    btnElement.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>';

    const formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('_method', 'DELETE');

    fetch(deleteUrl, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: formData
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Failed to delete review.');
        return data;
    })
    .then(data => {
        const row = document.getElementById('account-review-row-' + id);
        if (row) {
            row.style.transition = 'all 0.35s ease';
            row.style.opacity   = '0';
            row.style.transform = 'translateX(20px)';
            setTimeout(() => {
                row.remove();
                const list = document.getElementById('reviews-list');
                if (list && list.querySelectorAll('[id^="account-review-row-"]').length === 0) {
                    list.innerHTML = `
                        <div class="card border-0 shadow-sm rounded-4 text-center py-5 p-4 bg-white">
                            <i class="bi bi-star display-4 text-muted opacity-25"></i>
                            <h6 class="mt-3 fw-bold text-dark">No Reviews Yet</h6>
                            <p class="text-muted small mb-3">You have no reviews at this time.</p>
                            <div>
                                <a href="{{ route('shop') }}" class="btn btn-primary rounded-pill px-4 btn-sm fw-semibold">Review a Product</a>
                            </div>
                        </div>
                    `;
                }
            }, 350);
        }
        Swal.fire({ icon: 'success', title: 'Deleted!', text: data.message || 'Review deleted.', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
    })
    .catch(err => {
        btnElement.disabled = false;
        btnElement.innerHTML = '<i class="bi bi-trash me-1"></i>Delete';
        const raw = (err && err.message) ? String(err.message) : '';
        const isOffline = !navigator.onLine || /failed to fetch|load failed|networkerror|network request failed/i.test(raw);
        Swal.fire({ icon: 'error', title: isOffline ? 'Connection Problem' : 'Error', text: isOffline ? 'Looks like you are offline. Please check your internet connection and try again.' : (raw || 'Failed to delete review. Please try again.') });
    });
}
</script>
@endpush

@endsection
