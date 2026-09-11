@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-header">Categories</div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('catalog.index') }}"
                       class="list-group-item list-group-item-action @if ($activeCategory === '') active @endif">
                        All products
                    </a>
                    @foreach ($categories as $category)
                        <a href="{{ route('catalog.index', ['category' => $category->slug]) }}"
                           class="list-group-item list-group-item-action @if ($activeCategory === $category->slug) active @endif">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <h1 class="h3 mb-4">Products</h1>

            @if ($products->isEmpty())
                <div class="alert alert-info">No products found.</div>
            @endif

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                @foreach ($products as $product)
                    <div class="col">
                        <div class="card h-100">
                            @if ($product->image_path)
                                <img src="{{ Storage::url($product->image_path) }}" class="card-img-top"
                                     alt="{{ $product->name }}">
                            @endif
                            <div class="card-body d-flex flex-column">
                                <h2 class="h6 card-title">
                                    <a href="{{ route('catalog.show', $product) }}" class="text-decoration-none">
                                        {{ $product->name }}
                                    </a>
                                </h2>
                                <p class="text-muted small mb-2">{{ $product->category->name }}</p>
                                <p class="fw-bold mt-auto mb-0">&#2547;{{ $product->price }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
