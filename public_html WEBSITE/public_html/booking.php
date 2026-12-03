<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

if (file_exists(__DIR__ . '/inc/functions.php')) {
    require_once __DIR__ . '/inc/functions.php';
}

require_once __DIR__ . '/inc/pms-client.php';
require_once __DIR__ . '/inc/booking-requests.php';

safe_session_init('sh_public_booking');

if (empty($_SESSION['public_booking_csrf'])) {
    $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/inc/PHPMailer/mail-function-contact.php';

$pageTitle = 'Book Now';
$pageDescription = 'Book your serviced apartment at Signature House Luxor.';

/*
|--------------------------------------------------------------------------
| Helper Functions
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

if (!function_exists('sh_short_text')) {
    function sh_short_text(string $text, int $limit = 120): string
    {
        $text = trim(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $text = preg_replace('/\s+/', ' ', $text);

        if ($text === '') {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($text, 'UTF-8') <= $limit) {
                return $text;
            }

            return mb_substr($text, 0, $limit, 'UTF-8') . '...';
        }

        if (strlen($text) <= $limit) {
            return $text;
        }

        return substr($text, 0, $limit) . '...';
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

if (!function_exists('sh_fetch_all')) {
    function sh_fetch_all(string $sql): array
    {
        $db = sh_db();

        try {
            if ($db instanceof PDO) {
                $stmt = $db->query($sql);

                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            }

            if ($db instanceof mysqli) {
                $rows = [];
                $res = mysqli_query($db, $sql);

                if ($res) {
                    while ($row = mysqli_fetch_assoc($res)) {
                        $rows[] = $row;
                    }
                }

                return $rows;
            }
        } catch (Throwable $e) {
            return [];
        }

        return [];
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

if (!function_exists('sh_table_columns')) {
    function sh_table_columns(string $table): array
    {
        $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

        if ($safeTable === '' || !sh_table_exists($safeTable)) {
            return [];
        }

        $columns = [];
        $rows = sh_fetch_all("SHOW COLUMNS FROM `{$safeTable}`");

        foreach ($rows as $row) {
            if (!empty($row['Field'])) {
                $columns[] = $row['Field'];
            }
        }

        return $columns;
    }
}

if (!function_exists('sh_first_existing_column')) {
    function sh_first_existing_column(array $columns, array $names, string $fallback = ''): string
    {
        foreach ($names as $name) {
            if (in_array($name, $columns, true)) {
                return $name;
            }
        }

        return $fallback;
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
                // Continue to manual fetch.
            }
        }

        $possibleTables = [
            'site_settings',
            'settings',
        ];

        foreach ($possibleTables as $table) {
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

if (!function_exists('sh_fetch_apartments')) {
    function sh_fetch_apartments(): array
    {
        if (function_exists('get_apartments')) {
            $rows = get_apartments();
            if (!empty($rows)) {
                return array_map(static function ($row) {
                    $row['adults'] = $row['max_adults'] ?? 2;
                    $row['children'] = $row['max_children'] ?? 0;
                    $row['infants'] = $row['max_infants'] ?? 0;
                    return $row;
                }, $rows);
            }
        }
        if (!sh_table_exists('apartments')) {
            return [];
        }

        $columns = sh_table_columns('apartments');

        if (empty($columns)) {
            return [];
        }

        $idCol = sh_first_existing_column($columns, ['id'], 'id');
        $titleCol = sh_first_existing_column($columns, ['title', 'name', 'apartment_name'], '');
        $descCol = sh_first_existing_column($columns, ['short_description', 'summary', 'description', 'des'], '');
        $priceCol = sh_first_existing_column($columns, ['price_per_night', 'price', 'night_price', 'base_price'], '');
        $showPriceCol = sh_first_existing_column($columns, ['show_price', 'price_visible', 'display_price'], '');
        $adultsCol = sh_first_existing_column($columns, ['max_adults', 'adults', 'guest_adults'], '');
        $childrenCol = sh_first_existing_column($columns, ['max_children', 'children', 'guest_children'], '');
        $infantsCol = sh_first_existing_column($columns, ['max_infants', 'infants', 'guest_infants'], '');
        $statusCol = sh_first_existing_column($columns, ['status'], '');
        $sortCol = sh_first_existing_column($columns, ['sort_order', 'ordering'], '');

        if ($titleCol === '') {
            return [];
        }

        $selectParts = [
            "`{$idCol}` AS id",
            "`{$titleCol}` AS title",
            $descCol !== '' ? "`{$descCol}` AS short_description" : "'' AS short_description",
            $priceCol !== '' ? "`{$priceCol}` AS price_per_night" : "0 AS price_per_night",
            $showPriceCol !== '' ? "`{$showPriceCol}` AS show_price" : "1 AS show_price",
            $adultsCol !== '' ? "`{$adultsCol}` AS adults" : "0 AS adults",
            $childrenCol !== '' ? "`{$childrenCol}` AS children" : "0 AS children",
            $infantsCol !== '' ? "`{$infantsCol}` AS infants" : "0 AS infants",
        ];

        $where = '';

        if ($statusCol !== '') {
            $where = "WHERE `{$statusCol}` IN ('active', 'Active', '1', 1)";
        }

        $order = $sortCol !== ''
            ? "ORDER BY `{$sortCol}` ASC, `{$idCol}` DESC"
            : "ORDER BY `{$idCol}` DESC";

        $sql = "
            SELECT " . implode(",\n", $selectParts) . "
            FROM `apartments`
            {$where}
            {$order}
        ";

        return sh_fetch_all($sql);
    }
}

/*
|--------------------------------------------------------------------------
| Site Settings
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
$apartments = sh_fetch_apartments();

$formSuccess = !empty($_SESSION['booking_flash_success']);
$formMessage = (string) ($_SESSION['booking_flash_message'] ?? '');
unset($_SESSION['booking_flash_success'], $_SESSION['booking_flash_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requiredFields = [
        'name' => 'Full name is required.',
        'email' => 'Email is required.',
        'customermobile' => 'Mobile number is required.',
        'accommodation' => 'Please choose an apartment.',
    ];

    foreach ($requiredFields as $field => $message) {
        if (sh_post($field) === '') {
            $formMessage = $message;
            break;
        }
    }

    if ($formMessage === '' && !hash_equals(
        (string) $_SESSION['public_booking_csrf'],
        sh_post('booking_csrf')
    )) {
        $formMessage = 'Your booking session has expired. Please reload the page.';
    }

    if ($formMessage === '' && !filter_var(sh_post('email'), FILTER_VALIDATE_EMAIL)) {
        $formMessage = 'Please enter a valid email address.';
    }

    if ($formMessage === '' && !verify_turnstile('booking')) {
        $formMessage = 'Security verification failed. Please try again.';
    }

    $selectedId = filter_var($_POST['apartment_id'] ?? null, FILTER_VALIDATE_INT);
    $selectedApartment = null;

    if ($formMessage === '' && $selectedId) {
        $stmt = $pdo->prepare("SELECT * FROM apartments WHERE id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$selectedId]);
        $selectedApartment = $stmt->fetch() ?: null;
    }

    if ($formMessage === '' && (
        !$selectedApartment || $selectedApartment['title'] !== sh_post('accommodation')
    )) {
        $formMessage = 'Please select a valid available apartment.';
    }

    $adults = (int) sh_post('adults', '1');
    $children = (int) sh_post('children', '0');
    $infants = (int) sh_post('infants', '0');
    $checkIn = sh_post('check_in');
    $checkOut = sh_post('check_out');

    if ($formMessage === '' && $selectedApartment) {
        $formMessage = public_booking_validate_stay(
            $selectedApartment,
            $checkIn,
            $checkOut,
            $adults,
            $children,
            $infants
        ) ?? '';
    }

    if ($formMessage === '' && mb_strlen(sh_post('name')) > 255) {
        $formMessage = 'Name is too long.';
    }

    if ($formMessage === '' && mb_strlen(sh_post('message')) > 5000) {
        $formMessage = 'Please shorten your message.';
    }

    if ($formMessage === '' && public_booking_is_unavailable(
        $pdo,
        (int) $selectedApartment['id'],
        $checkIn,
        $checkOut
    )) {
        $formMessage = 'This apartment is already reserved for the selected dates. Please choose other dates.';
    }

    if ($formMessage === '') {
        $fingerprint = hash('sha256', implode('|', [
            sh_post('email'),
            (string) $selectedApartment['id'],
            $checkIn,
            $checkOut,
        ]));

        if (($fingerprint === ($_SESSION['last_booking_hash'] ?? ''))
            && (time() - (int) ($_SESSION['last_booking_time'] ?? 0) < 300)) {
            $formMessage = 'This booking request was already received. Please avoid submitting it twice.';
        } else {
            try {
                $guestNamesRaw = $_POST['guest_names'] ?? [];
                $guestNamesClean = [];
                if (is_array($guestNamesRaw)) {
                    foreach ($guestNamesRaw as $gn) {
                        $gnTrim = trim((string) $gn);
                        if ($gnTrim !== '') {
                            $guestNamesClean[] = $gnTrim;
                        }
                    }
                }
                $guestNamesNote = !empty($guestNamesClean) ? "\nAccompanying Guests: " . implode(', ', $guestNamesClean) : '';

                // ── Route directly to PMS reservation engine ──
                $pmsResponse = PmsClient::createReservation([
                    'customer_name' => sh_post('name'),
                    'customer_phone' => sh_post('customermobile'),
                    'customer_email' => sh_post('email'),
                    'customer_whatsapp' => sh_post('whatsapp'),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'adults' => $adults,
                    'children' => $children,
                    'infants' => $infants,
                    'guests_count' => max(1, $adults + $children + $infants),
                    'apartment_slug' => $selectedApartment['slug'] ?? '',
                    'notes' => trim(sh_post('aminterestedin') . "\n" . sh_post('message') . $guestNamesNote),
                ]);

                if (!empty($pmsResponse['error'])) {
                    $formMessage = $pmsResponse['error'];
                } else {
                    $refNo = $pmsResponse['reservation']['reference_no'] ?? ('SHL-' . strtoupper(substr(md5((string) mt_rand()), 0, 6)));
                    $roomNumber = $pmsResponse['reservation']['room_number'] ?? '';

                    $_SESSION['last_booking_hash'] = $fingerprint;
                    $_SESSION['last_booking_time'] = time();
                    $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['booking_flash_success'] = true;
                    $_SESSION['booking_flash_message'] = 'Reservation #' . $refNo . ' confirmed!'
                        . ($roomNumber ? ' Room ' . $roomNumber . ' has been allocated for your stay.' : ' Our team will confirm your room assignment shortly.');

                    // Also try to send email notification (non-blocking)
                    try {
                        if (function_exists('sendMailWithTurnstile')) {
                            $adminOptions = [
                                'to' => $adminEmail,
                                'from_name' => $siteName,
                                'subject' => 'New PMS Reservation ' . $refNo,
                                'page_name' => 'Book Now',
                                'send_fields' => ['name', 'email', 'customermobile', 'accommodation', 'check_in', 'check_out', 'adults', 'children', 'infants', 'message'],
                                'skip_spam_check' => true,
                                'disable_turnstile' => true,
                            ];
                            sendMailWithTurnstile($_POST, $adminOptions);
                        }
                    } catch (Throwable $mailError) {
                        error_log('Booking email notification error: ' . $mailError->getMessage());
                    }

                    header('Location: ' . url('booking/'), true, 303);
                    exit;
                }
            } catch (Throwable $exception) {
                error_log('Public booking save failed: ' . $exception->getMessage());
                $formMessage = 'Your request could not be saved. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/inc/header.php';
?>

<style>
    .book-now-page {
        background:
            radial-gradient(circle at top left, rgba(177, 130, 74, 0.10), transparent 34%),
            radial-gradient(circle at bottom right, rgba(20, 83, 45, 0.08), transparent 34%),
            #fbf8f3;
        padding: 70px 0;
    }

    .book-container {
        width: min(1240px, calc(100% - 32px));
        margin: 0 auto;
    }

    .book-hero {
        text-align: center;
        max-width: 820px;
        margin: 0 auto 36px;
    }

    .book-kicker {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 999px;
        color: #9a6a34;
        background: rgba(177, 130, 74, 0.12);
        font-size: 13px;
        font-weight: 800;
        margin-bottom: 14px;
    }

    .book-title {
        margin: 0;
        color: #20180f;
        font-size: 30px;
        line-height: 1.08;
        font-weight: 900;
        letter-spacing: -0.045em;
    }

    .book-subtitle {
        margin: 18px auto 0;
        color: #73675b;
        font-size: 16px;
        line-height: 1.85;
        max-width: 680px;
    }

    .book-layout {
        display: block;
        width: 100%;
    }

    .book-card {
        width: 100%;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid rgba(177, 130, 74, 0.16);
        border-radius: 28px;
        box-shadow: 0 24px 70px rgba(53, 37, 18, 0.10);
        overflow: hidden;
    }

    .book-card-head {
        padding: 24px 26px;
        background:
            linear-gradient(135deg, rgba(177, 130, 74, 0.13), rgba(255, 255, 255, 0.72)),
            #ffffff;
        border-bottom: 1px solid rgba(177, 130, 74, 0.14);
        text-align: center;
    }

    .book-card-head h2 {
        margin: 0;
        color: #20180f;
        font-size: 24px;
        font-weight: 900;
        letter-spacing: -0.025em;
    }

    .book-card-head p {
        margin: 8px auto 0;
        color: #7a6b5d;
        line-height: 1.7;
        font-size: 14px;
        max-width: 720px;
    }

    .book-card-body {
        padding: 26px;
    }

    .apartments-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 32px;
    }

    .apartment-choice {
        position: relative;
        min-height: 100%;
        border: 1px solid rgba(177, 130, 74, 0.18);
        border-radius: 22px;
        background:
            radial-gradient(circle at top right, rgba(177, 130, 74, 0.10), transparent 34%),
            #ffffff;
        cursor: pointer;
        transition: 0.22s ease;
        box-shadow: 0 14px 34px rgba(53, 37, 18, 0.06);
        padding: 18px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .apartment-choice::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        border-radius: inherit;
        background: linear-gradient(135deg, rgba(177, 130, 74, 0.14), transparent 45%);
        opacity: 0;
        transition: 0.22s ease;
    }

    .apartment-choice:hover {
        transform: translateY(-3px);
        border-color: rgba(177, 130, 74, 0.42);
        box-shadow: 0 22px 50px rgba(53, 37, 18, 0.12);
    }

    .apartment-choice:hover::before {
        opacity: 1;
    }

    .apartment-choice.is-selected {
        border-color: #b1824a;
        background:
            radial-gradient(circle at top right, rgba(177, 130, 74, 0.20), transparent 34%),
            #fffaf4;
        box-shadow:
            0 0 0 4px rgba(177, 130, 74, 0.14),
            0 24px 58px rgba(53, 37, 18, 0.14);
    }

    .apartment-choice input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .apartment-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
        position: relative;
        z-index: 2;
    }

    .apartment-icon {
        width: 48px;
        height: 48px;
        border-radius: 17px;
        background: rgba(177, 130, 74, 0.12);
        color: #9a6a34;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        font-size: 20px;
    }

    .selected-mark {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        color: #ffffff;
        background: #b1824a;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 22px rgba(53, 37, 18, 0.20);
        flex: 0 0 auto;
    }

    .apartment-choice.is-selected .selected-mark {
        display: inline-flex;
    }

    .apartment-content {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .apartment-content h3 {
        margin: 0;
        color: #20180f;
        font-size: 18px;
        line-height: 1.35;
        font-weight: 900;
    }

    .apartment-content p {
        margin: 9px 0 0;
        color: #786c61;
        font-size: 13px;
        line-height: 1.65;
    }

    .apartment-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        width: fit-content;
        margin-top: 14px;
        padding: 7px 11px;
        border-radius: 999px;
        color: #7b542c;
        background: rgba(177, 130, 74, 0.12);
        font-size: 12px;
        font-weight: 900;
    }

    .apartment-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: auto;
        padding-top: 14px;
    }

    .apartment-meta span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 10px;
        border-radius: 999px;
        color: #6f5433;
        background: rgba(177, 130, 74, 0.10);
        font-size: 12px;
        font-weight: 800;
    }

    .form-section-title {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        color: #20180f;
        font-size: 20px;
        font-weight: 900;
        margin: 4px 0 18px;
        text-align: left;
    }

    .form-section-title span {
        width: 40px;
        height: 40px;
        border-radius: 14px;
        color: #9a6a34;
        background: rgba(177, 130, 74, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .book-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .form-group.full {
        grid-column: 1 / -1;
    }

    .book-label {
        display: block;
        margin-bottom: 7px;
        color: #3d3328;
        font-size: 13px;
        font-weight: 850;
    }

    .book-input,
    .book-select,
    .book-textarea {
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

    .book-textarea {
        min-height: 130px;
        padding-top: 13px;
        resize: vertical;
    }

    .book-input:focus,
    .book-select:focus,
    .book-textarea:focus {
        border-color: #b1824a;
        box-shadow: 0 0 0 4px rgba(177, 130, 74, 0.12);
    }

    .guest-row {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .counter-box {
        border: 1px solid rgba(177, 130, 74, 0.18);
        border-radius: 18px;
        background: #fffaf4;
        padding: 14px;
    }

    .counter-label {
        display: block;
        color: #3d3328;
        font-size: 13px;
        font-weight: 900;
        margin-bottom: 10px;
    }

    .counter-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .counter-btn {
        width: 38px;
        height: 38px;
        border: 0;
        border-radius: 13px;
        color: #ffffff;
        background: linear-gradient(135deg, #b1824a, #8f6334);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 17px;
        font-weight: 900;
        transition: 0.18s ease;
    }

    .counter-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 12px 22px rgba(143, 99, 52, 0.22);
    }

    .counter-control input {
        width: 58px;
        height: 38px;
        border: 0;
        background: transparent;
        text-align: center;
        color: #20180f;
        font-size: 17px;
        font-weight: 900;
        outline: none;
    }

    .book-submit {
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

    .book-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 24px 46px rgba(127, 82, 40, 0.28);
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

    .contact-item span {
        color: #776a5f;
        font-size: 13px;
        line-height: 1.5;
    }

    @media (max-width: 1199px) {
        .apartments-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .book-now-page {
            padding: 46px 0;
        }

        .apartments-grid,
        .book-form-grid,
        .guest-row {
            grid-template-columns: 1fr;
        }

        .book-card-body,
        .book-card-head {
            padding: 20px;
        }
    }
.
</style>

<section class="book-now-page">
    <div class="book-container">
        <div class="book-hero">
            <div class="book-kicker">
                <i class="fa-solid fa-calendar-check"></i>
                Book Now
            </div>

            <h1 class="book-title">
                Choose your apartment and send your booking request
            </h1>

            <p class="book-subtitle">
                Select one of our serviced apartments, add your travel details, and our team will contact you shortly to confirm availability.
            </p>
        </div>

        <div class="book-layout">
            <div class="book-card">
                <div class="book-card-head">
                    <h2>Booking Request</h2>
                    <p>Choose your preferred apartment, then complete your personal and stay details.</p>
                </div>

                <div class="book-card-body">
                    <form method="post" action="">
                        <input type="hidden" name="booking_csrf" value="<?= sh_h($_SESSION['public_booking_csrf']); ?>">
                        <input type="hidden" id="selectedApartmentId" name="apartment_id" value="<?= sh_value('apartment_id'); ?>">
                        <input type="hidden" name="form_start_time" value="<?= time(); ?>">
                        <input type="hidden" id="selectedAccommodation" name="accommodation" value="<?= sh_value('accommodation'); ?>">

<div
    class="form-section-title"
    style="
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        text-align: left !important;
        direction: ltr !important;
        width: 100% !important;
        margin: 4px 0 18px 0 !important;
        padding: 0 !important;
    "
>
    <span
        style="
            width: 42px !important;
            height: 42px !important;
            min-width: 42px !important;
            max-width: 42px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            line-height: 1 !important;
            margin: 0 10px 0 0 !important;
            padding: 0 !important;
            border-radius: 14px !important;
        "
    >
        <i
            class="fa-solid fa-building"
            style="
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 17px !important;
            "
        ></i>
    </span>

    Select Apartment
</div>

                        <div class="apartments-grid">
                            <?php if (!empty($apartments)): ?>
                                <?php foreach ($apartments as $apartment): ?>
                                    <?php
                                    $apartmentTitle = (string) ($apartment['title'] ?? '');
                                    $apartmentDescription = trim((string) ($apartment['short_description'] ?? ''));
                                    $price = (float) ($apartment['price_per_night'] ?? 0);
                                    $showPriceRaw = strtolower((string) ($apartment['show_price'] ?? '1'));
                                    $showPrice = in_array($showPriceRaw, ['1', 'yes', 'true', 'active'], true);
                                    $adults = (int) ($apartment['adults'] ?? 0);
                                    $children = (int) ($apartment['children'] ?? 0);
                                    $infants = (int) ($apartment['infants'] ?? 0);
                                    $isSelected = sh_post('accommodation') === $apartmentTitle;
                                    ?>

                                    <label class="apartment-choice <?= $isSelected ? 'is-selected' : ''; ?>">
                                        <input
                                            type="radio"
                                            name="apartment_choice"
                                            data-apartment-id="<?= (int) ($apartment['id'] ?? 0); ?>"
                                            value="<?= sh_h($apartmentTitle); ?>"
                                            <?= $isSelected ? 'checked' : ''; ?>
                                        >


                                        <div class="apartment-content">
                                            <h3><?= sh_h($apartmentTitle); ?></h3>


                                            <div class="apartment-badge">
                                                <?php if ($showPrice && $price > 0): ?>
                                                    <i class="fa-solid fa-tag"></i>
                                                    From $<?= number_format($price, 0); ?> / night
                                                <?php else: ?>
                                                    <i class="fa-solid fa-envelope-open-text"></i>
                                                    Request price
                                                <?php endif; ?>
                                            </div>

                                            <div class="apartment-meta">
                                                <?php if ($adults > 0): ?>
                                                    <span><i class="fa-solid fa-user-group"></i><?= $adults; ?> Adults</span>
                                                <?php endif; ?>

                                                <?php if ($children > 0): ?>
                                                    <span><i class="fa-solid fa-child"></i><?= $children; ?> Children</span>
                                                <?php endif; ?>

                                                <?php if ($infants > 0): ?>
                                                    <span><i class="fa-solid fa-baby"></i><?= $infants; ?> Infants</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="form-group full">
                                    <div class="contact-item">
                                        <i class="fa-solid fa-circle-info"></i>
                                        <div>
                                            <strong>No apartments available</strong>
                                            <span>Please add active apartments from the control panel.</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

<div
    class="form-section-title"
    style="
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        text-align: left !important;
        direction: ltr !important;
        width: 100% !important;
        margin: 4px 0 18px 0 !important;
        padding: 0 !important;
    "
>
    <span
        style="
            width: 42px !important;
            height: 42px !important;
            min-width: 42px !important;
            max-width: 42px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            line-height: 1 !important;
            margin: 0 10px 0 0 !important;
            padding: 0 !important;
            border-radius: 14px !important;
        "
    >
        <i
            class="fa-solid fa-user"
            style="
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 17px !important;
            "
        ></i>
    </span>

    Personal Details
</div>
                        <div class="book-form-grid">
                            <div class="form-group">
                                <label class="book-label" for="name">Full Name *</label>
                                <input type="text" id="name" name="name" class="book-input" value="<?= sh_value('name'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="book-label" for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="book-input" value="<?= sh_value('email'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="book-label" for="customermobile">Mobile Number *</label>
                                <input type="text" id="customermobile" name="customermobile" class="book-input" value="<?= sh_value('customermobile'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="book-label" for="whatsapp">WhatsApp Number</label>
                                <input type="text" id="whatsapp" name="whatsapp" class="book-input" value="<?= sh_value('whatsapp'); ?>">
                            </div>

                            <div class="form-group">
                                <label class="book-label" for="check_in">Check In *</label>
                                <input type="text" id="check_in" name="check_in" class="book-input js-date-picker" required value="<?= sh_value('check_in'); ?>" placeholder="Select date">
                            </div>

                            <div class="form-group">
                                <label class="book-label" for="check_out">Check Out *</label>
                                <input type="text" id="check_out" name="check_out" class="book-input js-date-picker" required value="<?= sh_value('check_out'); ?>" placeholder="Select date">
                            </div>

                            <div class="form-group full">
                                <label class="book-label" for="aminterestedin">Am interested in</label>
                                <select id="aminterestedin" name="aminterestedin" class="book-select">
                                    <?php
                                    $interestValue = sh_post('aminterestedin', 'Apartment Booking');
                                    $interests = [
                                        'Apartment Booking',
                                        'Long Stay',
                                        'Family Stay',
                                        'Business Stay',
                                        'Price Inquiry',
                                    ];
                                    ?>

                                    <?php foreach ($interests as $interest): ?>
                                        <option value="<?= sh_h($interest); ?>" <?= $interestValue === $interest ? 'selected' : ''; ?>>
                                            <?= sh_h($interest); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group full">
                                <div class="guest-row">
                                    <div class="counter-box">
                                        <label class="counter-label">Adults</label>
                                        <div class="counter-control">
                                            <button type="button" class="counter-btn" data-counter-minus="adults">-</button>
                                            <input type="number" id="adults" name="adults" value="<?= sh_value('adults', '1'); ?>" min="1">
                                            <button type="button" class="counter-btn" data-counter-plus="adults">+</button>
                                        </div>
                                    </div>

                                    <div class="counter-box">
                                        <label class="counter-label">Children</label>
                                        <div class="counter-control">
                                            <button type="button" class="counter-btn" data-counter-minus="children">-</button>
                                            <input type="number" id="children" name="children" value="<?= sh_value('children', '0'); ?>" min="0">
                                            <button type="button" class="counter-btn" data-counter-plus="children">+</button>
                                        </div>
                                    </div>

                                    <div class="counter-box">
                                        <label class="counter-label">Infants</label>
                                        <div class="counter-control">
                                            <button type="button" class="counter-btn" data-counter-minus="infants">-</button>
                                            <input type="number" id="infants" name="infants" value="<?= sh_value('infants', '0'); ?>" min="0">
                                            <button type="button" class="counter-btn" data-counter-plus="infants">+</button>
                                        </div>
                                    </div>
                                </div>

                                <div id="accompanyingGuestsBox" style="margin-top: 14px; display: none;">
                                    <label class="book-label" style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                        <span>Accompanying Guest Names (<span id="totalGuestsBadge">1</span> Total Guests)</span>
                                    </label>
                                    <div id="accompanyingGuestsList" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;"></div>
                                </div>
                                <script>
                                (function(){
                                    function syncGuestNameInputs() {
                                        var a = parseInt(document.getElementById('adults')?.value || '1', 10) || 1;
                                        var c = parseInt(document.getElementById('children')?.value || '0', 10) || 0;
                                        var i = parseInt(document.getElementById('infants')?.value || '0', 10) || 0;
                                        var total = Math.max(1, a + c + i);
                                        var extra = Math.max(0, total - 1);
                                        var box = document.getElementById('accompanyingGuestsBox');
                                        var list = document.getElementById('accompanyingGuestsList');
                                        var badge = document.getElementById('totalGuestsBadge');
                                        if (!box || !list) return;
                                        if (badge) badge.textContent = String(total);
                                        if (extra === 0) {
                                            box.style.display = 'none';
                                            list.innerHTML = '';
                                            return;
                                        }
                                        box.style.display = 'block';
                                        var existing = Array.from(list.querySelectorAll('input')).map(function(el){ return el.value; });
                                        list.innerHTML = '';
                                        for (var idx = 0; idx < extra; idx++) {
                                            var inp = document.createElement('input');
                                            inp.type = 'text';
                                            inp.name = 'guest_names[]';
                                            inp.className = 'book-input';
                                            inp.placeholder = 'Guest ' + (idx + 2) + ' Full Name (Optional)';
                                            if (existing[idx]) inp.value = existing[idx];
                                            list.appendChild(inp);
                                        }
                                    }
                                    ['adults', 'children', 'infants'].forEach(function(id){
                                        var el = document.getElementById(id);
                                        if (el) {
                                            el.addEventListener('input', syncGuestNameInputs);
                                            el.addEventListener('change', syncGuestNameInputs);
                                        }
                                    });
                                    document.addEventListener('click', function(e){
                                        if (e.target && e.target.closest && e.target.closest('.counter-btn')) {
                                            setTimeout(syncGuestNameInputs, 30);
                                        }
                                    });
                                    document.addEventListener('DOMContentLoaded', syncGuestNameInputs);
                                })();
                                </script>
                            </div>

                            <div class="form-group full">
                                <label class="book-label" for="message">Message</label>
                                <textarea id="message" name="message" class="book-textarea" placeholder="Tell us about your stay dates, arrival time, or any special requests."><?= sh_value('message'); ?></textarea>
                            </div>
                        </div>

                        <div class="form-group full">
                            <?= render_turnstile('booking'); ?>
                        </div>

                        <button type="submit" class="book-submit">
                            Send Booking Request
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const accommodationInput = document.getElementById('selectedAccommodation');
        const apartmentIdInput = document.getElementById('selectedApartmentId');
        const apartmentCards = document.querySelectorAll('.apartment-choice');

        apartmentCards.forEach(function (card) {
            const radio = card.querySelector('input[type="radio"]');

            card.addEventListener('click', function () {
                apartmentCards.forEach(function (item) {
                    item.classList.remove('is-selected');
                });

                card.classList.add('is-selected');

                if (radio && accommodationInput && apartmentIdInput) {
                    radio.checked = true;
                    accommodationInput.value = radio.value;
                    apartmentIdInput.value = radio.dataset.apartmentId || '';
                }
            });
        });

        if (typeof flatpickr !== 'undefined') {
            flatpickr('.js-date-picker', {
                dateFormat: 'Y-m-d',
                minDate: 'today',
                disableMobile: true
            });
        }

        document.querySelectorAll('[data-counter-minus], [data-counter-plus]').forEach(function (button) {
            button.addEventListener('click', function () {
                const inputId = button.getAttribute('data-counter-minus') || button.getAttribute('data-counter-plus');
                const input = document.getElementById(inputId);

                if (!input) {
                    return;
                }

                const min = parseInt(input.getAttribute('min') || '0', 10);
                let value = parseInt(input.value || '0', 10);

                if (button.hasAttribute('data-counter-plus')) {
                    value++;
                } else {
                    value--;
                }

                if (value < min) {
                    value = min;
                }

                input.value = value;
            });
        });

        const bookingForm = document.querySelector('.book-card form');

        if (bookingForm) {
            bookingForm.addEventListener('submit', function (event) {
                if (accommodationInput && !accommodationInput.value.trim()) {
                    event.preventDefault();

                    Swal.fire({
                        toast: true,
                        icon: 'warning',
                        title: 'Please choose an apartment first.',
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                }
            });
        }

        <?php if ($formMessage !== ''): ?>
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