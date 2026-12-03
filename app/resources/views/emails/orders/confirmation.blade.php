<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation</title>
</head>
<body>
    <h2>Thank you for your order!</h2>

    <p>Hello {{ $order->user->name }},</p>

    <p>Your order has been created successfully.</p>

    <h3>Order #{{ $order->id }}</h3>

    <p>Total: {{ number_format($order->full_cost, 2) }}</p>

    <h3>Order Items</h3>

    <ul>
        @foreach ($order->orderItems as $item)
            <li>
                {{ $item->product->name ?? 'Product' }}
                - Quantity: {{ $item->quantity }}
            </li>
        @endforeach
    </ul>

    <p>Thank you for shopping with us.</p>
</body>
</html>
