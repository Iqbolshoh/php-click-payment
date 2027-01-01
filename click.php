<?php
// Shared helpers for the CLICK Prepare / Complete callbacks (SHOP-API).

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/config.php';

// CLICK error codes
const CLICK_SUCCESS = 0;
const CLICK_SIGN_FAILED = -1;
const CLICK_BAD_AMOUNT = -2;
const CLICK_ACTION_NOT_FOUND = -3;
const CLICK_ALREADY_PAID = -4;
const CLICK_USER_NOT_FOUND = -5;
const CLICK_TRANSACTION_NOT_FOUND = -6;
const CLICK_UPDATE_FAILED = -7;
const CLICK_BAD_REQUEST = -8;
const CLICK_TRANSACTION_CANCELLED = -9;

const CLICK_ERROR_NOTES = [
    CLICK_SUCCESS => 'Success',
    CLICK_SIGN_FAILED => 'SIGN CHECK FAILED!',
    CLICK_BAD_AMOUNT => 'Incorrect parameter amount',
    CLICK_ACTION_NOT_FOUND => 'Action not found',
    CLICK_ALREADY_PAID => 'Already paid',
    CLICK_USER_NOT_FOUND => 'User does not exist',
    CLICK_TRANSACTION_NOT_FOUND => 'Transaction does not exist',
    CLICK_UPDATE_FAILED => 'Failed to update user',
    CLICK_BAD_REQUEST => 'Error in request from click',
    CLICK_TRANSACTION_CANCELLED => 'Transaction cancelled',
];

function click_log(string $step, string $message): void
{
    $dir = dirname(LOG_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents(LOG_FILE, '[' . date('Y-m-d H:i:s') . "] $step: $message" . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/** Sends the JSON answer to CLICK and stops. */
function click_respond(string $step, int $error, array $extra = []): never
{
    $response = ['error' => $error, 'error_note' => CLICK_ERROR_NOTES[$error]] + $extra;
    click_log($step, 'Response: ' . json_encode($response));
    echo json_encode($response);
    exit;
}

/** Reads the listed POST fields; answers -8 when one is missing. */
function click_request(string $step, array $fields): array
{
    $data = [];
    foreach ($fields as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            click_log($step, "Missing parameter: $field");
            click_respond($step, CLICK_BAD_REQUEST);
        }
        $data[$field] = $_POST[$field];
    }

    return $data;
}

/** Compares the received sign_string with our MD5 signature in constant time. */
function click_check_sign(string $step, string $signSource, string $received): void
{
    if (!hash_equals(md5($signSource), strtolower($received))) {
        // Never log the expected signature: it would let anyone who reads the log forge requests.
        click_log($step, 'Signature check failed');
        click_respond($step, CLICK_SIGN_FAILED);
    }
}

function click_amount_matches(string $received, string $expected): bool
{
    return is_numeric($received) && abs((float) $received - (float) $expected) < 0.01;
}

/** Runs a callback and turns any unexpected exception into a generic CLICK error without leaking details. */
function click_handle(string $step, callable $handler): void
{
    try {
        $handler();
    } catch (Throwable $e) {
        click_log($step, get_class($e) . ': ' . $e->getMessage());
        click_respond($step, CLICK_UPDATE_FAILED);
    }
}
