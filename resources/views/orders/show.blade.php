@extends('layouts.app')

@section('content')
<div class="container">
    @include('partials.flash')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Order #{{ $order->id }}</h1>
        <span class="badge bg-secondary text-uppercase">{{ $order->status }}</span>
    </div>

    <div class="row">
        <div class="col-md-7">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-end">Unit price</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Line total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td class="text-end">&#2547;{{ number_format($item->unit_price_cents / 100, 2) }}</td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end">&#2547;{{ number_format($item->line_total_cents / 100, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Subtotal</th>
                        <th class="text-end">&#2547;{{ number_format($order->subtotal_cents / 100, 2) }}</th>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">Shipping</th>
                        <th class="text-end">&#2547;{{ number_format($order->shipping_cents / 100, 2) }}</th>
                    </tr>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end">&#2547;{{ number_format($order->total_cents / 100, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Shipping to</div>
                <div class="card-body">
                    <p class="mb-1">{{ $order->shipping_name }}</p>
                    <p class="mb-1">{{ $order->shipping_phone }}</p>
                    <p class="mb-1">{{ $order->shipping_address }}</p>
                    <p class="mb-0">{{ $order->shipping_city }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">All orders</a>

        @if (in_array($order->status, [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_FAILED], true))
            <a href="{{ route('payment.pay', $order) }}" class="btn btn-primary">Pay now</a>
        @endif
    </div>
</div>
@endsection
