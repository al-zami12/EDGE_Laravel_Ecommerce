@extends('admin.layout')

@section('admin-title', 'Dashboard')

@section('admin-content')
<div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Products</p>
                <p class="h4 mb-0">{{ $productCount }}</p>
                <p class="small text-muted mb-0">{{ $activeProductCount }} active</p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Categories</p>
                <p class="h4 mb-0">{{ $categoryCount }}</p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Orders</p>
                <p class="h4 mb-0">{{ $orderCount }}</p>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-muted small mb-1">Pending</p>
                <p class="h4 mb-0">{{ $pendingOrderCount }}</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent orders</div>
    @if ($recentOrders->isEmpty())
        <div class="card-body text-muted">No orders yet.</div>
    @else
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th class="text-end">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentOrders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->user?->name ?? 'Deleted user' }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $order->status }}</span></td>
                        <td class="text-end">&#2547;{{ number_format($order->total_cents / 100, 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
