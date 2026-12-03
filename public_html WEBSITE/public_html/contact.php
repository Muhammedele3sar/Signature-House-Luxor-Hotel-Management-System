<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

if (file_exists(__DIR__ . '/inc/functions.php')) {
    require_once __DIR__ . '/inc/functions.php';
}

require_once __DIR__ . '/inc/PHPMailer/mail-function-contact.php';

$pageTitle = 'Contact Us';
$pageDescription = 'Contact Signature House Luxor for apartment booking, questions and guest support.';

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

if (!function_exists('sh_h')) {
    function sh_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('sh_post')) {
    function sh_post(string $key, string $default = ''): string
    {
        return trim((string) ($_POST[$key] ?? $default));
    }
}

if (!function_exists('sh_value')) {
    function sh_value(string $key, string $default = ''): string
    {
        return sh_h(sh_post($key, $default));
    }
}

if (!function_exists('sh_db')) {
    function sh_db()
    {
        global $pdo, $db, $con;

        if (isset($pdo) && $pdo instanceof PDO) {
            return $pdo;
        }

        if (isset($db) && $db instanceof PDO) {
            return $db;
        }

        if (isset($con) && $con instanceof PDO) {
            return $con;
        }

        if (isset($con) && $con instanceof mysqli) {
            return $con;
        }

        return null;
    }
}

if (!function_exists('sh_table_exists')) {
    function sh_table_exists(string $table): bool
    {
        $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

        if ($safeTable === '') {
            return false;
        }

        $db = sh_db();

        try {
            if ($db instanceof PDO) {
                $stmt = $db->query("SHOW TABLES LIKE " . $db->quote($safeTable));

                return $stmt && (bool) $stmt->fetchColumn();
            }

            if ($db instanceof mysqli) {
                $safeTableEscaped = mysqli_real_escape_string($db, $safeTable);
                $res = mysqli_query($db, "SHOW TABLES LIKE '{$safeTableEscaped}'");

                return $res && mysqli_num_rows($res) > 0;
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
}

if (!function_exists('sh_fetch_one')) {
    function sh_fetch_one(string $sql): array
    {
        $db = sh_db();

        try {
            if ($db instanceof PDO) {
                $stmt = $db->query($sql);
                $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

                return is_array($row) ? $row : [];
            }

            if ($db instanceof mysqli) {
                $res = mysqli_query($db, $sql);
                $row = $res ? mysqli_fetch_assoc($res) : false;

                return is_array($row) ? $row : [];
            }
        } catch (Throwable $e) {
            return [];
        }

        return [];
    }
}

if (!function_exists('sh_fetch_settings')) {
    function sh_fetch_settings(): array
    {
        global $con;

        if (function_exists('bt_get_settings_row') && isset($con)) {
            try {
                $settings = bt_get_settings_row($con);

                if (is_array($settings) && !empty($settings)) {
                    return $settings;
                }
            } catch (Throwable $e) {
                // Continue to manual settings fetch.
            }
        }

        foreach (['site_settings', 'settings'] as $table) {
            if (!sh_table_exists($table)) {
                continue;
            }

            $row = sh_fetch_one("SELECT * FROM `{$table}` WHERE id = 1 LIMIT 1");

            if (!empty($row)) {
                return $row;
            }
        }

        return [];
    }
}

if (!function_exists('sh_ensure_contact_messages_table')) {
    function sh_ensure_contact_messages_table(): bool
    {
        if (sh_table_exists('contact_messages')) {
            return true;
        }

        $db = sh_db();

        $sql = "
            CREATE TABLE IF NOT EXISTS `contact_messages` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                `email` VARCHAR(255) DEFAULT NULL,
                `mobile` VARCHAR(80) DEFAULT NULL,
                `whatsapp` VARCHAR(80) DEFAULT NULL,
                `subject` VARCHAR(255) DEFAULT NULL,
                `message` TEXT DEFAULT NULL,
                `ip_address` VARCHAR(80) DEFAULT NULL,
                `user_agent` TEXT DEFAULT NULL,
                `status` ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_contact_status` (`status`),
                KEY `idx_contact_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";

        try {
            if ($db instanceof PDO) {
                $db->exec($sql);

                return true;
            }

            if ($db instanceof mysqli) {
                return (bool) mysqli_query($db, $sql);
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
}

if (!function_exists('sh_insert_contact_message')) {
    function sh_insert_contact_message(array $data): bool
    {
        if (!sh_ensure_contact_messages_table()) {
            return false;
        }

        $db = sh_db();

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $mobile = trim((string) ($data['customermobile'] ?? ''));
        $whatsapp = trim((string) ($data['whatsapp'] ?? ''));
        $subject = trim((string) ($data['subject'] ?? 'Contact Us'));
        $message = trim((string) ($data['message'] ?? ''));
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        try {
            if ($db instanceof PDO) {
                $stmt = $db->prepare("
                    INSERT INTO `contact_messages`
                        (`name`, `email`, `mobile`, `whatsapp`, `subject`, `message`, `ip_address`, `user_agent`, `status`, `created_at`)
                    VALUES
                        (:name, :email, :mobile, :whatsapp, :subject, :message, :ip_address, :user_agent, 'new', NOW())
                ");

                return $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':mobile' => $mobile,
                    ':whatsapp' => $whatsapp,
                    ':subject' => $subject,
                    ':message' => $message,
                    ':ip_address' => $ipAddress,
                    ':user_agent' => $userAgent,
                ]);
            }

            if ($db instanceof mysqli) {
                $stmt = mysqli_prepare(
                    $db,
                    "
                    INSERT INTO `contact_messages`
                        (`name`, `email`, `mobile`, `whatsapp`, `subject`, `message`, `ip_address`, `user_agent`, `status`, `created_at`)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, 'new', NOW())
                    "
                );

                if (!$stmt) {
                    return false;
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssssss',
                    $name,
                    $email,
                    $mobile,
                    $whatsapp,
                    $subject,
                    $message,
                    $ipAddress,
                    $userAgent
                );

                return mysqli_stmt_execute($stmt);
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
}

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
*/

$rowhome = sh_fetch_settings();

$siteName = trim((string) (
    $rowhome['site_name']
    ?? $rowhome['sitename']
    ?? $rowhome['website_name']
    ?? 'Signature House Luxor'
));

$adminEmail = trim((string) (
    $rowhome['email']
    ?? $rowhome['emailaddress']
    ?? $rowhome['email_address']
    ?? $rowhome['site_email']
    ?? $rowhome['admin_email']
    ?? $rowhome['contact_email']
    ?? $rowhome['booking_email']
    ?? $rowhome['mail']
    ?? $rowhome['gmail']
    ?? ''
));

if ($adminEmail === '') {
    $adminEmail = 'booking@signaturehouseluxor.com';
}

$sitePhone = trim((string) (
    $rowhome['phone']
    ?? $rowhome['mobile']
    ?? $rowhome['telephone']
    ?? $rowhome['tel']
    ?? ''
));

$siteWhatsapp = trim((string) (
    $rowhome['whatsapp']
    ?? $rowhome['whatsapp_number']
    ?? $rowhome['mobile_whatsapp']
    ?? ''
));

$siteAddress = trim((string) (
    $rowhome['address']
    ?? $rowhome['site_address']
    ?? 'Luxor, Egypt'
));

$turnstileSiteKey = trim((string) (
    $rowhome['turnstile_site_key']
    ?? $rowhome['cf_turnstile_site_key']
    ?? $rowhome['cloudflare_turnstile_site_key']
    ?? '0x4AAAAAADVDf6jKAiABWqrT'
));

$socialLinks = [
    [
        'key' => 'facebook',
        'url' => trim((string) ($rowhome['facebook'] ?? $rowhome['facebook_url'] ?? '')),
        'icon' => 'fa-brands fa-facebook-f',
        'label' => 'Facebook',
    ],
    [
        'key' => 'instagram',
        'url' => trim((string) ($rowhome['instagram'] ?? $rowhome['instagram_url'] ?? '')),
        'icon' => 'fa-brands fa-instagram',
        'label' => 'Instagram',
    ],
    [
        'key' => 'twitter',
        'url' => trim((string) ($rowhome['twitter'] ?? $rowhome['x_url'] ?? $rowhome['twitter_url'] ?? '')),
        'icon' => 'fa-brands fa-x-twitter',
        'label' => 'X',
    ],
    [
        'key' => 'linkedin',
        'url' => trim((string) ($rowhome['linkedin'] ?? $rowhome['linkedin_url'] ?? '')),
        'icon' => 'fa-brands fa-linkedin-in',
        'label' => 'LinkedIn',
    ],
    [
        'key' => 'youtube',
        'url' => trim((string) ($rowhome['youtube'] ?? $rowhome['youtube_url'] ?? '')),
        'icon' => 'fa-brands fa-youtube',
        'label' => 'YouTube',
    ],
    [
        'key' => 'tiktok',
        'url' => trim((string) ($rowhome['tiktok'] ?? $rowhome['tiktok_url'] ?? '')),
        'icon' => 'fa-brands fa-tiktok',
        'label' => 'TikTok',
    ],
    [
        'key' => 'whatsapp',
        'url' => $siteWhatsapp !== '' ? 'https://wa.me/' . preg_replace('/\D+/', '', $siteWhatsapp) : '',
        'icon' => 'fa-brands fa-whatsapp',
        'label' => 'WhatsApp',
    ],
];

$socialLinks = array_values(array_filter($socialLinks, static function (array $item): bool {
    return trim((string) ($item['url'] ?? '')) !== '';
}));

/*
|--------------------------------------------------------------------------
| Form Submit
|--------------------------------------------------------------------------
*/

$formSuccess = false;
$formMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_POST['form_start_time'] = $_POST['form_start_time'] ?? time();

    $requiredFields = [
        'name' => 'Name is required.',
        'email' => 'Email is required.',
        'customermobile' => 'Mobile number is required.',
        'message' => 'Message is required.',
    ];

    foreach ($requiredFields as $field => $message) {
        if (sh_post($field) === '') {
            $formMessage = $message;
            break;
        }
    }

    if ($formMessage === '' && !filter_var(sh_post('email'), FILTER_VALIDATE_EMAIL)) {
        $formMessage = 'Please enter a valid email address.';
    }

    if ($formMessage === '') {
        $adminOptions = [
            'to' => $adminEmail,
            'from_name' => $siteName,
            'subject' => 'Contact Us',
            'page_name' => 'Contact Us',
            'send_fields' => [
                'name',
                'email',
                'customermobile',
                'whatsapp',
                'subject',
                'message',
            ],
            'field_labels' => [
                'name' => 'Name',
                'email' => 'Email',
                'customermobile' => 'Mobile',
                'whatsapp' => 'WhatsApp',
                'subject' => 'Subject',
                'message' => 'Message',
            ],
            'skip_spam_check' => true,
            'disable_turnstile' => false,
        ];

        try {
            $adminResult = sendMailWithTurnstile($_POST, $adminOptions);

            if (is_array($adminResult)) {
                $formSuccess = !empty($adminResult['success']);
                $mailMessage = trim((string) ($adminResult['message'] ?? ''));
            } else {
                $formSuccess = (bool) $adminResult;
                $mailMessage = '';
            }

            if ($formSuccess) {
                $dbSaved = sh_insert_contact_message($_POST);

                if ($dbSaved) {
                    $formMessage = 'Your message has been sent successfully. We will contact you soon.';
                } else {
                    $formMessage = 'Your message has been sent successfully, but it was not saved in database.';
                }

                $_POST = [];
            } else {
                $formMessage = $mailMessage !== ''
                    ? $mailMessage
                    : 'Sorry, your message could not be sent. Please try again.';
            }
        } catch (Throwable $e) {
            $formSuccess = false;
            $formMessage = 'Sorry, your message could not be sent. Please try again.';
        }
    }
}

require_once __DIR__ . '/inc/header.php';
?>

<style>
    .contact-page {
        background:
            radial-gradient(circle at top left, rgba(177, 130, 74, 0.10), transparent 34%),
            radial-gradient(circle at bottom right, rgba(20, 83, 45, 0.08), transparent 34%),
            #fbf8f3;
        padding: 70px 0;
    }

    .contact-container {
        width: min(1180px, calc(100% - 32px));
        margin: 0 auto;
    }

    .contact-head {
        text-align: center;
        max-width: 760px;
        margin: 0 auto 34px;
    }

    .contact-kicker {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 999px;
        color: #9a6a34;
        background: rgba(177, 130, 74, 0.12);
        font-size: 13px;
        font-weight: 800;
        margin-bottom: 14px;
    }

    .contact-head h1 {
        margin: 0;
        color: #20180f;
        font-size: 30px;
        line-height: 1.08;
        font-weight: 900;
        letter-spacing: -0.04em;
    }

    .contact-head p {
        margin: 16px auto 0;
        color: #73675b;
        font-size: 16px;
        line-height: 1.8;
        max-width: 680px;
    }

    .contact-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 380px;
        gap: 24px;
        align-items: start;
    }

    .contact-card,
    .contact-info-card {
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid rgba(177, 130, 74, 0.16);
        border-radius: 28px;
        box-shadow: 0 24px 70px rgba(53, 37, 18, 0.10);
        overflow: hidden;
    }

    .contact-card-head {
        padding: 24px 26px;
        background:
            linear-gradient(135deg, rgba(177, 130, 74, 0.13), rgba(255, 255, 255, 0.72)),
            #ffffff;
        border-bottom: 1px solid rgba(177, 130, 74, 0.14);
    }

    .contact-card-head h2 {
        margin: 0;
        color: #20180f;
        font-size: 24px;
        font-weight: 900;
        letter-spacing: -0.025em;
    }

    .contact-card-body {
        padding: 26px;
    }

    .contact-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .contact-form-group.full {
        grid-column: 1 / -1;
    }

    .contact-label {
        display: block;
        margin-bottom: 7px;
        color: #3d3328;
        font-size: 13px;
        font-weight: 850;
    }

    .contact-input,
    .contact-textarea {
        width: 100%;
        min-height: 48px;
        border: 1px solid rgba(177, 130, 74, 0.22);
        border-radius: 15px;
        padding: 0 14px;
        color: #20180f;
        background: #ffffff;
        outline: none;
        transition: 0.18s ease;
    }

    .contact-textarea {
        min-height: 150px;
        padding-top: 13px;
        resize: vertical;
    }

    .contact-input:focus,
    .contact-textarea:focus {
        border-color: #b1824a;
        box-shadow: 0 0 0 4px rgba(177, 130, 74, 0.12);
    }

    .contact-turnstile-wrap {
        display: flex;
        justify-content: flex-start;
        padding: 4px 0;
    }

    .contact-submit {
        margin-top: 22px;
        width: 100%;
        min-height: 54px;
        border: 0;
        border-radius: 18px;
        color: #ffffff;
        background: linear-gradient(135deg, #b1824a, #7f5228);
        font-size: 15px;
        font-weight: 900;
        cursor: pointer;
        box-shadow: 0 18px 36px rgba(127, 82, 40, 0.22);
        transition: 0.2s ease;
    }

    .contact-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 24px 46px rgba(127, 82, 40, 0.28);
    }

    .contact-info-card {
        padding: 24px;
    }

    .contact-info-icon {
        width: 64px;
        height: 64px;
        border-radius: 20px;
        background: rgba(177, 130, 74, 0.12);
        color: #9a6a34;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 16px;
    }

    .contact-info-card h2 {
        margin: 0;
        color: #20180f;
        font-size: 24px;
        font-weight: 900;
        letter-spacing: -0.025em;
    }

    .contact-info-card p {
        margin: 10px 0 20px;
        color: #776a5f;
        line-height: 1.75;
        font-size: 14px;
    }

    .contact-social-box {
        margin: 18px 0 22px;
        padding: 16px;
        border-radius: 20px;
        background:
            radial-gradient(circle at top right, rgba(177, 130, 74, 0.14), transparent 38%),
            #fffaf4;
        border: 1px solid rgba(177, 130, 74, 0.16);
    }

    .contact-social-title {
        display: block;
        margin-bottom: 12px;
        color: #20180f;
        font-size: 13px;
        font-weight: 900;
    }

    .contact-social-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .contact-social-link {
        width: 42px;
        height: 42px;
        border-radius: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #9a6a34;
        background: #ffffff;
        border: 1px solid rgba(177, 130, 74, 0.18);
        box-shadow: 0 10px 24px rgba(53, 37, 18, 0.08);
        transition: 0.2s ease;
    }

    .contact-social-link:hover {
        transform: translateY(-2px);
        color: #ffffff;
        background: linear-gradient(135deg, #b1824a, #7f5228);
        box-shadow: 0 16px 30px rgba(127, 82, 40, 0.20);
    }

    .contact-social-link i {
        font-size: 16px;
        line-height: 1;
    }

    .contact-list {
        display: grid;
        gap: 12px;
    }

    .contact-item {
        display: flex;
        gap: 12px;
        padding: 14px;
        border-radius: 18px;
        background: #fffaf4;
        border: 1px solid rgba(177, 130, 74, 0.14);
    }

    .contact-item i {
        width: 38px;
        height: 38px;
        border-radius: 13px;
        color: #9a6a34;
        background: rgba(177, 130, 74, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }

    .contact-item strong {
        display: block;
        color: #20180f;
        font-size: 13px;
        margin-bottom: 3px;
    }

    .contact-item span,
    .contact-item a {
        color: #776a5f;
        text-decoration: none;
        font-size: 13px;
        line-height: 1.5;
        word-break: break-word;
    }

    @media (max-width: 991px) {
        .contact-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .contact-page {
            padding: 46px 0;
        }

        .contact-form-grid {
            grid-template-columns: 1fr;
        }

        .contact-card-body,
        .contact-card-head {
            padding: 20px;
        }

        .contact-social-title {
            text-align: center;
        }

        .contact-social-links,
        .contact-turnstile-wrap {
            justify-content: center;
        }
    }
</style>

<section class="contact-page">
    <div class="contact-container">
        <div class="contact-head">
            <div class="contact-kicker">
                <i class="fa-solid fa-envelope-open-text"></i>
                Contact Us
            </div>

            <h1>Get in touch with Signature House Luxor</h1>

            <p>
                Send your message and our team will contact you shortly to help with apartment booking, availability or any guest request.
            </p>
        </div>

        <div class="contact-layout">
            <div class="contact-card">
                <div class="contact-card-head">
                    <h2>Send Message</h2>
                </div>

                <div class="contact-card-body">
                    <form method="post" action="">
                        <input type="hidden" name="form_start_time" value="<?= time(); ?>">

                        <div class="contact-form-grid">
                            <div class="contact-form-group">
                                <label class="contact-label" for="name">Full Name *</label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    class="contact-input"
                                    value="<?= sh_value('name'); ?>"
                                    required
                                >
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="email">Email Address *</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="contact-input"
                                    value="<?= sh_value('email'); ?>"
                                    required
                                >
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="customermobile">Mobile Number *</label>
                                <input
                                    type="text"
                                    id="customermobile"
                                    name="customermobile"
                                    class="contact-input"
                                    value="<?= sh_value('customermobile'); ?>"
                                    required
                                >
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="whatsapp">WhatsApp Number</label>
                                <input
                                    type="text"
                                    id="whatsapp"
                                    name="whatsapp"
                                    class="contact-input"
                                    value="<?= sh_value('whatsapp'); ?>"
                                >
                            </div>

                            <div class="contact-form-group full">
                                <label class="contact-label" for="subject">Subject</label>
                                <input
                                    type="text"
                                    id="subject"
                                    name="subject"
                                    class="contact-input"
                                    value="<?= sh_value('subject', 'Contact Us'); ?>"
                                >
                            </div>

                            <div class="contact-form-group full">
                                <label class="contact-label" for="message">Message *</label>
                                <textarea
                                    id="message"
                                    name="message"
                                    class="contact-textarea"
                                    required
                                    placeholder="Write your message here..."
                                ><?= sh_value('message'); ?></textarea>
                            </div>

                            <?php if ($turnstileSiteKey !== ''): ?>
                                <div class="contact-form-group full">
                                    <div class="contact-turnstile-wrap">
                                        <div
                                            class="cf-turnstile"
                                            data-sitekey="<?= sh_h($turnstileSiteKey); ?>"
                                            data-language="en"
                                            data-theme="light"
                                        ></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="contact-submit">
                            Send Message
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
<?php
$siteName = trim((string) setting('site_name'));
$sitePhone = trim((string) setting('site_phone'));
$siteWhatsapp = trim((string) setting('site_whatsapp'));
$adminEmail = trim((string) setting('site_email'));
$siteAddress = trim((string) setting('site_address'));

if ($siteName === '') {
    $siteName = 'Signature House Luxor';
}

$socialLinks = [
    [
        'key' => 'facebook',
        'url' => trim((string) setting('social_facebook')),
        'icon' => 'fa-brands fa-facebook-f',
        'label' => 'Facebook',
    ],
    [
        'key' => 'instagram',
        'url' => trim((string) setting('social_instagram')),
        'icon' => 'fa-brands fa-instagram',
        'label' => 'Instagram',
    ],
    [
        'key' => 'twitter',
        'url' => trim((string) setting('social_twitter')),
        'icon' => 'fa-brands fa-x-twitter',
        'label' => 'X / Twitter',
    ],
    [
        'key' => 'youtube',
        'url' => trim((string) setting('social_youtube')),
        'icon' => 'fa-brands fa-youtube',
        'label' => 'YouTube',
    ],
    [
        'key' => 'linkedin',
        'url' => trim((string) setting('social_linkedin')),
        'icon' => 'fa-brands fa-linkedin-in',
        'label' => 'LinkedIn',
    ],
    [
        'key' => 'tiktok',
        'url' => trim((string) setting('social_tiktok')),
        'icon' => 'fa-brands fa-tiktok',
        'label' => 'TikTok',
    ],
    [
        'key' => 'tripadvisor',
        'url' => trim((string) setting('social_tripadvisor')),
        'icon' => 'fa-solid fa-map-location-dot',
        'label' => 'Tripadvisor',
    ],
    [
        'key' => 'booking',
        'url' => trim((string) setting('social_booking')),
        'icon' => 'fa-solid fa-hotel',
        'label' => 'Booking.com',
    ],
    [
        'key' => 'google_maps',
        'url' => trim((string) setting('social_google_maps')),
        'icon' => 'fa-solid fa-location-dot',
        'label' => 'Google Maps',
    ],
    [
        'key' => 'pinterest',
        'url' => trim((string) setting('social_pinterest')),
        'icon' => 'fa-brands fa-pinterest-p',
        'label' => 'Pinterest',
    ],
    [
        'key' => 'snapchat',
        'url' => trim((string) setting('social_snapchat')),
        'icon' => 'fa-brands fa-snapchat',
        'label' => 'Snapchat',
    ],
    [
        'key' => 'telegram',
        'url' => trim((string) setting('social_telegram')),
        'icon' => 'fa-brands fa-telegram',
        'label' => 'Telegram',
    ],
];

$socialLinks = array_values(array_filter($socialLinks, static function ($social) {
    return trim((string) ($social['url'] ?? '')) !== '';
}));
?>
            <aside class="contact-info-card">
    <div class="contact-info-icon">
        <i class="fa-solid fa-headset"></i>
    </div>

    <h2><?= sh_h($siteName); ?></h2>

    <p>
        Contact us for apartment booking, availability, prices and guest support in Luxor.
    </p>

    <?php if (!empty($socialLinks)): ?>
        <div class="contact-social-box">
            <span class="contact-social-title">Follow us</span>

            <div class="contact-social-links">
                <?php foreach ($socialLinks as $social): ?>
                    <a
                        href="<?= sh_h($social['url']); ?>"
                        target="_blank"
                        rel="noopener nofollow"
                        aria-label="<?= sh_h($social['label']); ?>"
                        title="<?= sh_h($social['label']); ?>"
                        class="contact-social-link contact-social-<?= sh_h($social['key']); ?>"
                    >
                        <i class="<?= sh_h($social['icon']); ?>"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="contact-list">
        <?php if ($sitePhone !== ''): ?>
            <div class="contact-item">
                <i class="fa-solid fa-phone"></i>
                <div>
                    <strong>Phone</strong>
                    <a href="tel:<?= sh_h(preg_replace('/\s+/', '', $sitePhone)); ?>">
                        <?= sh_h($sitePhone); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($siteWhatsapp !== ''): ?>
            <div class="contact-item">
                <i class="fa-brands fa-whatsapp"></i>
                <div>
                    <strong>WhatsApp</strong>
                    <a href="https://wa.me/<?= sh_h(preg_replace('/\D+/', '', $siteWhatsapp)); ?>" target="_blank" rel="noopener nofollow">
                        <?= sh_h($siteWhatsapp); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($adminEmail !== ''): ?>
            <div class="contact-item">
                <i class="fa-solid fa-envelope"></i>
                <div>
                    <strong>Email</strong>
                    <a href="mailto:<?= sh_h($adminEmail); ?>">
                        <?= sh_h($adminEmail); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($siteAddress !== ''): ?>
            <div class="contact-item">
                <i class="fa-solid fa-location-dot"></i>
                <div>
                    <strong>Address</strong>

                    <?php if (setting('social_google_maps') !== ''): ?>
                        <a href="<?= sh_h(setting('social_google_maps')); ?>" target="_blank" rel="noopener nofollow">
                            <?= sh_h($siteAddress); ?>
                        </a>
                    <?php else: ?>
                        <span><?= sh_h($siteAddress); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</aside>

        </div>
    </div>
</section>

<!-- Interactive Real Google Maps Section -->
<section class="section contact-map-section" style="padding-top: 0;">
    <div class="container">
        <div class="contact-map-card">
            <div class="contact-map-header">
                <div>
                    <span class="eyebrow"><i class="fa-solid fa-map-location-dot"></i> Interactive Location</span>
                    <h2 style="margin: 8px 0 6px;">Find Us in Luxor</h2>
                    <p style="margin: 0; color: #5f6877;"><?= sh_h($siteAddress !== '' ? $siteAddress : '22 Behind AlShaab Club St, Gazirat Al Awameyah, Luxor, Egypt'); ?></p>
                </div>
                <div>
                    <a href="<?= sh_h(setting('social_google_maps') !== '' ? setting('social_google_maps') : 'https://maps.google.com/maps?q=22+Behind+AlShaab+Club+St,+Gazirat+Al+Awameyah,+Luxor,+Egypt'); ?>" target="_blank" rel="noopener nofollow" class="btn">
                        <i class="fa-solid fa-diamond-turn-right"></i> Open in Google Maps
                    </a>
                </div>
            </div>
            <div class="contact-map-frame">
                <iframe
                    title="Signature House Luxor Location Map"
                    src="https://maps.google.com/maps?q=22+Behind+AlShaab+Club+St,+Gazirat+Al+Awameyah,+Luxor,+Egypt&t=&z=16&ie=UTF8&iwloc=&output=embed"
                    width="100%"
                    height="460"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </div>
</section>

<?php if ($turnstileSiteKey !== ''): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $formMessage !== ''): ?>
            Swal.fire({
                toast: true,
                icon: '<?= $formSuccess ? 'success' : 'error'; ?>',
                title: <?= json_encode($formMessage, JSON_UNESCAPED_UNICODE); ?>,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4200,
                timerProgressBar: true
            });
        <?php endif; ?>
    });
</script>

<?php
require_once __DIR__ . '/inc/footer.php';
?>