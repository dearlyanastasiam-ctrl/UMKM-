<div class="card product-card h-100">
    <a href="{{ route('products.show', $product) }}" class="product-media">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <div class="img-placeholder"><i class="bi bi-cup-hot-fill"></i></div>
        @endif
        <span class="badge product-cat rounded-pill">{{ $product->category->name }}</span>
    </a>
    <div class="card-body d-flex flex-column">
        <h5 class="product-title"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h5>
        <p class="text-muted small flex-grow-1">{{ Str::limit($product->description, 85) }}</p>
        <div class="d-flex justify-content-between align-items-center">
            <span class="price">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
            <a class="btn btn-sm btn-brand rounded-pill px-3" href="{{ route('products.show', $product) }}">Detail <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>
