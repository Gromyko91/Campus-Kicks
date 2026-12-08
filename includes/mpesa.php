
<?php

/**
 * Campus Kicks - Daraja M-Pesa Integration
 * Environment: Sandbox
 */

/**
 * Load private M-Pesa configuration.
 */
function getMpesaConfig(): array
{
    $configFile = 'C:/xampp/private/kyalo_shop_mpesa.php';

    if (!is_file($configFile)) {
        throw new RuntimeException(
            'M-Pesa configuration file not found.'
        );
    }

    $config = require $configFile;

    if (!is_array($config)) {
        throw new RuntimeException(
            'Invalid M-Pesa configuration.'
        );
    }

    return $config;
}


/**
 * Generate Daraja OAuth access token.
 */
function getMpesaAccessToken(): string
{
    $config = getMpesaConfig();

    $consumerKey = $config['consumer_key'] ?? '';
    $consumerSecret = $config['consumer_secret'] ?? '';

    if ($consumerKey === '' || $consumerSecret === '') {
        throw new RuntimeException(
            'Missing Daraja API credentials.'
        );
    }

    if (($config['environment'] ?? '') !== 'sandbox') {
        throw new RuntimeException(
            'Only sandbox mode is enabled.'
        );
    }

    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate'
         . '?grant_type=client_credentials';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $consumerKey . ':' . $consumerSecret,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json'
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        error_log(
            'Daraja OAuth connection error: ' . $curlError
        );

        throw new RuntimeException(
            'Could not connect to Daraja.'
        );
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($result)) {
        error_log(
            'Daraja OAuth HTTP error: ' . $httpCode
            . ' Response: ' . $response
        );

        throw new RuntimeException(
            'Daraja authentication failed. Check sandbox credentials.'
        );
    }

    if (empty($result['access_token'])) {
        throw new RuntimeException(
            'Daraja did not return an access token.'
        );
    }

    return $result['access_token'];
}

/**
 * Normalize Kenyan mobile number.
 * Supported formats:
 * 0712345678
 * 0112345678
 * 254712345678
 * +254712345678
 */
function normalizeMpesaPhone(string $phone): string
{
    $phone = preg_replace(
        '/[\s\-]/',
        '',
        trim($phone)
    );

    if (str_starts_with($phone, '+254')) {
        $phone = substr($phone, 1);

    } elseif (str_starts_with($phone, '0')) {
        $phone = '254' . substr($phone, 1);
    }

    if (!preg_match('/^254[17][0-9]{8}$/', $phone)) {
        throw new InvalidArgumentException(
            'Enter a valid Kenyan mobile number.'
        );
    }

    return $phone;
}

/**
 * Send M-Pesa Express STK Push request.
 */
function initiateMpesaStkPush(
    int $amount,
    string $phone,
    string $accountReference,
    string $transactionDescription
): array {

    $config = getMpesaConfig();

    if ($amount < 1) {
        throw new InvalidArgumentException(
            'Payment amount must be at least KSh 1.'
        );
    }

    $phone = normalizeMpesaPhone($phone);

    $shortcode = (string) ($config['shortcode'] ?? '');
    $passkey = (string) ($config['passkey'] ?? '');
    $callbackUrl = (string) ($config['callback_url'] ?? '');

    if (
        $shortcode === '' ||
        $passkey === '' ||
        $callbackUrl === ''
    ) {
        throw new RuntimeException(
            'M-Pesa configuration is incomplete.'
        );
    }

    if (
        !filter_var($callbackUrl, FILTER_VALIDATE_URL) ||
        !str_starts_with($callbackUrl, 'https://')
    ) {
        throw new RuntimeException(
            'A valid public HTTPS callback URL is required.'
        );
    }

    $timestamp = (new DateTimeImmutable(
        'now',
        new DateTimeZone('Africa/Nairobi')
    ))->format('YmdHis');

    $password = base64_encode(
        $shortcode . $passkey . $timestamp
    );

    $payload = [
        'BusinessShortCode' => $shortcode,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => $amount,
        'PartyA' => $phone,
        'PartyB' => $shortcode,
        'PhoneNumber' => $phone,
        'CallBackURL' => $callbackUrl,
        'AccountReference' => substr($accountReference, 0, 12),
        'TransactionDesc' => substr($transactionDescription, 0, 13),
    ];

    $accessToken = getMpesaAccessToken();

    $url = 'https://sandbox.safaricom.co.ke'
         . '/mpesa/stkpush/v1/processrequest';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        error_log(
            'STK Push connection error: ' . $curlError
        );

        throw new RuntimeException(
            'Could not connect to the M-Pesa STK service.'
        );
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($result)) {
        error_log(
            'STK Push HTTP error: ' . $httpCode
            . ' Response: ' . $response
        );

        throw new RuntimeException(
            'The M-Pesa STK Push request failed. HTTP: '
            . $httpCode
        );
    }

    if ((string) ($result['ResponseCode'] ?? '') !== '0') {
        throw new RuntimeException(
            $result['errorMessage']
            ?? $result['ResponseDescription']
            ?? 'Safaricom rejected the STK Push request.'
        );
    }

    return $result;
}

/**
 * Query M-Pesa STK Push transaction status.
 */
function queryMpesaStkPush(
    string $checkoutRequestId
): array {

    $config = getMpesaConfig();

    $checkoutRequestId = trim($checkoutRequestId);

    if (!preg_match('/^[A-Za-z0-9_-]{5,100}$/', $checkoutRequestId)) {
        throw new InvalidArgumentException(
            'Invalid Checkout Request ID.'
        );
    }

    $shortcode = (string) ($config['shortcode'] ?? '');
    $passkey = (string) ($config['passkey'] ?? '');

    if ($shortcode === '' || $passkey === '') {
        throw new RuntimeException(
            'M-Pesa shortcode or passkey is missing.'
        );
    }

    if (($config['environment'] ?? '') !== 'sandbox') {
        throw new RuntimeException(
            'Only sandbox mode is enabled.'
        );
    }

    $timestamp = (new DateTimeImmutable(
        'now',
        new DateTimeZone('Africa/Nairobi')
    ))->format('YmdHis');

    $password = base64_encode(
        $shortcode . $passkey . $timestamp
    );

    $payload = [
        'BusinessShortCode' => $shortcode,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'CheckoutRequestID' => $checkoutRequestId,
    ];

    $accessToken = getMpesaAccessToken();

    $url = 'https://sandbox.safaricom.co.ke'
         . '/mpesa/stkpushquery/v1/query';

    $responseHeaders = [];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ],

        CURLOPT_HEADERFUNCTION =>
            function ($curl, $header) use (&$responseHeaders) {

                $length = strlen($header);
                $parts = explode(':', $header, 2);

                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $value = trim($parts[1]);

                    $responseHeaders[$name] = $value;
                }

                return $length;
            },
    ]);

    $response = curl_exec($ch);

    $httpCode = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        error_log(
            'STK Query connection error: ' . $curlError
        );

        throw new RuntimeException(
            'Could not connect to the Daraja STK Query service.'
        );
    }

    $result = json_decode($response, true);

    // Rate-limit handling.
    if ($httpCode === 429) {

        error_log(
            'Daraja STK Query rate limit. Response: ' . $response
        );

        $retryAfter = $responseHeaders['retry-after'] ?? null;

        $message = 'Daraja rate limit reached (HTTP 429). '
                 . 'No payment status has been confirmed.';

        if ($retryAfter !== null) {
            $message .= ' Retry-After: ' . $retryAfter . '.';
        } else {
            $message .= ' Wait before trying again.';
        }

        throw new RuntimeException($message);
    }

    // Other API errors.
    if ($httpCode !== 200 || !is_array($result)) {

        error_log(
            'STK Query HTTP error: ' . $httpCode
            . ' Response: ' . $response
        );

        $apiMessage = '';

        if (is_array($result)) {
            $apiMessage = $result['errorMessage']
                ?? $result['ResponseDescription']
                ?? $result['ResultDesc']
                ?? '';
        }

        throw new RuntimeException(
            'Daraja STK Query failed. HTTP: '
            . $httpCode
            . ($apiMessage !== '' ? '. ' . $apiMessage : '')
        );
    }

    return $result;
}
