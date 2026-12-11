<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductStockAlert;
use App\Services\SearchService;
use App\Services\OfferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductController extends BaseApiController
{
    protected $searchService;
    protected $offerService;

    public function __construct(SearchService $searchService, OfferService $offerService)
    {
        $this->searchService = $searchService;
        $this->offerService = $offerService;
    }

    /**
     * Unified endpoint for all product discovery (cached per query & catalog version).
     */
    public function index(Request $request)
    {
        $catalogVersion = (int) Cache::get('catalog_cache_version', 1);
        $cacheKey = 'api_v1_catalog_v' . $catalogVersion . '_' . md5($request->fullUrl());

        $responseData = Cache::remember($cacheKey, 180, function () use ($request) {
            return $this->buildCatalogIndexPayload($request);
        });

        return $this->sendResponse($responseData, 'Products retrieved successfully.');
    }

    protected function buildCatalogIndexPayload(Request $request): array
    {
        $query = Product::where('status', 'Active');

        // 1. Search Query
        if ($request->filled('search')) {
            $searchResult = $this->searchService->search($request->input('search'));
            $query = $searchResult['query'];
        }

        // 2. Offer/Collection Filtering
        $activeOffer = null;
        if ($request->filled('offer') || $request->filled('offer_id')) {
            $offerQueryBuilder = Offer::live()->with('targets');
            if ($request->filled('offer_id')) {
                $offer = $offerQueryBuilder->where('id', $request->input('offer_id'))->first();
            } else {
                $offer = $offerQueryBuilder->where('slug', $request->input('offer'))->first();
            }

            if ($offer) {
                $rawImg = $offer->banner_image;
                $imageUrl = !empty($rawImg) ? (str_starts_with($rawImg, 'http') ? $rawImg : \App\Support\Media::url(ltrim($rawImg, '/'))) : null;
                $rawMob = $offer->mobile_banner_image;
                $mobUrl = !empty($rawMob) ? (str_starts_with($rawMob, 'http') ? $rawMob : \App\Support\Media::url(ltrim($rawMob, '/'))) : null;
                $activeOffer = [
                    'id'                  => $offer->id,
                    'name'                => $offer->title,
                    'title'               => $offer->title,
                    'slug'                => $offer->slug,
                    'description'         => $offer->description,
                    'banner_image'        => $imageUrl,
                    'mobile_banner_image' => $mobUrl,
                    'image'               => $mobUrl ?: $imageUrl,
                    'theme_color'   => $offer->theme_color ?? '#6366f1',
                    'badge_text'    => $offer->badge_text,
                    'offer_type'    => $offer->type,
                    'type'          => $offer->type,
                    'discount_type' => $offer->discount_type,
                    'discount_value'=> (float) $offer->discount_value,
                    'end_date'      => $offer->end_time ? $offer->end_time->toISOString() : null,
                ];

                if ($offer->targets->isNotEmpty()) {
                    $targetCatIds = $offer->targets->where('target_type', 'CATEGORY')->pluck('target_id')->filter()->toArray();
                    $targetBrandIds = $offer->targets->where('target_type', 'BRAND')->pluck('target_id')->filter()->toArray();
                    $targetProductIds = $offer->targets->where('target_type', 'PRODUCT')->pluck('target_id')->filter()->toArray();

                    $query->where(function ($q) use ($targetCatIds, $targetBrandIds, $targetProductIds) {
                        if (!empty($targetCatIds)) $q->orWhereIn('category_id', $targetCatIds);
                        if (!empty($targetBrandIds)) $q->orWhereIn('brand_id', $targetBrandIds);
                        if (!empty($targetProductIds)) $q->orWhereIn('id', $targetProductIds);
                    });
                }
            }
        }

        // 3. Category & Brand Filtering (Support arrays or single slugs/ids, and category_id alias)
        $categoryInput = $request->input('category') ?? $request->input('category_id');
        if (!empty($categoryInput)) {
            $categories = (array) $categoryInput;
            $query->whereHas('category', function ($q) use ($categories) {
                $q->whereIn('slug', $categories)->orWhereIn('id', $categories);
            });
        }

        if ($request->filled('brand')) {
            $brands = (array) $request->input('brand');
            $query->whereHas('brand', function ($q) use ($brands) {
                $q->whereIn('slug', $brands)->orWhereIn('id', $brands);
            });
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', (int) $request->input('seller_id'));
        }

        // 4. Product Type Filtering
        if ($request->filled('product_type')) {
            $query->whereIn('product_type', (array) $request->input('product_type'));
        }

        // 5. Price Range Filtering
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        // 6. Availability & Badges
        if ($request->has('availability')) {
            if ($request->input('availability') === 'in_stock') $query->where('stock', '>', 0);
            if ($request->input('availability') === 'out_of_stock') $query->where('stock', '<=', 0);
        }
        if ($request->boolean('featured')) $query->where('featured', true);
        if ($request->boolean('trending')) $query->where('trending', true);

        // 7. Rating Filter
        if ($request->filled('rating')) {
            $query->whereHas('reviews', function($q) {
                $q->where('status', 'Approved');
            }, '>=', 1)->whereRaw('(SELECT AVG(rating) FROM product_reviews WHERE product_id = products.id AND status = "Approved") >= ?', [$request->input('rating')]);
        }

        // 8. Sorting
        $sort = $request->input('sort', 'latest');
        switch ($sort) {
            case 'price_asc': $query->orderBy('price', 'asc'); break;
            case 'price_desc': $query->orderBy('price', 'desc'); break;
            case 'rating_high': $query->withAvg(['reviews' => fn($q) => $q->where('status', 'Approved')], 'rating')->orderBy('reviews_avg_rating', 'desc'); break;
            case 'discount_high': $query->latest(); break;
            case 'name_asc': $query->orderBy('name', 'asc'); break;
            case 'name_desc': $query->orderBy('name', 'desc'); break;
            default: $query->latest(); break; // 'latest'
        }

        // --- Fetch Filter Metadata ---
        $filterCategories = Category::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'slug']);

        $categoryIds = array_filter((array) ($request->input('category') ?? $request->input('category_id')));
        $filterBrandsQuery = Brand::where('status', 1);
        if (!empty($categoryIds)) {
            $filterBrandsQuery->whereHas('products', function($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds)->orWhereHas('category', function($c) use ($categoryIds) {
                    $c->whereIn('slug', $categoryIds);
                });
            });
        }
        $filterBrands = $filterBrandsQuery->orderBy('name')->get(['id', 'name', 'slug']);

        $brandIds = (array) $request->input('brand');
        $filterTypesQuery = Product::where('status', 'Active')->whereNotNull('product_type');
        if (!empty($categoryIds)) {
            $filterTypesQuery->whereHas('category', function($c) use ($categoryIds) {
                $c->whereIn('id', $categoryIds)->orWhereIn('slug', $categoryIds);
            });
        }
        if (!empty($brandIds)) {
            $filterTypesQuery->whereHas('brand', function($b) use ($brandIds) {
                $b->whereIn('id', $brandIds)->orWhereIn('slug', $brandIds);
            });
        }
        $filterProductTypes = $filterTypesQuery->distinct()->pluck('product_type');

        // 9. Execute Pagination
        $products = $query->with(['category:id,name,slug', 'brand:id,name,slug', 'seller:id,shop_name,pickup_city'])->paginate(12)->appends($request->query());

        // Apply active OfferService discounts and transform for frontend
        $this->offerService->applyOfferDiscountsToProducts($products->getCollection());
        $products->getCollection()->transform(function ($product) {
            $product->main_image_url = $product->main_image && !str_starts_with($product->main_image, 'http') ? \App\Support\Media::url($product->main_image) : ($product->main_image ?? null);
            $sellingPrice = (float) $product->price;
            $offerPrice = isset($product->sale_price) ? (float) $product->sale_price : null;
            $finalPrice = $offerPrice !== null && $offerPrice < $sellingPrice ? $offerPrice : $sellingPrice;
            $mrp = $product->mrp && $product->mrp > 0 ? (float) $product->mrp : ($sellingPrice > 0 ? round($sellingPrice * 1.25, 2) : 0.0);
            if ($mrp < $finalPrice) {
                $mrp = $finalPrice;
            }

            $discountPct = (int) ($product->offer_discount_percentage ?? 0);
            if ($mrp > $finalPrice && $mrp > 0) {
                $discountPct = max($discountPct, (int) round((($mrp - $finalPrice) / $mrp) * 100));
            }

            $product->price = $finalPrice;
            $product->selling_price = $finalPrice;
            $product->original_price = $mrp;
            $product->mrp = $mrp;
            $product->offer_price = $offerPrice;
            $product->discount_percentage = $discountPct;
            $product->you_save_amount = max(0.0, round($mrp - $finalPrice, 2));

            $isReplaceable = (bool) ($product->is_replaceable ?? false);
            $window = $isReplaceable ? (int) ($product->replacement_window_days ?? 7) : 0;
            $product->is_replaceable = $isReplaceable;
            $product->replacement_window_days = $window;
            $product->replacement_policy_badge = $isReplaceable ? "{$window} Days Replacement Only" : "Non-Returnable & Non-Replaceable";

            $product->seller_id = $product->seller_id;
            $product->seller_name = $product->seller?->shop_name ?? 'ShopCalm Retail';
            $product->seller_city = $product->seller?->pickup_city ?? 'Bengaluru';

            $product->seller_id = $product->seller_id;
        $product->seller_name = $product->seller?->shop_name ?? 'ShopCalm Retail';
        $product->seller_city = $product->seller?->pickup_city ?? 'Bengaluru';
        $product->free_shipping_min = (float) \App\Models\Setting::get('free_shipping_min', 499);

        $product->average_rating = $product->averageRating();
            return $product;
        });

        return [
            'products' => $products,
            'filters' => [
                'categories' => $filterCategories,
                'brands' => $filterBrands,
                'product_types' => $filterProductTypes,
                'price_bounds' => ['min' => 0, 'max' => 200000]
            ],
            'meta' => [
                'offer' => $activeOffer,
                'search' => $request->filled('search') ? ['original_term' => $request->input('search')] : null
            ]
        ];
    }

    /**
     * Fetch full details for a single product.
     */
    public function show($slug)
    {
        $product = Product::with(['category', 'brand', 'seller', 'galleryImages', 'reviews' => function($q) {
            $q->with('user')->where('status', 'Approved')->latest();
        }])->where(function($q) use ($slug) {
            $q->where('slug', $slug)->orWhere('id', $slug);
        })->where('status', 'Active')->first();

        if (!$product) {
            return $this->sendError('Product not found or inactive.', [], 404);
        }

        // Apply active OfferService discount
        $this->offerService->applyOfferDiscountToProduct($product);

        // Standardize Images
        $product->main_image_url = $product->main_image && !str_starts_with($product->main_image, 'http') ? \App\Support\Media::url($product->main_image) : ($product->main_image ?? null);
        $product->galleryImages->transform(function ($img) {
            $img->image_url = $img->image && !str_starts_with($img->image, 'http') ? \App\Support\Media::url($img->image) : $img->image;
            return $img;
        });

        if (!empty($product->option_images)) {
            $optImgs = is_array($product->option_images) ? $product->option_images : json_decode($product->option_images, true);
            if (is_array($optImgs)) {
                $formattedOptImgs = [];
                foreach ($optImgs as $k => $v) {
                    $formattedOptImgs[$k] = !empty($v) && !str_starts_with($v, 'http') ? \App\Support\Media::url($v) : $v;
                }
                $product->option_images = $formattedOptImgs;
            }
        }

        // Compute aggregations
        $sellingPrice = (float) $product->price;
        $offerPrice = isset($product->sale_price) ? (float) $product->sale_price : null;
        $finalPrice = $offerPrice !== null && $offerPrice < $sellingPrice ? $offerPrice : $sellingPrice;
        $mrp = $product->mrp && $product->mrp > 0 ? (float) $product->mrp : ($sellingPrice > 0 ? round($sellingPrice * 1.25, 2) : 0.0);
        if ($mrp < $finalPrice) {
            $mrp = $finalPrice;
        }

        $discountPct = (int) ($product->offer_discount_percentage ?? 0);
        if ($mrp > $finalPrice && $mrp > 0) {
            $discountPct = max($discountPct, (int) round((($mrp - $finalPrice) / $mrp) * 100));
        }

        $product->price = $finalPrice;
        $product->selling_price = $finalPrice;
        $product->original_price = $mrp;
        $product->mrp = $mrp;
        $product->offer_price = $offerPrice;
        $product->discount_percentage = $discountPct;
        $product->you_save_amount = max(0.0, round($mrp - $finalPrice, 2));

        $isReplaceable = (bool) ($product->is_replaceable ?? false);
        $window = $isReplaceable ? (int) ($product->replacement_window_days ?? 7) : 0;
        $product->is_replaceable = $isReplaceable;
        $product->replacement_window_days = $window;
        $product->replacement_policy_badge = $isReplaceable ? "{$window} Days Replacement Only" : "Non-Returnable & Non-Replaceable";
        $product->policy_description = $isReplaceable 
            ? "Free replacement within {$window} days in case of verified manufacturing defect or damage." 
            : "This item is strictly non-returnable and non-replaceable. 0% Returns policy.";

        $product->seller_id = $product->seller_id;
        $product->seller_name = $product->seller?->shop_name ?? 'ShopCalm Retail';
        $product->seller_city = $product->seller?->pickup_city ?? 'Bengaluru';
        $product->free_shipping_min = (float) \App\Models\Setting::get('free_shipping_min', 499);

        $product->average_rating = $product->averageRating();
        $product->total_reviews = $product->reviews->count();
        $product->youtube_embed_url = $product->getYoutubeEmbedUrl();
        $product->youtube_watch_url = $product->getYoutubeWatchUrl();

        $product->rating_breakdown = [
            5 => $product->ratingPercentage(5),
            4 => $product->ratingPercentage(4),
            3 => $product->ratingPercentage(3),
            2 => $product->ratingPercentage(2),
            1 => $product->ratingPercentage(1),
        ];

        // Fetch Related Products (same category)
        $relatedProducts = Product::with(['category:id,name,slug', 'brand:id,name,slug', 'seller:id,shop_name,pickup_city'])
            ->where('status', 'Active')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        $this->offerService->applyOfferDiscountsToProducts($relatedProducts);
        $relatedProducts->transform(function ($rp) {
            $rp->main_image_url = $rp->main_image && !str_starts_with($rp->main_image, 'http') ? \App\Support\Media::url($rp->main_image) : ($rp->main_image ?? null);
            $rpSellPrice = (float) $rp->price;
            $rpOfferPrice = isset($rp->sale_price) ? (float) $rp->sale_price : null;
            $rpFinalPrice = $rpOfferPrice !== null && $rpOfferPrice < $rpSellPrice ? $rpOfferPrice : $rpSellPrice;
            $rpMrp = $rp->mrp && $rp->mrp > 0 ? (float) $rp->mrp : ($rpSellPrice > 0 ? round($rpSellPrice * 1.25, 2) : 0.0);
            if ($rpMrp < $rpFinalPrice) {
                $rpMrp = $rpFinalPrice;
            }
            $rpDiscPct = (int) ($rp->offer_discount_percentage ?? 0);
            if ($rpMrp > $rpFinalPrice && $rpMrp > 0) {
                $rpDiscPct = max($rpDiscPct, (int) round((($rpMrp - $rpFinalPrice) / $rpMrp) * 100));
            }
            $rp->price = $rpFinalPrice;
            $rp->selling_price = $rpFinalPrice;
            $rp->original_price = $rpMrp;
            $rp->mrp = $rpMrp;
            $rp->offer_price = $rpOfferPrice;
            $rp->discount_percentage = $rpDiscPct;
            $rp->you_save_amount = max(0.0, round($rpMrp - $rpFinalPrice, 2));
            $rp->average_rating = $rp->averageRating();
            $rp->seller_id = $rp->seller_id;
            $rp->seller_name = $rp->seller?->shop_name ?? 'ShopCalm Retail';
            $rp->seller_city = $rp->seller?->pickup_city ?? 'Bengaluru';
            return $rp;
        });

        return $this->sendResponse([
            'product' => $product,
            'relatedProducts' => $relatedProducts
        ], 'Product details retrieved successfully.');
    }

    /**
     * Real-time search suggestions & autocomplete.
     * Searches product tags, name, category, and brand.
     */
    public function suggestions(Request $request)
    {
        $term = trim((string) ($request->input('q') ?? ($request->input('search') ?? ($request->input('query') ?? ''))));

        if (mb_strlen($term) < 1) {
            return $this->sendResponse([
                'query'       => '',
                'suggestions' => [],
                'structured'  => [],
                'products'    => [],
            ], 'No search query provided.');
        }

        $termLower = mb_strtolower($term);
        $structured = [];
        $uniqueTexts = [];

        // 1. Matches from `tags` column in `products` table
        $tagRows = Product::where('status', 'Active')
            ->whereNotNull('tags')
            ->where('tags', '!=', '')
            ->where('tags', 'like', "%{$term}%")
            ->take(15)
            ->pluck('tags');

        foreach ($tagRows as $rawTags) {
            $tags = preg_split('/[,;\n]+/', (string) $rawTags);
            foreach ($tags as $singleTag) {
                $trimmed = trim($singleTag);
                if ($trimmed !== '' && mb_stripos($trimmed, $termLower) !== false) {
                    $key = mb_strtolower($trimmed);
                    if (!isset($uniqueTexts[$key])) {
                        $uniqueTexts[$key] = true;
                        $structured[] = [
                            'text'     => $trimmed,
                            'type'     => 'tag',
                            'category' => null,
                        ];
                    }
                }
            }
        }

        // 2. Matches from Product Names
        $nameProducts = Product::where('status', 'Active')
            ->where('name', 'like', "%{$term}%")
            ->with('category:id,name')
            ->take(6)
            ->get(['id', 'name', 'slug', 'category_id', 'price', 'main_image']);

        foreach ($nameProducts as $p) {
            $key = mb_strtolower($p->name);
            if (!isset($uniqueTexts[$key])) {
                $uniqueTexts[$key] = true;
                $structured[] = [
                    'text'     => $p->name,
                    'type'     => 'product',
                    'category' => $p->category->name ?? null,
                ];
            }
        }

        // 3. Matches from Categories
        $categories = Category::where('name', 'like', "%{$term}%")
            ->take(3)
            ->pluck('name');

        foreach ($categories as $catName) {
            $key = mb_strtolower($catName);
            if (!isset($uniqueTexts[$key])) {
                $uniqueTexts[$key] = true;
                $structured[] = [
                    'text'     => $catName,
                    'type'     => 'category',
                    'category' => null,
                ];
            }
        }

        // 4. Matches from Brands
        $brands = Brand::where('name', 'like', "%{$term}%")
            ->take(3)
            ->pluck('name');

        foreach ($brands as $brandName) {
            $key = mb_strtolower($brandName);
            if (!isset($uniqueTexts[$key])) {
                $uniqueTexts[$key] = true;
                $structured[] = [
                    'text'     => $brandName,
                    'type'     => 'brand',
                    'category' => null,
                ];
            }
        }

        // Limit suggestions to top 8 items
        $structured = array_slice($structured, 0, 8);
        $suggestions = array_column($structured, 'text');

        // 5. Quick Preview Products (High-speed indexed query)
        $previewProducts = Product::where('status', 'Active')
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('tags', 'like', "%{$term}%");
            })
            ->with(['category:id,name,slug', 'brand:id,name,slug'])
            ->withAvg(['reviews' => fn($q) => $q->where('status', 'Approved')], 'rating')
            ->take(4)
            ->get(['id', 'name', 'slug', 'category_id', 'brand_id', 'price', 'mrp', 'stock', 'main_image']);

        $this->offerService->applyOfferDiscountsToProducts($previewProducts);

        $previewProductsFormatted = $previewProducts->map(function ($p) {
            $img = $p->main_image ?? null;
            if ($img && !str_starts_with($img, 'http')) {
                $img = \App\Support\Media::url($img);
            }
            $sellPrice = (float) ($p->sale_price ?? $p->price);
            $mrp = $p->mrp && $p->mrp > 0 ? (float) $p->mrp : round($sellPrice * 1.25, 2);
            if ($mrp < $sellPrice) {
                $mrp = $sellPrice;
            }
            $discPct = $mrp > $sellPrice ? (int) round((($mrp - $sellPrice) / $mrp) * 100) : 0;
            return [
                'id'                  => (int) $p->id,
                'name'                => $p->name,
                'slug'                => $p->slug,
                'selling_price'       => $sellPrice,
                'mrp'                 => $mrp,
                'discount_percentage' => $discPct,
                'you_save_amount'     => max(0.0, round($mrp - $sellPrice, 2)),
                'image_url'           => $img,
                'category_name'       => $p->category->name ?? null,
                'brand_name'          => $p->brand->name ?? null,
                'rating'              => (float) ($p->reviews_avg_rating ?? 4.5),
            ];
        });

        return $this->sendResponse([
            'query'       => $term,
            'suggestions' => $suggestions,
            'structured'  => $structured,
            'products'    => $previewProductsFormatted,
        ], 'Search suggestions retrieved successfully.');
    }

    /**
     * Subscribe or unsubscribe to Back in Stock App Notification.
     */
    public function subscribeStockAlert(Request $request, Product $product)
    {
        $user = $request->user();
        if (!$user) {
            return $this->sendError('Please sign in to subscribe for stock arrival notifications.', [], 401);
        }

        $selectedOption = $request->input('selected_option');

        // Check if user already has an active pending alert
        $existing = ProductStockAlert::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('selected_option', $selectedOption)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            // Toggle off
            $existing->update(['status' => 'cancelled']);
            return $this->sendResponse([
                'is_subscribed' => false,
                'product_id'    => $product->id,
            ], "Stock notification alert turned off for {$product->name}.");
        }

        // Create or reactivate pending alert
        ProductStockAlert::updateOrCreate(
            [
                'user_id'         => $user->id,
                'product_id'      => $product->id,
                'selected_option' => $selectedOption,
            ],
            [
                'status'          => 'pending',
                'notified_at'     => null,
            ]
        );

        return $this->sendResponse([
            'is_subscribed' => true,
            'product_id'    => $product->id,
        ], "Alert set! We will notify you via app notification the moment {$product->name} is back in stock.");
    }

    /**
     * Check if current user is subscribed to stock alerts for this product.
     */
    public function stockAlertStatus(Request $request, Product $product)
    {
        $user = $request->user();
        if (!$user) {
            return $this->sendResponse(['is_subscribed' => false], 'Guest user.');
        }

        $selectedOption = $request->input('selected_option');
        $isSubscribed = ProductStockAlert::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('selected_option', $selectedOption)
            ->where('status', 'pending')
            ->exists();

        return $this->sendResponse([
            'is_subscribed' => $isSubscribed,
            'product_id'    => $product->id,
        ], 'Stock alert status retrieved.');
    }
}
