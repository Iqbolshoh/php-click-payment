<?php
// Local test: plays the role of CLICK against a running copy of this project.
// It never contacts CLICK: the checkout redirect is read, not followed.
//
// Usage: CLICK_SECRET_KEY=... CLICK_SERVICE_ID=... php tests/fake-click.php http://127.0.0.1:8000

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$secret = getenv('CLICK_SECRET_KEY') ?: exit("Set CLICK_SECRET_KEY\n");
$serviceId = getenv('CLICK_SERVICE_ID') ?: exit("Set CLICK_SERVICE_ID\n");
$amount = number_format((float) (getenv('PAYMENT_AMOUNT') ?: 1000), 2, '.', '');

$passed = 0;
$failed = 0;

function http(string $url, array $post, bool $raw = false): array|string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($post),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADER => $raw,
    ]);
    $body = curl_exec($ch);

    return $raw ? $body : (json_decode($body, true) ?? ['raw' => $body]);
}

function check(string $name, bool $ok, $got = null): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok ? '' : ' -> ' . json_encode($got)) . PHP_EOL;
}

function newOrder(): string
{
    global $base;
    $headers = http("$base/index.php", [], true);
    preg_match('/transaction_param=([A-Za-z0-9_]+)/', $headers, $m);

    return $m[1] ?? '';
}

function prepare(string $order, string $clickId, string $amount, ?string $sign = null): array
{
    global $base, $secret, $serviceId;
    $time = date('Y-m-d H:i:s');
    $sign ??= md5($clickId . $serviceId . $secret . $order . $amount . '0' . $time);

    return http("$base/prepare.php", [
        'click_trans_id' => $clickId, 'service_id' => $serviceId, 'click_paydoc_id' => '9' . $clickId,
        'merchant_trans_id' => $order, 'amount' => $amount, 'action' => '0', 'error' => '0',
        'error_note' => 'Success', 'sign_time' => $time, 'sign_string' => $sign,
    ]);
}

function complete(string $order, string $clickId, $prepareId, string $amount, string $error = '0'): array
{
    global $base, $secret, $serviceId;
    $time = date('Y-m-d H:i:s');

    return http("$base/complete.php", [
        'click_trans_id' => $clickId, 'service_id' => $serviceId, 'click_paydoc_id' => '9' . $clickId,
        'merchant_trans_id' => $order, 'merchant_prepare_id' => $prepareId, 'amount' => $amount,
        'action' => '1', 'error' => $error, 'error_note' => $error === '0' ? 'Success' : 'Cancelled',
        'sign_time' => $time,
        'sign_string' => md5($clickId . $serviceId . $secret . $order . $prepareId . $amount . '1' . $time),
    ]);
}

$run = (string) random_int(100000, 999999);

// Happy path
$order = newOrder();
check('checkout creates an order and redirects', $order !== '', $order);
$r = prepare($order, $run . '1', $amount);
check('prepare succeeds', ($r['error'] ?? null) === 0 && isset($r['merchant_prepare_id']), $r);
$prepareId = $r['merchant_prepare_id'] ?? 0;
$r2 = prepare($order, $run . '1', $amount);
check('repeated prepare returns the same prepare id', ($r2['merchant_prepare_id'] ?? null) === $prepareId, $r2);
$r = complete($order, $run . '1', $prepareId, $amount);
check('complete succeeds', ($r['error'] ?? null) === 0 && ($r['merchant_confirm_id'] ?? null) === $prepareId, $r);
$r = complete($order, $run . '1', $prepareId, $amount);
check('second complete answers -4 Already paid', ($r['error'] ?? null) === -4, $r);
$r = prepare($order, $run . '1', $amount);
check('prepare of a paid order answers -4', ($r['error'] ?? null) === -4, $r);

// Rejections
$r = prepare($order, $run . '2', $amount, str_repeat('0', 32));
check('wrong signature answers -1', ($r['error'] ?? null) === -1, $r);
$r = http("$base/prepare.php", ['click_trans_id' => '1']);
check('missing parameters answer -8', ($r['error'] ?? null) === -8, $r);
$r = prepare('order_doesnotexist', $run . '3', $amount);
check('unknown order answers -5', ($r['error'] ?? null) === -5, $r);
$order2 = newOrder();
$r = prepare($order2, $run . '4', '1.00');
check('wrong amount answers -2', ($r['error'] ?? null) === -2, $r);
$r = complete($order2, $run . '4', 999999, $amount);
check('complete without prepare answers -6', ($r['error'] ?? null) === -6, $r);

// Cancelled payment
$r = prepare($order2, $run . '5', $amount);
$r = complete($order2, $run . '5', $r['merchant_prepare_id'] ?? 0, $amount, '-5017');
check('complete with a CLICK error cancels the order (-9)', ($r['error'] ?? null) === -9, $r);
$r = complete($order2, $run . '5', $r['merchant_confirm_id'] ?? 0, $amount);
check('a cancelled order can not be paid later (-9)', ($r['error'] ?? null) === -9, $r);

echo PHP_EOL . "$passed passed, $failed failed" . PHP_EOL;
exit($failed ? 1 : 0);
