@extends('layouts.app')

@section('content')
<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">Products</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}">
                    {{ $product->category->name }}
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-6 mb-4">
            @if ($product->image_path)
                <img src="{{ Storage::url($product->image_path) }}" class="img-fluid rounded"
                     alt="{{ $product->name }}">
            @else
                <div class="bg-light rounded d-flex align-items-center justify-content-center"
                     style="height: 320px;">
                    <span class="text-muted">No image</span>
                </div>
            @endif
        </div>

        <div class="col-md-6">
            <h1 class="h3">{{ $product->name }}</h1>
            <p class="h4 text-primary">&#2547;{{ $product->price }}</p>

            @if ($product->stock > 0)
                <p class="text-success">In stock ({{ $product->stock }} available)</p>

                <form action="{{ route('cart.store', $product) }}" method="POST" class="row g-2 mb-4">
                    @csrf
                    <div class="col-auto">
                        <label for="quantity" class="visually-hidden">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="1"
                               min="1" max="{{ min($product->stock, 99) }}" class="form-control">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary">Add to cart</button>
                    </div>
                </form>
            @else
                <p class="text-danger">Out of stock</p>
            @endif

            <p>{{ $product->description }}</p>
        </div>
    </div>
</div>
@endsection
