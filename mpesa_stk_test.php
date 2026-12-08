
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mpesa.php';

// Restrict this temporary test page to local computer access.
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

if (!isLoggedIn()) {
    http_response_code(403);
    exit('Please log in to your shop first.');
}

$message = '';
$error = '';
$checkoutRequestId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        try {
            $phoneInput = $_POST['phone'] ?? '';

            if (!is_string($phoneInput)) {
                throw new InvalidArgumentException('Invalid phone number.');
            }

            // Sandbox test only: fixed amount of KSh 1.
            $result = initiateMpesaStkPush(
                1,
                $phoneInput,
                'CAMPUSTEST',
                'Campus Kicks test'
            );

            $checkoutRequestId = $result['CheckoutRequestID'] ?? '';

            $message = 'Safaricom accepted the STK Push request.';

        } catch (Throwable $e) {
            error_log('STK test error: ' . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa STK Push Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .container {
            max-width: 480px;
            margin: 40px auto;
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
            border: 0;
            cursor: pointer;
            border-radius: 5px;
        }

        .success {
            color: #16834a;
            background: #e7f6ed;
            padding: 12px;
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

    <h2>M-Pesa STK Push Test</h2>

    <p>Environment: Daraja Sandbox</p>
    <p>Test amount: KSh 1</p>

    <?php if ($message): ?>
        <div class="success">
            <strong><?= escape($message) ?></strong>

            <?php if ($checkoutRequestId !== ''): ?>
                <p>Checkout Request ID:</p>
                <code><?= escape($checkoutRequestId) ?></code>
            <?php endif; ?>

            <p>This confirms request acceptance, not completed payment.</p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['csrf_token']) ?>"
        >

        <label for="phone">M-Pesa test phone number</label>

        <input
            type="text"
            id="phone"
            name="phone"
            value="254708374149"
            required
        >

        <button type="submit">Send STK Push</button>
    </form>

</div>

</body>
</html>
