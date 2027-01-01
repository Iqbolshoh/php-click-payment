<?php
// Stage 2 (action = 1): CLICK reports the result of the payment.

require_once __DIR__ . '/click.php';

click_handle('complete', function () {
    $request = click_request('complete', [
        'click_trans_id', 'service_id', 'click_paydoc_id', 'merchant_trans_id', 'merchant_prepare_id',
        'amount', 'action', 'error', 'error_note', 'sign_time', 'sign_string',
    ]);
    click_log('complete', 'Request: ' . json_encode(array_diff_key($request, ['sign_string' => 1])));

    click_check_sign('complete', $request['click_trans_id'] . $request['service_id'] . SECRET_KEY .
        $request['merchant_trans_id'] . $request['merchant_prepare_id'] . $request['amount'] .
        $request['action'] . $request['sign_time'],
        $request['sign_string']);

    if ($request['action'] !== '1') {
        click_respond('complete', CLICK_ACTION_NOT_FOUND);
    }

    $query = new Database();
    $payment = $query->selectOne(
        'SELECT * FROM payments WHERE id = ? AND merchant_trans_id = ?',
        [$request['merchant_prepare_id'], $request['merchant_trans_id']]
    );

    if (!$payment || (string) $payment['click_trans_id'] !== $request['click_trans_id']) {
        click_respond('complete', CLICK_TRANSACTION_NOT_FOUND);
    }
    if (!click_amount_matches($request['amount'], $payment['amount'])) {
        click_respond('complete', CLICK_BAD_AMOUNT);
    }
    if ($payment['status'] === 'paid') {
        click_respond('complete', CLICK_ALREADY_PAID);
    }
    if ($payment['status'] === 'cancelled') {
        click_respond('complete', CLICK_TRANSACTION_CANCELLED);
    }

    $extra = [
        'click_trans_id' => $request['click_trans_id'],
        'merchant_trans_id' => $request['merchant_trans_id'],
        'merchant_confirm_id' => (int) $payment['id'],
    ];

    // A negative error from CLICK means the payment failed or was cancelled on their side.
    if ((int) $request['error'] < 0) {
        $query->update('payments', ['status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s')],
            "id = ? AND status = 'prepared'", [$payment['id']]);
        click_respond('complete', CLICK_TRANSACTION_CANCELLED, $extra);
    }

    $changed = $query->update('payments', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')],
        "id = ? AND status = 'prepared'", [$payment['id']]);

    if ($changed !== 1) {
        click_respond('complete', CLICK_UPDATE_FAILED);
    }

    click_respond('complete', CLICK_SUCCESS, $extra);
});
