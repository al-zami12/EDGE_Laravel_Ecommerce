@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-4">Checkout</h1>

    @include('partials.flash')

    <div class="row">
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header">Shipping details</div>
                <div class="card-body">
                    <form action="{{ route('checkout.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="shipping_name" class="form-label">Full name</label>
                            <input type="text" id="shipping_name" name="shipping_name"
                                   value="{{ old('shipping_name', auth()->user()->name) }}"
                                   class="form-control @error('shipping_name') is-invalid @enderror" required>
                            @error('shipping_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="shipping_phone" class="form-label">Phone</label>
                            <input type="text" id="shipping_phone" name="shipping_phone"
                                   value="{{ old('shipping_phone') }}"
                                   class="form-control @error('shipping_phone') is-invalid @enderror" required>
                            @error('shipping_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="shipping_address" class="form-label">Address</label>
                            <textarea id="shipping_address" name="shipping_address" rows="3"
                                      class="form-control @error('shipping_address') is-invalid @enderror"
                                      required>{{ old('shipping_address') }}</textarea>
                            @error('shipping_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="shipping_city" class="form-label">City</label>
                            <input type="text" id="shipping_city" name="shipping_city"
                                   value="{{ old('shipping_city') }}"
                                   class="form-control @error('shipping_city') is-invalid @enderror" required>
                            @error('shipping_city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button class="btn btn-primary">Place order</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Order summary</div>
                <ul class="list-group list-group-flush">
                    @foreach ($lines as $line)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $line->product->name }} &times; {{ $line->quantity }}</span>
                            <span>&#2547;{{ number_format($line->lineTotalCents / 100, 2) }}</span>
                        </li>
                    @endforeach
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Subtotal</span>
                        <span>&#2547;{{ number_format($subtotalCents / 100, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Shipping</span>
                        <span>&#2547;{{ number_format($shippingCents / 100, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span>&#2547;{{ number_format($totalCents / 100, 2) }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
