
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mpesa.php';

// Restrict this diagnostic page to local access.
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($remoteAddress, [
    '127.0.0.1',
    '::1',
    '::ffff:127.0.0.1'
], true)) {
    http_response_code(403);
    exit('Access denied.');
}

if (!isLoggedIn()) {
    http_response_code(403);
    exit('Please log in first.');
}

$result = null;
$error = '';

$checkoutRequestId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = 'Invalid security token. Refresh and try again.';
    } else {
        $submittedId = $_POST['checkout_request_id'] ?? '';

        if (!is_string($submittedId)) {
            $error = 'Invalid Checkout Request ID.';
        } else {
            $checkoutRequestId = trim($submittedId);

            try {
                $result = queryMpesaStkPush(
                    $checkoutRequestId
                );
            } catch (Throwable $e) {
                error_log('STK Query test error: ' . $e->getMessage());
                $error = $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Transaction Verification</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 25px;
        }

        .container {
            max-width: 650px;
            margin: 35px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        input, button {
            width: 100%;
            padding: 12px;
            margin-top: 12px;
            box-sizing: border-box;
        }

        button {
            background: #16834a;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        pre {
            background: #f1f3f5;
            padding: 15px;
            overflow-x: auto;
            white-space: pre-wrap;
        }

        .error {
            color: #a51d2d;
            background: #fdebed;
            padding: 12px;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>M-Pesa Transaction Verification</h2>

    <p>Environment: Daraja Sandbox</p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['csrf_token']) ?>"
        >

        <label>Checkout Request ID</label>

        <input
            type="text"
            name="checkout_request_id"
            value="<?= escape($checkoutRequestId) ?>"
            placeholder="Enter CheckoutRequestID"
            required
        >

        <button type="submit">Verify Transaction</button>

    </form>

    <?php if ($error): ?>
        <div class="error">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (is_array($result)): ?>

        <h3>Daraja Response</h3>

        <pre><?= escape(
            json_encode(
                $result,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            )
        ) ?></pre>

        <?php if (
            isset($result['ResultCode']) &&
            (string) $result['ResultCode'] === '0'
        ): ?>

            <p style="color:green;">
                Daraja reports a successful transaction.
            </p>

        <?php elseif (isset($result['ResultCode'])): ?>

            <p style="color:#a51d2d;">
                Transaction not confirmed as successful.
            </p>

        <?php else: ?>

            <p>
                Daraja has not returned a final transaction result.
            </p>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
