@extends('admin.layout')

@section('admin-title', 'Orders')

@section('admin-content')
<div class="mb-3 d-flex gap-2 flex-wrap">
    <a href="{{ route('admin.orders.index') }}"
       class="btn btn-sm {{ $activeStatus === '' ? 'btn-primary' : 'btn-outline-secondary' }}">All</a>
    @foreach ($statuses as $status)
        <a href="{{ route('admin.orders.index', ['status' => $status]) }}"
           class="btn btn-sm {{ $activeStatus === $status ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ ucfirst($status) }}
        </a>
    @endforeach
</div>

@if ($orders->isEmpty())
    <div class="alert alert-info">No orders match this filter.</div>
@else
    <table class="table align-middle">
        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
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
                    <td>{{ $order->user?->name ?? 'Deleted user' }}</td>
                    <td>{{ $order->created_at->format('j M Y') }}</td>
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

    {{ $orders->links() }}
@endif
@endsection
