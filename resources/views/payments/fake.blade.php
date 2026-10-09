@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Offline payment</div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        This stands in for the payment gateway while no gateway
                        credentials are configured. No money moves.
                    </div>

                    <p class="mb-1">Order #{{ $order->id }}</p>
                    <p class="h4">&#2547;{{ number_format($order->total_cents / 100, 2) }}</p>

                    <div class="d-flex gap-2 mt-4">
                        <form action="{{ route('payment.callback') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tran_id" value="{{ $order->id }}">
                            <input type="hidden" name="status" value="VALID">
                            <input type="hidden" name="amount"
                                   value="{{ number_format($order->total_cents / 100, 2, '.', '') }}">
                            <input type="hidden" name="currency" value="{{ config('payment.currency') }}">
                            <button class="btn btn-success">Pay now</button>
                        </form>

                        <form action="{{ route('payment.callback') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tran_id" value="{{ $order->id }}">
                            <input type="hidden" name="status" value="FAILED">
                            <button class="btn btn-outline-danger">Simulate failure</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
