<?php
/**
 * =====================================================================
 * Brevo Email Service & OTP Verification Engine
 * BHWMS - Barangay Health Worker Management System
 * Barangay Pasil, Municipality of New Lucena, Province of Iloilo
 * =====================================================================
 */

require_once __DIR__ . '/functions.php';

// Brevo SMTP & API Credentials (Optional — set via environment variables or config/database.local.php)
if (!defined('BREVO_SMTP_HOST'))  define('BREVO_SMTP_HOST',  getenv('BREVO_SMTP_HOST')  ?: 'smtp-relay.brevo.com');
if (!defined('BREVO_SMTP_PORT'))  define('BREVO_SMTP_PORT',  (int)(getenv('BREVO_SMTP_PORT') ?: 587));
if (!defined('BREVO_SMTP_USER'))  define('BREVO_SMTP_USER',  getenv('BREVO_SMTP_USER')  ?: '');
if (!defined('BREVO_SMTP_PASS'))  define('BREVO_SMTP_PASS',  getenv('BREVO_SMTP_PASS')  ?: '');
if (!defined('BREVO_API_KEY'))    define('BREVO_API_KEY',    getenv('BREVO_API_KEY')    ?: '');
if (!defined('BREVO_FROM_EMAIL')) define('BREVO_FROM_EMAIL', getenv('BREVO_FROM_EMAIL') ?: 'noreply@localhost');
if (!defined('BREVO_FROM_NAME'))  define('BREVO_FROM_NAME',  getenv('BREVO_FROM_NAME')  ?: 'Barangay Pasil Health Station');

/**
 * Send an email via Brevo REST API v3
 *
 * @param string $toEmail Recipient email
 * @param string $toName  Recipient name
 * @param string $subject Subject line
 * @param string $htmlBody HTML content
 * @return array ['success' => bool, 'message' => string, 'code' => int]
 */
function send_brevo_api(string $toEmail, string $toName, string $subject, string $htmlBody): array
{
    if (empty(BREVO_API_KEY)) {
        return ['success' => false, 'message' => 'Email API key not configured (local mode).', 'code' => 0];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'message' => 'PHP cURL extension is not enabled.', 'code' => 500];
    }

    $payload = [
        'sender' => [
            'name' => BREVO_FROM_NAME,
            'email' => BREVO_FROM_EMAIL
        ],
        'to' => [
            [
                'email' => $toEmail,
                'name' => $toName ?: 'Resident'
            ]
        ],
        'subject' => $subject,
        'htmlContent' => $htmlBody
    ];

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'api-key: ' . BREVO_API_KEY,
        'content-type: application/json',
        'accept: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        return ['success' => false, 'message' => 'cURL error: ' . $curlErr, 'code' => 0];
    }

    $json = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300) {
        $msgId = $json['messageId'] ?? 'OK';
        return ['success' => true, 'message' => "Email sent successfully (MessageID: $msgId).", 'code' => $httpCode];
    }

    $errMessage = $json['message'] ?? $response;
    return ['success' => false, 'message' => "Brevo API ($httpCode): $errMessage", 'code' => $httpCode];
}

/**
 * Send an email via Brevo SMTP Relay
 *
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $htmlBody
 * @return array ['success' => bool, 'message' => string]
 */
function send_brevo_smtp(string $toEmail, string $toName, string $subject, string $htmlBody): array
{
    if (empty(BREVO_SMTP_USER) || empty(BREVO_SMTP_PASS)) {
        return ['success' => false, 'message' => 'SMTP credentials not configured (local mode).'];
    }
    $host = BREVO_SMTP_HOST;
    $port = BREVO_SMTP_PORT;
    $user = BREVO_SMTP_USER;
    $pass = BREVO_SMTP_PASS;
    $from = BREVO_FROM_EMAIL;
    $fromName = BREVO_FROM_NAME;

    $socket = @fsockopen($host, $port, $errno, $errstr, 10);
    if (!$socket) {
        return ['success' => false, 'message' => "Could not connect to $host:$port - $errstr ($errno)"];
    }

    $read = function() use ($socket) {
        $data = '';
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === ' ') break;
        }
        return $data;
    };

    $write = function($cmd) use ($socket) {
        fputs($socket, $cmd . "\r\n");
    };

    $banner = $read();
    if (substr($banner, 0, 3) !== '220') {
        fclose($socket);
        return ['success' => false, 'message' => "Invalid SMTP banner: $banner"];
    }

    $write("EHLO localhost");
    $ehlo = $read();

    $write("STARTTLS");
    $starttls = $read();
    if (substr($starttls, 0, 3) !== '220') {
        fclose($socket);
        return ['success' => false, 'message' => "STARTTLS failed: $starttls"];
    }

    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        return ['success' => false, 'message' => "TLS handshake failed."];
    }

    $write("EHLO localhost");
    $read();

    $write("AUTH LOGIN");
    $authResp = $read();
    if (substr($authResp, 0, 3) !== '334') {
        fclose($socket);
        return ['success' => false, 'message' => "AUTH LOGIN rejected: $authResp"];
    }

    $write(base64_encode($user));
    $userResp = $read();

    $write(base64_encode($pass));
    $passResp = $read();
    if (substr($passResp, 0, 3) !== '235') {
        fclose($socket);
        return ['success' => false, 'message' => "SMTP Authentication failed: $passResp"];
    }

    $write("MAIL FROM: <$from>");
    $mailFromResp = $read();
    if (substr($mailFromResp, 0, 3) !== '250') {
        fclose($socket);
        return ['success' => false, 'message' => "MAIL FROM rejected: $mailFromResp"];
    }

    $write("RCPT TO: <$toEmail>");
    $rcptResp = $read();
    if (substr($rcptResp, 0, 3) !== '250' && substr($rcptResp, 0, 3) !== '251') {
        fclose($socket);
        return ['success' => false, 'message' => "RCPT TO rejected: $rcptResp"];
    }

    $write("DATA");
    $dataResp = $read();
    if (substr($dataResp, 0, 3) !== '354') {
        fclose($socket);
        return ['success' => false, 'message' => "DATA rejected: $dataResp"];
    }

    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers = "From: $encodedFromName <$from>\r\n";
    $headers .= "To: <$toEmail>\r\n";
    $headers .= "Subject: $encodedSubject\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Date: " . date('r') . "\r\n";

    $message = $headers . "\r\n" . $htmlBody . "\r\n.\r\n";
    $write($message);
    $sendResp = $read();

    $write("QUIT");
    $read();
    fclose($socket);

    if (substr($sendResp, 0, 3) === '250') {
        return ['success' => true, 'message' => 'Email sent successfully via Brevo SMTP.'];
    }

    return ['success' => false, 'message' => "SMTP Send failed: $sendResp"];
}

/**
 * Universal Brevo Email Dispatcher:
 * Tries SMTP first; if SMTP fails, falls back to Brevo v3 REST API.
 *
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $htmlBody
 * @return array ['success' => bool, 'message' => string, 'method' => string]
 */
function send_brevo_email(string $toEmail, string $toName, string $subject, string $htmlBody): array
{
    // 1. Try Brevo SMTP Relay
    $smtpRes = send_brevo_smtp($toEmail, $toName, $subject, $htmlBody);
    if ($smtpRes['success']) {
        return ['success' => true, 'message' => $smtpRes['message'], 'method' => 'SMTP'];
    }

    // 2. Try Brevo REST API v3
    $apiRes = send_brevo_api($toEmail, $toName, $subject, $htmlBody);
    if ($apiRes['success']) {
        return ['success' => true, 'message' => $apiRes['message'], 'method' => 'API'];
    }

    // Both failed
    $combinedError = "SMTP: " . $smtpRes['message'] . " | API: " . $apiRes['message'];
    return [
        'success' => false,
        'message' => $combinedError,
        'method' => 'failed'
    ];
}

/**
 * Generate a beautifully styled, responsive HTML email for Resident OTP Verification
 *
 * @param string $recipientName
 * @param string $otpCode
 * @return string
 */
function build_otp_email_template(string $recipientName, string $otpCode): string
{
    $formattedOtp = substr($otpCode, 0, 3) . ' ' . substr($otpCode, 3, 3);
    $currentYear = date('Y');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Pasil - Account Verification Code</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" max-width="580" style="max-width: 580px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    
                    <!-- Top Republic/Barangay Accent Bar -->
                    <tr>
                        <td style="background: linear-gradient(90deg, #0f766e 0%, #15803d 50%, #d97706 100%); height: 6px;"></td>
                    </tr>

                    <!-- Header Banner -->
                    <tr>
                        <td style="background-color: #064e3b; padding: 28px 32px; text-align: center;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center">
                                        <div style="display: inline-block; width: 54px; height: 54px; line-height: 54px; border-radius: 50%; background-color: #ffffff; color: #064e3b; font-size: 24px; font-weight: bold; margin-bottom: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
                                            &#9877;
                                        </div>
                                        <h1 style="margin: 0; color: #ffffff; font-size: 20px; font-weight: 800; letter-spacing: 0.5px;">
                                            BARANGAY PASIL HEALTH STATION
                                        </h1>
                                        <p style="margin: 4px 0 0 0; color: #a7f3d0; font-size: 13px; font-weight: 500;">
                                            Municipality of New Lucena, Province of Iloilo
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Main Content Body -->
                    <tr>
                        <td style="padding: 36px 32px 28px 32px;">
                            <h2 style="margin: 0 0 16px 0; color: #0f172a; font-size: 20px; font-weight: 700;">
                                Resident Account Verification
                            </h2>
                            <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Hello, <strong>{$recipientName}</strong>!
                            </p>
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Thank you for registering for an official resident health portal account with the <strong>Barangay Health Worker Management System (BHWMS)</strong>. Please use the One-Time Password (OTP) below to complete your registration and verify your email address:
                            </p>

                            <!-- Big OTP Code Box -->
                            <div style="background-color: #ecfdf5; border: 2px dashed #10b981; border-radius: 12px; padding: 24px 16px; text-align: center; margin: 24px 0;">
                                <span style="display: block; font-size: 11px; font-weight: 700; color: #047857; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 8px;">
                                    Your 6-Digit One-Time Password
                                </span>
                                <div style="font-family: 'Courier New', Courier, monospace; font-size: 38px; font-weight: 800; color: #064e3b; letter-spacing: 8px; margin: 0;">
                                    {$formattedOtp}
                                </div>
                                <span style="display: block; font-size: 12px; color: #059669; font-weight: 600; margin-top: 8px;">
                                    &#9201; Valid for 10 minutes only
                                </span>
                            </div>

                            <!-- Security Notes -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; border-radius: 8px; border-left: 4px solid #f59e0b; padding: 14px 16px; margin-top: 24px;">
                                <tr>
                                    <td style="font-size: 12.5px; color: #64748b; line-height: 1.5;">
                                        <strong style="color: #92400e;">Security Reminder:</strong>
                                        Never share this code with anyone. Barangay Pasil health workers and staff will never ask for your password or verification code. If you did not request this registration, please disregard this email.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 24px 32px; text-align: center;">
                            <p style="margin: 0; font-size: 12px; color: #64748b; font-weight: 600;">
                                Barangay Health Worker Management System (BHWMS)
                            </p>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #94a3b8;">
                                Barangay Pasil, New Lucena, Iloilo, 5005 Philippines &bull; Official Health Portal
                            </p>
                            <p style="margin: 8px 0 0 0; font-size: 10px; color: #cbd5e1;">
                                &copy; {$currentYear} Barangay Pasil &bull; Powered by Brevo Email Infrastructure
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

/**
 * Generate and dispatch a resident registration OTP
 *
 * @param string $email
 * @param string $fullName
 * @return array ['success' => bool, 'otp' => string, 'method' => string, 'message' => string, 'dev_hint' => ?string]
 */
function generate_and_send_signup_otp(string $email, string $fullName): array
{
    // Generate secure 6-digit OTP
    $otp = (string)random_int(100000, 999999);
    $expiresAt = date('Y-m-d H:i:s', time() + (10 * 60)); // 10 minutes

    // Store in MySQL database
    try {
        $pdo = get_db_connection();
        // Invalidate old unverified signup OTPs for this email
        $stmtInvalidate = $pdo->prepare("UPDATE email_otps SET is_verified = 2 WHERE email = ? AND otp_type = 'resident_signup' AND is_verified = 0");
        $stmtInvalidate->execute([$email]);

        // Insert new OTP
        $stmtInsert = $pdo->prepare("INSERT INTO email_otps (email, otp_code, otp_type, is_verified, expires_at, created_at) VALUES (?, ?, 'resident_signup', 0, ?, NOW())");
        $stmtInsert->execute([$email, $otp, $expiresAt]);
    } catch (Exception $e) {
        error_log("Failed to record OTP in database: " . $e->getMessage());
    }

    // Store in Session for fast verification
    $_SESSION['resident_signup_otp'] = [
        'email' => $email,
        'code' => $otp,
        'expires_at' => time() + (10 * 60),
        'attempts' => 0,
        'created_at' => time()
    ];

    // Build Email
    $subject = "Your BHWMS Verification Code: $otp - Barangay Pasil";
    $htmlBody = build_otp_email_template($fullName, $otp);

    // Send via Brevo
    $sendResult = send_brevo_email($email, $fullName, $subject, $htmlBody);

    $devHint = null;
    if (!$sendResult['success']) {
        // Local / offline fallback: surface the OTP code so registration works without external SMTP
        $devHint = "Local Mode Notice: Live email delivery is not configured (" . $sendResult['message'] . "). For local testing, your 6-digit verification code is: $otp";
    }

    return [
        'success' => $sendResult['success'],
        'otp' => $otp,
        'method' => $sendResult['method'],
        'message' => $sendResult['message'],
        'dev_hint' => $devHint
    ];
}

/**
 * Verify submitted OTP against session and database
 *
 * @param string $email
 * @param string $submittedOtp
 * @return array ['valid' => bool, 'message' => string]
 */
function verify_resident_signup_otp(string $email, string $submittedOtp): array
{
    $cleanSubmitted = trim(str_replace(' ', '', $submittedOtp));
    if (strlen($cleanSubmitted) !== 6 || !ctype_digit($cleanSubmitted)) {
        return ['valid' => false, 'message' => 'Please enter a valid 6-digit verification code.'];
    }

    // 1. Check Session first
    if (!empty($_SESSION['resident_signup_otp'])) {
        $sessOtp = $_SESSION['resident_signup_otp'];
        if (strcasecmp($sessOtp['email'], $email) === 0) {
            if (time() > $sessOtp['expires_at']) {
                return ['valid' => false, 'message' => 'Your verification code has expired. Please request a new code.'];
            }

            if ($sessOtp['attempts'] >= 5) {
                return ['valid' => false, 'message' => 'Too many failed attempts. Please request a new verification code.'];
            }

            if ($sessOtp['code'] === $cleanSubmitted) {
                // Mark verified in DB as well
                try {
                    $pdo = get_db_connection();
                    $stmt = $pdo->prepare("UPDATE email_otps SET is_verified = 1 WHERE email = ? AND otp_code = ? AND otp_type = 'resident_signup' ORDER BY id DESC LIMIT 1");
                    $stmt->execute([$email, $cleanSubmitted]);
                } catch (Exception $e) {}

                // Mark session verified
                $_SESSION['resident_signup_otp']['verified'] = true;
                return ['valid' => true, 'message' => 'Verification successful!'];
            } else {
                $_SESSION['resident_signup_otp']['attempts'] = ($sessOtp['attempts'] ?? 0) + 1;
                $remaining = 5 - $_SESSION['resident_signup_otp']['attempts'];
                return ['valid' => false, 'message' => "Incorrect verification code. $remaining attempts remaining."];
            }
        }
    }

    // 2. Check Database fallback
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("SELECT * FROM email_otps WHERE email = ? AND otp_type = 'resident_signup' AND is_verified = 0 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($record && $record['otp_code'] === $cleanSubmitted) {
            $update = $pdo->prepare("UPDATE email_otps SET is_verified = 1 WHERE id = ?");
            $update->execute([$record['id']]);
            return ['valid' => true, 'message' => 'Verification successful!'];
        }
    } catch (Exception $e) {
        error_log("DB OTP check error: " . $e->getMessage());
    }

    return ['valid' => false, 'message' => 'Invalid or expired verification code.'];
}

/**
 * =====================================================================
 * PART 1: RESIDENT SERVICE REQUEST STATUS NOTIFICATION EMAILS
 * =====================================================================
 */

/**
 * Build responsive HTML email for Service Request status updates
 */
function build_request_status_email_template(string $recipientName, array $req): string
{
    $reqId = htmlspecialchars((string)($req['id'] ?? ''));
    $status = strtolower($req['status'] ?? 'pending');
    $statusLabel = ucfirst($status);
    $requestType = htmlspecialchars($req['request_type'] ?? 'Health Assistance Request');
    $preferredDate = !empty($req['preferred_date']) ? date('M d, Y', strtotime($req['preferred_date'])) : 'As soon as possible';
    $assignedBhw = !empty($req['bhw_name']) ? htmlspecialchars($req['bhw_name']) : 'Health Station On-Duty Team';
    $bhwPhone = !empty($req['bhw_phone']) ? htmlspecialchars($req['bhw_phone']) : '';
    $notes = !empty($req['response_notes']) ? nl2br(htmlspecialchars($req['response_notes'])) : 'No additional notes provided.';
    $currentYear = date('Y');
    $portalUrl = base_url('services/inquiries.php');

    $statusBg = '#0284c7';
    $statusText = '#ffffff';
    if ($status === 'completed') {
        $statusBg = '#16a34a';
        $statusLabel = 'Completed / Visited';
    } elseif ($status === 'scheduled') {
        $statusBg = '#0284c7';
        $statusLabel = 'Scheduled for Home Visit';
    } elseif ($status === 'cancelled') {
        $statusBg = '#64748b';
        $statusLabel = 'Cancelled';
    } elseif ($status === 'pending') {
        $statusBg = '#d97706';
        $statusLabel = 'Under Review';
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Update: Request #{$reqId} - Barangay Pasil Health Station</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" max-width="580" style="max-width: 580px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    
                    <!-- Top Republic Accent Bar -->
                    <tr>
                        <td style="background: linear-gradient(90deg, #0f766e 0%, #15803d 50%, #d97706 100%); height: 6px;"></td>
                    </tr>

                    <!-- Header Banner -->
                    <tr>
                        <td style="background-color: #064e3b; padding: 24px 32px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 19px; font-weight: 800; letter-spacing: 0.5px;">
                                BARANGAY PASIL HEALTH STATION
                            </h1>
                            <p style="margin: 4px 0 0 0; color: #a7f3d0; font-size: 12.5px; font-weight: 500;">
                                Municipality of New Lucena, Province of Iloilo
                            </p>
                        </td>
                    </tr>

                    <!-- Main Content Body -->
                    <tr>
                        <td style="padding: 32px 32px 24px 32px;">
                            <div style="display: inline-block; background-color: {$statusBg}; color: {$statusText}; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; padding: 5px 12px; border-radius: 20px; margin-bottom: 14px;">
                                Status: {$statusLabel}
                            </div>
                            <h2 style="margin: 0 0 14px 0; color: #0f172a; font-size: 20px; font-weight: 700;">
                                Update on Your Health Assistance Request
                            </h2>
                            <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Hello, <strong>{$recipientName}</strong>!
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 13.5px; line-height: 1.6; color: #475569;">
                                The Barangay Health Station team has updated the status of your request <strong>#{$reqId} ({$requestType})</strong>. Here are the details:
                            </p>

                            <!-- Request Details Card -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 24px; padding: 18px 20px;">
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b; width: 140px;">Request Type:</td>
                                    <td style="padding: 6px 0; font-size: 13px; font-weight: 700; color: #0f172a;">{$requestType}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Target / Visit Date:</td>
                                    <td style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0f172a;">{$preferredDate}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Assigned BHW:</td>
                                    <td style="padding: 6px 0; font-size: 13px; font-weight: 600; color: #0f172a;">
                                        {$assignedBhw} {$bhwPhone}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b; vertical-align: top;">Health Notes:</td>
                                    <td style="padding: 6px 0; font-size: 13px; color: #065f46; font-weight: 500; line-height: 1.5;">
                                        {$notes}
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin: 20px auto 10px auto;">
                                <tr>
                                    <td align="center" style="border-radius: 8px; background-color: #047857;">
                                        <a href="{$portalUrl}" target="_blank" style="font-size: 13.5px; font-weight: 700; color: #ffffff; text-decoration: none; padding: 12px 24px; display: inline-block; border-radius: 8px;">
                                            Open Inquiries Desk in Portal &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 32px; text-align: center;">
                            <p style="margin: 0; font-size: 11.5px; color: #64748b; font-weight: 600;">
                                Barangay Pasil Health Station &bull; BHWMS Portal
                            </p>
                            <p style="margin: 4px 0 0 0; font-size: 10.5px; color: #94a3b8;">
                                New Lucena, Iloilo, 5005 Philippines &bull; Dedicated to Community Care
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

/**
 * Dispatch status update notification to the resident
 */
function send_service_request_status_email(string $toEmail, string $toName, array $requestData): array
{
    $subject = "Status Update: Health Request #" . ($requestData['id'] ?? '') . " - Barangay Pasil Health Station";
    $htmlBody = build_request_status_email_template($toName, $requestData);
    return send_brevo_email($toEmail, $toName, $subject, $htmlBody);
}

/**
 * =====================================================================
 * PART 2: TARGETED HEALTH SERVICE ANNOUNCEMENT EMAILS
 * =====================================================================
 */

/**
 * Build responsive HTML email for Health Service & Caravan Announcements
 */
function build_announcement_email_template(string $recipientName, array $event): string
{
    $title = htmlspecialchars($event['title'] ?? 'Upcoming Health Service');
    $category = htmlspecialchars($event['category'] ?? 'General Health');
    $description = nl2br(htmlspecialchars($event['description'] ?? ''));
    $targetAudience = htmlspecialchars($event['target_audience'] ?? 'All Residents');
    $venue = htmlspecialchars($event['venue'] ?? 'Barangay Health Station, Pasil');
    $targetPurok = htmlspecialchars($event['target_purok'] ?? 'All Zones');
    $eventDate = !empty($event['event_date']) ? date('l, F d, Y', strtotime($event['event_date'])) : 'To Be Announced';
    $timeRange = (!empty($event['start_time']) && !empty($event['end_time']))
        ? date('h:i A', strtotime($event['start_time'])) . ' - ' . date('h:i A', strtotime($event['end_time']))
        : 'Morning Clinic Hours';
    $requirements = !empty($event['requirements']) ? htmlspecialchars($event['requirements']) : 'None specified';
    $contactPerson = !empty($event['contact_person']) ? htmlspecialchars($event['contact_person']) : 'Barangay Health Workers of Pasil';
    $contactPhone = !empty($event['contact_phone']) ? htmlspecialchars($event['contact_phone']) : '(033) 540-1234';
    $currentYear = date('Y');
    $portalUrl = base_url('services/index.php');

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notice: {$title} - Barangay Pasil</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" max-width="600" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    
                    <!-- Top Republic Accent Bar -->
                    <tr>
                        <td style="background: linear-gradient(90deg, #0f766e 0%, #15803d 50%, #d97706 100%); height: 6px;"></td>
                    </tr>

                    <!-- Header Banner -->
                    <tr>
                        <td style="background-color: #064e3b; padding: 26px 32px; text-align: center;">
                            <span style="display: inline-block; background-color: rgba(255,255,255,0.15); color: #a7f3d0; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; padding: 4px 12px; border-radius: 12px; margin-bottom: 8px;">
                                Official Community Health Notice
                            </span>
                            <h1 style="margin: 0; color: #ffffff; font-size: 20px; font-weight: 800; letter-spacing: 0.5px;">
                                BARANGAY PASIL HEALTH STATION
                            </h1>
                            <p style="margin: 4px 0 0 0; color: #a7f3d0; font-size: 12.5px; font-weight: 500;">
                                Municipality of New Lucena, Province of Iloilo
                            </p>
                        </td>
                    </tr>

                    <!-- Main Content Body -->
                    <tr>
                        <td style="padding: 32px 32px 24px 32px;">
                            <div style="display: inline-block; background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                                {$category}
                            </div>
                            <h2 style="margin: 0 0 14px 0; color: #0f172a; font-size: 22px; font-weight: 800; line-height: 1.3;">
                                {$title}
                            </h2>
                            <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                                Dear <strong>{$recipientName}</strong>,
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 13.5px; line-height: 1.6; color: #475569;">
                                We are pleased to announce an upcoming community health event specially tailored for your sector in Barangay Pasil:
                            </p>

                            <!-- Date / Time / Venue Highlight Card -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ecfdf5; border-left: 4px solid #10b981; border-radius: 8px; margin-bottom: 22px; padding: 18px 20px;">
                                <tr>
                                    <td style="padding: 5px 0; font-size: 13px; color: #065f46; font-weight: 600; width: 120px;">&#128197; Date:</td>
                                    <td style="padding: 5px 0; font-size: 13.5px; font-weight: 800; color: #064e3b;">{$eventDate}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 5px 0; font-size: 13px; color: #065f46; font-weight: 600;">&#9200; Time:</td>
                                    <td style="padding: 5px 0; font-size: 13px; font-weight: 700; color: #064e3b;">{$timeRange}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 5px 0; font-size: 13px; color: #065f46; font-weight: 600;">&#128205; Venue:</td>
                                    <td style="padding: 5px 0; font-size: 13px; font-weight: 700; color: #064e3b;">{$venue}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 5px 0; font-size: 13px; color: #065f46; font-weight: 600;">&#128101; Target Sector:</td>
                                    <td style="padding: 5px 0; font-size: 13px; font-weight: 700; color: #064e3b;">{$targetAudience} ({$targetPurok})</td>
                                </tr>
                            </table>

                            <!-- Description -->
                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px 20px; margin-bottom: 20px;">
                                <h4 style="margin: 0 0 8px 0; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b;">About this Service</h4>
                                <div style="font-size: 13.5px; line-height: 1.6; color: #334155;">
                                    {$description}
                                </div>
                            </div>

                            <!-- Requirements & Contacts -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom: 24px;">
                                <tr>
                                    <td style="padding-bottom: 10px; font-size: 12.5px; color: #64748b;">
                                        <strong>Requirements / What to bring:</strong> {$requirements}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size: 12.5px; color: #64748b;">
                                        <strong>Assisting Staff / Hotline:</strong> {$contactPerson} &bull; {$contactPhone}
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin: 10px auto 10px auto;">
                                <tr>
                                    <td align="center" style="border-radius: 8px; background-color: #047857;">
                                        <a href="{$portalUrl}" target="_blank" style="font-size: 13.5px; font-weight: 700; color: #ffffff; text-decoration: none; padding: 12px 28px; display: inline-block; border-radius: 8px;">
                                            View Health Services Portal &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 22px 32px; text-align: center;">
                            <p style="margin: 0; font-size: 12px; color: #64748b; font-weight: 600;">
                                Barangay Health Worker Management System (BHWMS)
                            </p>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #94a3b8;">
                                Barangay Pasil, New Lucena, Iloilo, 5005 Philippines
                            </p>
                            <p style="margin: 8px 0 0 0; font-size: 10px; color: #cbd5e1;">
                                &copy; {$currentYear} Barangay Pasil &bull; Brevo Healthcare Relay
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
}

/**
 * Dispatch single announcement email to resident
 */
function send_event_announcement_email(string $toEmail, string $toName, array $eventData): array
{
    $subject = "Health Notice: " . ($eventData['title'] ?? 'Community Service') . " - Barangay Pasil";
    $htmlBody = build_announcement_email_template($toName, $eventData);
    return send_brevo_email($toEmail, $toName, $subject, $htmlBody);
}

/**
 * Find and notify all residents matching event target audience & purok
 */
function dispatch_announcement_to_targets(int $serviceId, array $eventData): array
{
    $pdo = get_db_connection();
    $targetAudience = strtolower($eventData['target_audience'] ?? 'all');
    $targetPurok = $eventData['target_purok'] ?? 'All Zones';

    // Audience profile keywords
    $isMaternal = (strpos($targetAudience, 'pregnant') !== false || strpos($targetAudience, 'maternal') !== false || strpos($targetAudience, 'prenatal') !== false);
    $isLactating = (strpos($targetAudience, 'lactat') !== false || strpos($targetAudience, 'breastfeed') !== false);
    $isInfant = (strpos($targetAudience, 'infant') !== false || strpos($targetAudience, 'child') !== false || strpos($targetAudience, 'timbang') !== false || strpos($targetAudience, 'immuniz') !== false || strpos($targetAudience, 'baby') !== false);
    $isSenior = (strpos($targetAudience, 'senior') !== false || strpos($targetAudience, 'elder') !== false || strpos($targetAudience, '60') !== false);
    $isHyperDiab = (strpos($targetAudience, 'hyper') !== false || strpos($targetAudience, 'diabet') !== false || strpos($targetAudience, 'bp') !== false || strpos($targetAudience, 'sugar') !== false || strpos($targetAudience, 'maintenance') !== false);
    $isPwd = (strpos($targetAudience, 'pwd') !== false || strpos($targetAudience, 'disab') !== false);
    $isSoloParent = (strpos($targetAudience, 'solo parent') !== false || strpos($targetAudience, 'single parent') !== false);
    $isMalnourished = (strpos($targetAudience, 'malnutrition') !== false || strpos($targetAudience, 'malnourish') !== false || strpos($targetAudience, 'underweight') !== false);
    $isBedridden = (strpos($targetAudience, 'bedridden') !== false || strpos($targetAudience, 'homebound') !== false);
    $is4Ps = (strpos($targetAudience, '4ps') !== false || strpos($targetAudience, 'pantawid') !== false);
    
    $isSpecific = ($isMaternal || $isLactating || $isInfant || $isSenior || $isHyperDiab || $isPwd || $isSoloParent || $isMalnourished || $isBedridden || $is4Ps);
    $isGeneral = !$isSpecific || (strpos($targetAudience, 'all') !== false);

    $sql = "
        SELECT DISTINCT u.id AS user_id, u.name, u.email, u.phone_number, COALESCE(u.purok, h.purok) AS purok
        FROM users u
        LEFT JOIN residents r ON (r.linked_user_id = u.id)
        LEFT JOIN households h ON (r.household_id = h.id OR h.head_name LIKE CONCAT('%', u.name, '%'))
        WHERE u.role = 'resident' 
          AND u.email IS NOT NULL 
          AND u.email != ''
          AND u.is_active = 1
    ";

    $params = [];

    // Filter by Sitio/Zone if specified
    if (!empty($targetPurok) && strcasecmp($targetPurok, 'All Zones') !== 0) {
        $sql .= " AND (u.purok LIKE :purok OR h.purok LIKE :purok)";
        $params['purok'] = '%' . $targetPurok . '%';
    }

    // Filter by clinical indicators if targeted
    if (!$isGeneral) {
        $conds = [];
        if ($isMaternal) {
            $conds[] = "(r.is_pregnant = 1)";
        }
        if ($isLactating) {
            $conds[] = "(r.is_lactating = 1)";
        }
        if ($isInfant) {
            $conds[] = "(r.is_infant = 1 OR TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) < 6)";
        }
        if ($isSenior) {
            $conds[] = "(r.is_senior = 1 OR TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) >= 60)";
        }
        if ($isHyperDiab) {
            $conds[] = "(r.has_hypertension = 1 OR r.has_diabetes = 1)";
        }
        if ($isPwd) {
            $conds[] = "(r.is_pwd = 1)";
        }
        if ($isSoloParent) {
            $conds[] = "(r.is_solo_parent = 1 OR r.civil_status = 'Solo Parent' OR r.medical_notes LIKE '%solo parent%')";
        }
        if ($isMalnourished) {
            $conds[] = "(r.has_malnutrition = 1)";
        }
        if ($isBedridden) {
            $conds[] = "(r.is_bedridden = 1 OR r.medical_notes LIKE '%bedridden%')";
        }
        if ($is4Ps) {
            $conds[] = "(h.income_bracket LIKE '%4Ps%')";
        }
        if (!empty($conds)) {
            $sql .= " AND (" . implode(' OR ', $conds) . ")";
        }
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fallback: If no clinical matches were found or general broadcast, notify all active resident users in that zone/barangay
    if (empty($recipients)) {
        $fbSql = "SELECT id AS user_id, name, email, phone_number, purok FROM users WHERE role = 'resident' AND email IS NOT NULL AND email != '' AND is_active = 1";
        $fbParams = [];
        if (!empty($targetPurok) && strcasecmp($targetPurok, 'All Zones') !== 0) {
            $fbSql .= " AND purok LIKE :purok";
            $fbParams['purok'] = '%' . $targetPurok . '%';
        }
        $fbStmt = $pdo->prepare($fbSql);
        $fbStmt->execute($fbParams);
        $recipients = $fbStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $sentCount = 0;
    $failedCount = 0;

    foreach ($recipients as $rec) {
        // In-app Notification
        create_notification(
            (int)$rec['user_id'],
            null,
            "Notice: " . ($eventData['title'] ?? 'Health Caravan'),
            "Scheduled on " . date('M d, Y', strtotime($eventData['event_date'] ?? date('Y-m-d'))) . " at " . ($eventData['venue'] ?? 'Barangay Health Station') . ". Target: " . ($eventData['target_audience'] ?? 'All Residents'),
            'service_announcement',
            'services/index.php'
        );

        // Brevo Email
        $res = send_event_announcement_email($rec['email'], $rec['name'], $eventData);
        if ($res['success']) {
            $sentCount++;
        } else {
            $failedCount++;
        }
    }

    return [
        'total' => count($recipients),
        'sent' => $sentCount,
        'failed' => $failedCount,
        'recipients' => $recipients
    ];
}


