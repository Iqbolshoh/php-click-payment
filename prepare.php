<?php
// Stage 1 (action = 0): CLICK asks whether the order can be paid.

require_once __DIR__ . '/click.php';

click_handle('prepare', function () {
    $request = click_request('prepare', [
        'click_trans_id', 'service_id', 'click_paydoc_id', 'merchant_trans_id',
        'amount', 'action', 'error', 'error_note', 'sign_time', 'sign_string',
    ]);
    click_log('prepare', 'Request: ' . json_encode(array_diff_key($request, ['sign_string' => 1])));

    click_check_sign('prepare', $request['click_trans_id'] . $request['service_id'] . SECRET_KEY .
        $request['merchant_trans_id'] . $request['amount'] . $request['action'] . $request['sign_time'],
        $request['sign_string']);

    if ($request['action'] !== '0') {
        click_respond('prepare', CLICK_ACTION_NOT_FOUND);
    }

    $query = new Database();
    $payment = $query->selectOne('SELECT * FROM payments WHERE merchant_trans_id = ?', [$request['merchant_trans_id']]);

    if (!$payment) {
        click_respond('prepare', CLICK_USER_NOT_FOUND);
    }
    if (!click_amount_matches($request['amount'], $payment['amount'])) {
        click_respond('prepare', CLICK_BAD_AMOUNT);
    }
    if ($payment['status'] === 'paid') {
        click_respond('prepare', CLICK_ALREADY_PAID);
    }
    if ($payment['status'] === 'cancelled') {
        click_respond('prepare', CLICK_TRANSACTION_CANCELLED);
    }

    $query->update('payments', [
        'click_trans_id' => $request['click_trans_id'],
        'click_paydoc_id' => $request['click_paydoc_id'],
        'status' => 'prepared',
        'prepared_at' => date('Y-m-d H:i:s'),
    ], "id = ? AND status IN ('pending', 'prepared')", [$payment['id']]);

    click_respond('prepare', CLICK_SUCCESS, [
        'click_trans_id' => $request['click_trans_id'],
        'merchant_trans_id' => $request['merchant_trans_id'],
        'merchant_prepare_id' => (int) $payment['id'],
    ]);
});
