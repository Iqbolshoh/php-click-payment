CREATE DATABASE IF NOT EXISTS click_payment;

USE click_payment;

-- One row per order. index.php creates it as 'pending',
-- prepare.php moves it to 'prepared', complete.php to 'paid' or 'cancelled'.
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,                                  -- merchant_prepare_id / merchant_confirm_id
    merchant_trans_id VARCHAR(64) NOT NULL UNIQUE,                      -- Order ID sent to Click as transaction_param
    amount DECIMAL(12, 2) NOT NULL,                                     -- Expected amount in UZS
    click_trans_id BIGINT NULL UNIQUE,                                  -- Transaction ID in the CLICK system
    click_paydoc_id BIGINT NULL,                                        -- Payment number in the CLICK system
    status ENUM('pending', 'prepared', 'paid', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    prepared_at DATETIME NULL,
    paid_at DATETIME NULL,
    cancelled_at DATETIME NULL
);
