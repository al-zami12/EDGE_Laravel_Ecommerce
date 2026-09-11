@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-4">Your orders</h1>

    @include('partials.flash')

    @if ($orders->isEmpty())
        <div class="alert alert-info">
            You have not placed an order yet. <a href="{{ route('catalog.index') }}">Browse products</a>.
        </div>
    @else
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Placed</th>
                    <th>Status</th>
                    <th class="text-end">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->created_at->format('j M Y') }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $order->status }}</span></td>
                        <td class="text-end">&#2547;{{ number_format($order->total_cents / 100, 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $orders->links() }}
    @endif
</div>
@endsection
