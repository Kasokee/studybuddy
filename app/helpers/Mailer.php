<?php

/**
 * Mailer – Brevo (formerly Sendinblue) Transactional Email Helper
 *
 * Uses the Brevo REST API v3 directly (no SDK required).
 * API key is read from the BREVO_API_KEY environment variable.
 *
 * Usage:
 *   $result = Mailer::sendOtp('juan@example.com', 'Juan', '483920');
 *   if ($result['success']) { ... }
 *   else { echo $result['error']; }
 */

class Mailer
{
    private const API_URL = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Send an OTP verification email.
     *
     * @param string $toEmail   Recipient email address
     * @param string $toName    Recipient display name
     * @param string $otp       The 6-digit OTP code
     * @return array{success: bool, error: string|null}
     */
    public static function sendOtp(string $toEmail, string $toName, string $otp): array
    {
        $appName   = APP_NAME;
        $fromEmail = env('MAIL_FROM_EMAIL');
        $fromName  = env('MAIL_FROM_NAME',  APP_NAME);

        $subject   = "Your {$appName} Verification Code: {$otp}";

        $htmlBody = self::otpEmailHtml($toName, $otp, $appName);
        $textBody = self::otpEmailText($toName, $otp, $appName);

        $payload = [
            'sender'      => ['name' => $fromName, 'email' => $fromEmail],
            'to'          => [['name' => $toName, 'email' => $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody,
        ];

        return self::post($payload);
    }

    /**
     * Low-level POST to Brevo API.
     */
    private static function post(array $payload): array
    {
        $apiKey = env('BREVO_API_KEY', '');

        if (empty($apiKey) || $apiKey === 'your-brevo-api-key-here') {
            if (APP_ENV === 'development') {
                $logLine = date('Y-m-d H:i:s') . ' | MAIL (dev, not sent) | '
                    . json_encode($payload) . PHP_EOL;
                file_put_contents(STORAGE_PATH . '/logs/mail.log', $logLine, FILE_APPEND);
                return ['success' => true, 'error' => null];
            }
            return ['success' => false, 'error' => 'BREVO_API_KEY is not configured.'];
        }

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'api-key: ' . $apiKey,
                'content-type: application/json',
            ],
            CURLOPT_TIMEOUT        => 15,
        ]);

        $response   = curl_exec($ch);
        $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError  = curl_error($ch);
        curl_close($ch);

        // Debug: log everything
        $debugInfo = [
            'payload'   => $payload,
            'http_code' => $httpCode,
            'curlError' => $curlError,
            'response'  => $response
        ];
        error_log('Mailer DEBUG: ' . json_encode($debugInfo));

        if ($curlError) {
            return ['success' => false, 'error' => 'Email service unavailable: ' . $curlError];
        }

        $body = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'error' => null];
        }

        // Show the real Brevo message
        $errMsg = $body['message'] ?? "Brevo API error (HTTP $httpCode)";
        return ['success' => false, 'error' => $errMsg, 'raw_response' => $response];
    }

    // ── Email templates ──────────────────────────────────────────

    private static function otpEmailHtml(string $name, string $otp, string $appName): string
    {
        $firstName = htmlspecialchars(explode(' ', $name)[0]);
        $digits    = str_split($otp);

        $digitBoxes = '';
        foreach ($digits as $d) {
            $digitBoxes .= "
              <td style=\"padding:0 4px\">
                <div style=\"width:44px;height:52px;background:#f0f2f8;border-radius:10px;
                             font-family:'Segoe UI',Arial,sans-serif;font-size:26px;
                             font-weight:700;color:#111827;text-align:center;
                             line-height:52px;display:inline-block\">
                  {$d}
                </div>
              </td>";
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f6f7fb;font-family:'Segoe UI',Arial,sans-serif">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f6f7fb;padding:40px 0">
    <tr><td align="center">
      <table width="520" cellpadding="0" cellspacing="0"
             style="background:#ffffff;border-radius:16px;overflow:hidden;
                    box-shadow:0 4px 24px rgba(79,110,247,.10)">

        <!-- Header -->
        <tr>
          <td style="background:linear-gradient(135deg,#4f6ef7,#3a56e0);padding:32px 40px;text-align:center">
            <div style="font-size:28px;margin-bottom:8px"><i class="fa fa-book" style="color: #4f6ef7;" aria-hidden="true"></i></div>
            <div style="color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-.3px">
              {$appName}
            </div>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:36px 40px">
            <p style="margin:0 0 8px;font-size:20px;font-weight:700;color:#111827">
              Hi {$firstName}! 👋
            </p>
            <p style="margin:0 0 24px;font-size:14px;color:#6b7280;line-height:1.6">
              Thanks for signing up for {$appName}. Use the verification code below
              to confirm your email address and activate your account.
            </p>

            <!-- OTP Digits -->
            <div style="text-align:center;margin:28px 0">
              <p style="margin:0 0 16px;font-size:12px;font-weight:600;text-transform:uppercase;
                         letter-spacing:.08em;color:#9ca3af">Your verification code</p>
              <table cellpadding="0" cellspacing="0" style="margin:0 auto">
                <tr>{$digitBoxes}</tr>
              </table>
              <p style="margin:16px 0 0;font-size:12px;color:#9ca3af">
                ⏱ This code expires in <strong>10 minutes</strong>
              </p>
            </div>

            <hr style="border:none;border-top:1px solid #e4e7ef;margin:24px 0">

            <p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.6">
              If you didn't create a {$appName} account, you can safely ignore this email.
              Never share your OTP with anyone.
            </p>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#f6f7fb;padding:20px 40px;text-align:center;
                     font-size:11px;color:#9ca3af;border-top:1px solid #e4e7ef">
            © {$appName} · Secure verification email
          </td>
        </tr>

      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    private static function otpEmailText(string $name, string $otp, string $appName): string
    {
        $firstName = explode(' ', $name)[0];
        return "Hi {$firstName},\n\n"
            . "Your {$appName} verification code is: {$otp}\n\n"
            . "This code expires in 10 minutes.\n\n"
            . "If you didn't create a {$appName} account, please ignore this email.\n\n"
            . "— The {$appName} Team";
    }
}
