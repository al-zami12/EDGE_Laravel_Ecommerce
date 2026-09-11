@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-4">Your cart</h1>

    @include('partials.flash')

    @if ($lines->isEmpty())
        <div class="alert alert-info">
            Your cart is empty. <a href="{{ route('catalog.index') }}">Browse products</a>.
        </div>
    @else
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-end">Price</th>
                    <th style="width: 10rem;">Quantity</th>
                    <th class="text-end">Line total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr>
                        <td>
                            <a href="{{ route('catalog.show', $line->product) }}" class="text-decoration-none">
                                {{ $line->product->name }}
                            </a>
                        </td>
                        <td class="text-end">&#2547;{{ $line->product->price }}</td>
                        <td>
                            <form action="{{ route('cart.update', $line->product) }}" method="POST" class="d-flex gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $line->quantity }}"
                                       min="0" max="99" class="form-control form-control-sm">
                                <button class="btn btn-sm btn-outline-secondary">Update</button>
                            </form>
                        </td>
                        <td class="text-end">&#2547;{{ number_format($line->lineTotalCents / 100, 2) }}</td>
                        <td class="text-end">
                            <form action="{{ route('cart.destroy', $line->product) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Subtotal</th>
                    <th class="text-end">&#2547;{{ number_format($subtotalCents / 100, 2) }}</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-end">Shipping</th>
                    <th class="text-end">&#2547;{{ number_format($shippingCents / 100, 2) }}</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-end">Total</th>
                    <th class="text-end">&#2547;{{ number_format(($subtotalCents + $shippingCents) / 100, 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <div class="d-flex justify-content-between">
            <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary">Continue shopping</a>
            <a href="{{ route('checkout.show') }}" class="btn btn-primary">Checkout</a>
        </div>
    @endif
</div>
@endsection
