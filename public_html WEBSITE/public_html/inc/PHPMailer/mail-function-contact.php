<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

function sendMailWithTurnstile(array $data, array $options): array
{
    global $con, $site_url;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // =========================
    // IP Rate Limit
    // =========================
    $check_ip = $options['check_ip'] ?? true;
    if ($check_ip) {
        $ip_log_file = __DIR__ . '/rate_limit.json';
        $ip_log = [];

        if (file_exists($ip_log_file)) {
            $json = file_get_contents($ip_log_file);
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $ip_log = $decoded;
            }
        }

        $last_time = isset($ip_log[$ip]) ? (int)$ip_log[$ip] : 0;

        if (time() - $last_time < 10) {
            return [
                'success' => false,
                'message' => 'I just sent a message, please wait 10 seconds.'
            ];
        }

        $ip_log[$ip] = time();
        file_put_contents($ip_log_file, json_encode($ip_log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    // =========================
    // Spam Timing Protection
    // =========================
    $skip_spam = $options['skip_spam_check'] ?? false;
    if (!$skip_spam) {
        $form_start = isset($data['form_start_time']) ? (int)$data['form_start_time'] : time();
        if ((time() - $form_start) < 2) {
            return [
                'success' => false,
                'message' => 'Abnormal transmission detected.'
            ];
        }
    }

    // =========================
    // Block Words Filter
    // =========================
    $block_words = $options['block_words'] ?? ['spam', 'badword', 'sex'];
    $check_words = $options['check_block_words'] ?? true;

    if ($check_words) {
        foreach ($data as $val) {
            if (!is_scalar($val)) {
                continue;
            }

            foreach ($block_words as $word) {
                if ($word !== '' && stripos((string)$val, $word) !== false) {
                    return [
                        'success' => false,
                        'message' => 'Prohibited words were detected in the message.'
                    ];
                }
            }
        }
    }

    // =========================
    // Cloudflare Turnstile
    // =========================
    $disable_turnstile = $options['disable_turnstile'] ?? false;

    if (!$disable_turnstile) {
        $turnstile_response = trim($data['cf-turnstile-response'] ?? '');

        if (!$skip_spam && $turnstile_response === '') {
            return [
                'success' => false,
                'message' => 'Verification by Turnstile is required.'
            ];
        }

        if (!$skip_spam) {
            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'secret'   => '0x4AAAAAADVDf0XV4NSbeS783Q2kDZ1qvpA',
                    'response' => $turnstile_response,
                    'remoteip' => $ip,
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
            ]);

            $verify = curl_exec($ch);
            curl_close($ch);

            $verifyData = json_decode((string)$verify, true);

            if (empty($verifyData['success'])) {
                return [
                    'success' => false,
                    'message' => 'Turnstile verification failed.'
                ];
            }
        }
    }

    // =========================
    // Base Variables
    // =========================

    $siteUrl = isset($site_url) ? trim((string)$site_url) : '';
    if ($siteUrl === '') {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $siteUrl = 'https://' . preg_replace('/^www\./i', '', $host) . '/';
    }

    $domain = rtrim($siteUrl, '/') . '/';

$logoPath = '';

if (isset($rowhome) && is_array($rowhome)) {
    $logoPath = trim((string) (
        $rowhome['site_logo']
        ?? $rowhome['logo']
        ?? $rowhome['logoweb']
        ?? ''
    ));
}

if ($logoPath === '' && function_exists('bt_get_settings_row')) {
    $settingsRow = bt_get_settings_row($con);

    if (is_array($settingsRow)) {
        $logoPath = trim((string) (
            $settingsRow['site_logo']
            ?? $settingsRow['logo']
            ?? $settingsRow['logoweb']
            ?? ''
        ));
    }
}

if ($logoPath === '' && isset($con) && $con instanceof mysqli) {
    $settingsSql = "
        SELECT *
        FROM settings
        WHERE id = 1
        LIMIT 1
    ";

    $settingsRes = mysqli_query($con, $settingsSql);

    if ($settingsRes && ($settingsRow = mysqli_fetch_assoc($settingsRes))) {
        $logoPath = trim((string) (
            $settingsRow['site_logo']
            ?? $settingsRow['logo']
            ?? $settingsRow['logoweb']
            ?? ''
        ));
    }
}

if ($logoPath === '') {
    $logoPath = 'assets/images/logo.png';
}

    $logoUrl = '';
    if ($logoPath !== '') {
        if (preg_match('~^https?://~i', $logoPath)) {
            $logoUrl = $logoPath;
        } else {
            $logoUrl = rtrim($siteUrl, '/') . '/' . ltrim($logoPath, '/');
        }
    }

    $safeLogoUrl = htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8');

    $fromName    = trim((string)($options['from_name'] ?? 'Website'));
    $toEmail     = trim((string)($options['to'] ?? ''));
    $subject     = trim((string)($options['subject'] ?? 'New Message'));
    $pageName    = trim((string)($options['page_name'] ?? 'New Form Submission'));
    $sendFields  = $options['send_fields'] ?? [];
    $fieldLabels = $options['field_labels'] ?? [];

    if ($toEmail === '') {
        return [
            'success' => false,
            'message' => 'Recipient email is missing.'
        ];
    }

    $logoBlock = $logoUrl !== ''
        ? '<div class="email-logo" style="text-align:center;margin:0 0 18px 0;">
                <img src="' . $safeLogoUrl . '" alt="' . htmlspecialchars($fromName, ENT_QUOTES, 'UTF-8') . '" style="display:block;margin:0 auto;max-width:220px;max-height:78px;width:auto;height:auto;">
           </div>'
        : '';

    // =========================
    // Build Fields HTML
    // =========================
    $rowsHtml = '';
    $rowIndex = 0;

    foreach ($sendFields as $field) {
        if ($field === 'siteurl') {
            continue;
        }

        if (!isset($data[$field]) || $data[$field] === '') {
            continue;
        }

        $label = $fieldLabels[$field] ?? ucwords(str_replace('_', ' ', $field));
        $rawValue = is_scalar($data[$field]) ? (string)$data[$field] : '';

        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $safeValue = nl2br(htmlspecialchars($rawValue, ENT_QUOTES, 'UTF-8'));

        if ($field === 'idtrip' && !empty($data['siteurl'])) {
            $url  = htmlspecialchars((string)$data['siteurl'], ENT_QUOTES, 'UTF-8');
            $text = htmlspecialchars($rawValue, ENT_QUOTES, 'UTF-8');
            $safeValue = '<a href="' . $url . '" target="_blank" style="color:#0b5ed7;text-decoration:none;font-weight:700;">' . $text . '</a>';
        }

        if ($field === 'customermobile') {
            $phone = preg_replace('/[^0-9+]/', '', $rawValue);
            $text  = htmlspecialchars($rawValue, ENT_QUOTES, 'UTF-8');
            $safeValue = '<a href="tel:' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '" style="color:#0b5ed7;text-decoration:none;font-weight:700;">' . $text . '</a>';
        }

        if ($field === 'total') {
            $safeValue = '$ ' . htmlspecialchars($rawValue, ENT_QUOTES, 'UTF-8');
        }

        $rowBg = ($rowIndex % 2 === 0) ? '#ffffff' : '#f8fafc';

        $rowsHtml .= '
            <tr>
                <td class="stack-column label-cell" style="padding:16px 18px;background:' . $rowBg . ';border-bottom:1px solid #e9edf3;width:220px;font-size:14px;line-height:1.6;font-weight:700;color:#1f2937;vertical-align:top;">
                    ' . $safeLabel . '
                </td>
                <td class="stack-column value-cell" style="padding:16px 18px;background:' . $rowBg . ';border-bottom:1px solid #e9edf3;font-size:14px;line-height:1.8;color:#475467;vertical-align:top;word-break:break-word;">
                    ' . $safeValue . '
                </td>
            </tr>
        ';

        $rowIndex++;
    }

    if ($rowsHtml === '') {
        $rowsHtml = '
            <tr>
                <td colspan="2" style="padding:22px;text-align:center;color:#667085;font-size:14px;">
                    No submitted fields were available.
                </td>
            </tr>
        ';
    }

    // =========================
    // Email HTML
    // =========================
    $body = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</title>
    <style>
        body, table, td, a {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        img {
            -ms-interpolation-mode: bicubic;
            border: 0;
            outline: none;
            text-decoration: none;
        }

        table {
            border-collapse: collapse !important;
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background-color: #eef2f7;
            font-family: Arial, Helvetica, sans-serif;
        }

        a {
            text-decoration: none;
        }

        @media screen and (max-width: 640px) {
            .container {
                width: 100% !important;
            }

            .mobile-padding {
                padding-left: 16px !important;
                padding-right: 16px !important;
            }

            .hero-padding {
                padding: 28px 20px !important;
            }

            .content-padding {
                padding: 20px 16px !important;
            }

            .footer-padding {
                padding: 20px 16px !important;
            }

            .hero-title {
                font-size: 24px !important;
                line-height: 1.4 !important;
            }

            .hero-text {
                font-size: 14px !important;
                line-height: 1.8 !important;
            }

            .stack-column {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            .label-cell {
                padding-bottom: 8px !important;
                border-bottom: none !important;
            }

            .value-cell {
                padding-top: 0 !important;
                border-top: none !important;
            }

            .card-radius-top {
                border-radius: 18px 18px 0 0 !important;
            }

            .card-radius-bottom {
                border-radius: 0 0 18px 18px !important;
            }

            .email-logo img {
                max-width: 180px !important;
                max-height: 64px !important;
            }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#eef2f7;font-family:Arial,Helvetica,sans-serif;">
    <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color:#eef2f7;">
        <tr>
            <td align="center" class="mobile-padding" style="padding:30px 14px;">

                <table width="760" border="0" cellpadding="0" cellspacing="0" class="container" style="width:760px;max-width:760px;">
                    <tr>
                        <td class="hero-padding card-radius-top" style="background:linear-gradient(135deg,#0f172a 0%,#0b5ed7 55%,#3b82f6 100%);padding:32px 34px;border-radius:24px 24px 0 0;text-align:center;">
                            ' . $logoBlock . '
              

                            <div class="hero-title" style="color:#ffffff;font-size:30px;line-height:1.35;font-weight:800;margin:0 0 12px 0;">
                                ' . htmlspecialchars($pageName, ENT_QUOTES, 'UTF-8') . '
                            </div>

                     
                        </td>
                    </tr>

                    <tr>
                        <td class="content-padding" style="background:#ffffff;padding:26px 26px 12px 26px;border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="border:1px solid #e9edf3;border-radius:18px;overflow:hidden;background:#ffffff;">
                                ' . $rowsHtml . '
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="content-padding" style="background:#ffffff;padding:8px 26px 26px 26px;border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e9edf3;border-radius:16px;">
                                <tr>
                                    <td style="padding:18px 18px;color:#667085;font-size:13px;line-height:1.9;">
                                        You have received this email because you are registered at
                                        <strong style="color:#344054;">' . htmlspecialchars($fromName, ENT_QUOTES, 'UTF-8') . '</strong>,
                                        to ensure the implementation of our Terms of Service and for other legitimate matters.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="footer-padding card-radius-bottom" style="background:#f9fbfd;padding:24px 26px;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 24px 24px;text-align:center;">
                            <div style="font-size:13px;line-height:1.8;color:#475467;margin-bottom:8px;">
                                © ' . date('Y') . ' All Rights Reserved.
                            </div>
                            <div style="font-size:13px;line-height:1.8;">
                                <a href="' . htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') . '" target="_blank" style="color:#0b5ed7;font-weight:700;text-decoration:none;">
                                    ' . htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') . '
                                </a>
                            </div>
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>
</body>
</html>';

    // =========================
    // Send by PHPMailer
    // =========================
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'booking@signaturehouseluxor.com';
        $mail->Password = 'aP#d4v3@&1';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->Timeout = 10;
        $mail->SMTPKeepAlive = false;

        $mail->setFrom($mail->Username, $fromName);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();

        file_put_contents(
            __DIR__ . '/mail_log.txt',
            "[" . date('Y-m-d H:i:s') . "] Done Sent to: " . $toEmail . PHP_EOL,
            FILE_APPEND
        );

        return [
            'success' => true,
            'message' => 'Sent successfully'
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Not Sent: ' . $mail->ErrorInfo
        ];
    }
}
?>