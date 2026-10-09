<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\FakeGateway;
use App\Payments\PaymentFailedException;
use App\Payments\PaymentGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * Open a payment session and hand the customer to the gateway.
     */
    public function pay(Order $order): RedirectResponse
    {
        $this->authorize('view', $order);

        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_FAILED], true)) {
            return redirect()
                ->route('orders.show', $order)
                ->with('status', 'This order has already been paid.');
        }

        try {
            $redirect = $this->gateway->initiate($order);
        } catch (PaymentFailedException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->away($redirect->url);
    }

    /**
     * Stands in for the gateway's hosted page when the offline driver is
     * bound. Hidden entirely when a real gateway is in use.
     */
    public function fake(Order $order): View
    {
        abort_unless($this->gateway instanceof FakeGateway, 404);

        $this->authorize('view', $order);

        return view('payments.fake', ['order' => $order]);
    }

    /**
     * Reached from the gateway, not from a browser session, so it is exempt
     * from CSRF verification and nothing in the payload is trusted. The
     * gateway decides; this only records the decision.
     */
    public function callback(Request $request): RedirectResponse
    {
        $result = $this->gateway->verify($request->all());

        $order = Order::query()->findOrFail($result->orderId);

        if ($result->retryable) {
            return redirect()->route('orders.show', $order)->with('status', $result->message);
        }

        if ($result->successful) {
            $order->update([
                'status' => Order::STATUS_PAID,
                'payment_ref' => $result->paymentRef,
            ]);

            return redirect()->route('orders.show', $order)->with('status', 'Payment received.');
        }

        if ($order->status === Order::STATUS_PENDING) {
            $order->update(['status' => Order::STATUS_FAILED]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('error', $result->message ?? 'The payment could not be verified.');
    }
}
