@forelse($products as $product)
    <div class="col d-flex">
        @include('customer.components.product-card', ['product' => $product])
    </div>
@empty
    <div class="col-12 text-center py-5">
        <img src="{{ \App\Support\Media::stickerUrl('shopcalm-no-results.webp') }}" alt="No products found" class="mx-auto d-block mb-3" style="width: 155px; max-width: 100%; height: auto;">
        <h3 class="mt-2 fw-bold">No exact matches</h3>
        <p class="text-muted">Try adjusting your filters to find what you're looking for.</p>
        <button type="button" class="btn btn-primary rounded-pill px-4 mt-2" onclick="clearAllFilters()">Clear All Filters</button>
    </div>
@endforelse
