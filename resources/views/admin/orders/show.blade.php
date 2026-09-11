@extends('admin.layout')

@section('admin-title', 'Order #' . $order->id)

@section('admin-content')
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
        <div class="card mb-3">
            <div class="card-header">Status</div>
            <div class="card-body">
                <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary">Update</button>
                </form>
                @error('status')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card">
            <div class="card-header">Customer</div>
            <div class="card-body">
                <p class="mb-1">{{ $order->user?->name ?? 'Deleted user' }}</p>
                <p class="text-muted small">{{ $order->user?->email }}</p>
                <hr>
                <p class="mb-1">{{ $order->shipping_name }}</p>
                <p class="mb-1">{{ $order->shipping_phone }}</p>
                <p class="mb-1">{{ $order->shipping_address }}</p>
                <p class="mb-0">{{ $order->shipping_city }}</p>
                @if ($order->payment_ref)
                    <hr>
                    <p class="small text-muted mb-0">Payment ref: {{ $order->payment_ref }}</p>
                @endif
            </div>
        </div>
    </div>
</div>

<a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Back to orders</a>
@endsection
