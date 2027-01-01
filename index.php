<?php
// Demo checkout: creates a pending order and sends the buyer to the CLICK payment page.

ini_set('display_errors', '0');
require_once __DIR__ . '/config.php';

$amount = PAYMENT_AMOUNT;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $order_id = 'order_' . bin2hex(random_bytes(6));
        (new Database())->insert('payments', [
            'merchant_trans_id' => $order_id,
            'amount' => number_format($amount, 2, '.', ''),
        ]);

        $payment_data = [
            'service_id' => SERVICE_ID,
            'merchant_id' => MERCHANT_ID,
            'amount' => number_format($amount, 2, '.', ''),
            'transaction_param' => $order_id,
        ];
        if (RETURN_URL !== '') {
            $payment_data['return_url'] = RETURN_URL;
        }

        header('Location: https://my.click.uz/services/pay?' . http_build_query($payment_data), true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('php-click-payment: ' . $e->getMessage());
        http_response_code(500);
        $error = 'The order could not be created. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Click Payment</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }

        .card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }

        h1 { margin: 0 0 4px; font-size: 20px; }
        .muted { margin: 0 0 24px; color: #64748b; font-size: 14px; }

        .row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-top: 1px solid #e2e8f0;
            font-size: 15px;
        }

        .row.total { font-weight: 700; font-size: 18px; }

        .error {
            margin: 16px 0 0;
            padding: 10px 12px;
            border-radius: 8px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 14px;
        }

        .payment-button {
            width: 100%;
            margin-top: 20px;
            padding: 14px 20px;
            color: #fff;
            font-family: inherit;
            font-size: 16px;
            font-weight: 700;
            border: 1px solid #037bc8;
            border-radius: 10px;
            background: linear-gradient(#27a8e0 0%, #1c8ed7 100%);
            box-shadow: inset 0 1px 0 #45c4fc;
            cursor: pointer;
        }

        .payment-button:hover { background: #1c8ed7; }
        .payment-button:focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
    </style>
</head>

<body>
    <main class="card">
        <h1>Checkout</h1>
        <p class="muted">You will be redirected to the secure CLICK payment page.</p>

        <div class="row"><span>Demo order</span><span><?= number_format($amount, 0, '.', ' ') ?> UZS</span></div>
        <div class="row total"><span>Total</span><span><?= number_format($amount, 0, '.', ' ') ?> UZS</span></div>

        <?php if ($error): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" class="payment-button">Pay with CLICK</button>
        </form>
    </main>
</body>

</html>
