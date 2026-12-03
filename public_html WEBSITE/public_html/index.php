<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/pms-client.php';
require_once __DIR__ . '/inc/booking-requests.php';

safe_session_init('sh_public_booking');

if (empty($_SESSION['public_booking_csrf'])) {
    $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
}

$bookingMessage = (string) ($_SESSION['home_booking_flash'] ?? '');
unset($_SESSION['home_booking_flash']);
$bookingError = '';
$postedApartmentId = 0;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && ($_POST['booking_source'] ?? '') === 'home_search_modal') {
    $postedApartmentId = (int) ($_POST['apartment_id'] ?? 0);
    $name = trim((string) ($_POST['customer_name'] ?? ''));
    $phone = trim((string) ($_POST['customer_phone'] ?? ''));
    $email = trim((string) ($_POST['customer_email'] ?? ''));
    $whatsapp = trim((string) ($_POST['customer_whatsapp'] ?? ''));
    $checkIn = trim((string) ($_POST['check_in'] ?? ''));
    $checkOut = trim((string) ($_POST['check_out'] ?? ''));
    $adults = (int) ($_POST['adults'] ?? 1);
    $children = (int) ($_POST['children'] ?? 0);
    $infants = (int) ($_POST['infants'] ?? 0);
    $notes = trim((string) ($_POST['notes'] ?? ''));

    $stmt = $pdo->prepare("SELECT * FROM apartments WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$postedApartmentId]);
    $bookingApartment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!hash_equals(
        (string) $_SESSION['public_booking_csrf'],
        trim((string) ($_POST['booking_csrf'] ?? ''))
    )) {
        $bookingError = 'Your booking session has expired. Please reload the page.';
    } elseif (!$bookingApartment) {
        $bookingError = 'Selected apartment was not found. Please try again.';
    } elseif (!verify_turnstile('booking')) {
        $bookingError = 'Security verification failed. Please try again.';
    } elseif ($name === '' || $phone === '' || $checkIn === '' || $checkOut === '') {
        $bookingError = 'Please complete the required fields.';
    } elseif (mb_strlen($name) > 255 || mb_strlen($notes) > 5000) {
        $bookingError = 'Please shorten your name or notes.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $bookingError = 'Please enter a valid email address.';
    } else {
        $bookingError = public_booking_validate_stay(
            $bookingApartment,
            $checkIn,
            $checkOut,
            $adults,
            $children,
            $infants
        ) ?? '';
    }

    if ($bookingError === '' && public_booking_is_unavailable(
        $pdo,
        (int) $bookingApartment['id'],
        $checkIn,
        $checkOut
    )) {
        $bookingError = 'This apartment is already reserved for the selected dates.';
    }

    $fingerprint = hash('sha256', implode('|', [
        $phone,
        (string) $postedApartmentId,
        $checkIn,
        $checkOut,
    ]));

    if ($bookingError === '' && $fingerprint === ($_SESSION['last_booking_hash'] ?? '')
        && time() - (int) ($_SESSION['last_booking_time'] ?? 0) < 300) {
        $bookingError = 'This request has already been received. Please avoid submitting it twice.';
    }

    if ($bookingError === '') {
        try {
            // Forward directly to PMS Reservation Engine
            $pmsResponse = PmsClient::createReservation([
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_email' => $email,
                'customer_whatsapp' => $whatsapp,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults,
                'children' => $children,
                'infants' => $infants,
                'apartment_slug' => $bookingApartment['slug'] ?? '',
                'notes' => $notes,
            ]);

            if (!empty($pmsResponse['error'])) {
                $bookingError = $pmsResponse['error'];
            } else {
                $refNo = $pmsResponse['reservation']['reference_no'] ?? ('SHL-' . strtoupper(substr(md5((string) mt_rand()), 0, 6)));
                $_SESSION['last_booking_hash'] = $fingerprint;
                $_SESSION['last_booking_time'] = time();
                $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['home_booking_flash'] = 'Reservation #' . $refNo
                    . ' confirmed! Room ' . ($pmsResponse['reservation']['room_number'] ?? 'Allocated') . ' has been booked for your stay.';

                header('Location: ' . url(), true, 303);
                exit;
            }
        } catch (Throwable $exception) {
            error_log('Home booking save failed: ' . $exception->getMessage());
            $bookingError = 'Booking could not be saved. Please try again.';
        }
    }
}

$apartments = get_apartments(6);
$searchApartments = get_apartments(50);
$services = get_featured_services(6);
$gallery = get_gallery(6);
$posts = get_posts(3);
$heroImage = $apartments[0]['main_image'] ?? 'signaturehouseluxor.webp';
$meta = page_meta();

$searchCards = [];
foreach ($searchApartments as $item) {
$apartmentImages = get_apartment_images((int) $item['id']);
$galleryImages = array_merge(
[['image' => $item['main_image'], 'title' => $item['title']]],
$apartmentImages
);

$searchCards[] = [
'apartment' => $item,
'gallery' => $galleryImages,
];
}

include __DIR__ . '/inc/header.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
.hero {
position: relative;
min-height: 760px;
display: flex;
align-items: center;
overflow: hidden;
background: #12394a;
}

.hero-bg {
position: absolute;
inset: 0;
width: 100%;
height: 100%;
object-fit: cover;
z-index: 1;
}

.hero-overlay {
position: absolute;
inset: 0;
z-index: 2;
background:
linear-gradient(
90deg,
rgba(8, 37, 51, 0.92) 0%,
rgba(8, 37, 51, 0.72) 45%,
rgba(8, 37, 51, 0.35) 100%
);
}

.hero .container {
position: relative;
z-index: 3;
}

.hero-content {
max-width: 1180px;
padding: 120px 0 95px;
}

.eyebrow {
display: inline-flex;
align-items: center;
gap: 8px;
margin-bottom: 18px;
padding: 9px 15px;
border-radius: 999px;
background: rgba(255, 255, 255, 0.14);
border: 1px solid rgba(255, 255, 255, 0.22);
color: #ffffff;
font-size: 14px;
font-weight: 600;
backdrop-filter: blur(12px);
}

.eyebrow i {
color: #f6b044;
}

.hero-content h1 {
max-width: 760px;
margin: 0 0 18px;
color: #ffffff;
font-size: clamp(36px, 5vw, 68px);
line-height: 1.08;
font-weight: 800;
letter-spacing: -1.8px;
}

.hero-content p {
max-width: 660px;
margin: 0 0 30px;
color: rgba(255, 255, 255, 0.86);
font-size: 18px;
line-height: 1.8;
}

.btn-row {
display: flex;
align-items: center;
flex-wrap: wrap;
gap: 14px;
margin-bottom: 34px;
}

.btn {
display: inline-flex;
align-items: center;
justify-content: center;
min-height: 54px;
padding: 0 26px;
border-radius: 999px;
background: #d83212;
color: #ffffff;
font-size: 15px;
font-weight: 700;
text-decoration: none;
border: 1px solid #d83212;
box-shadow: 0 15px 35px rgba(216, 50, 18, 0.28);
transition: all 0.25s ease;
}

.btn:hover {
transform: translateY(-2px);
background: #bf2b0e;
border-color: #bf2b0e;
color: #ffffff;
}

.btn.secondary {
background: rgba(255, 255, 255, 0.14);
border-color: rgba(255, 255, 255, 0.35);
color: #ffffff;
box-shadow: none;
backdrop-filter: blur(12px);
}

.btn.secondary:hover {
background: #ffffff;
color: #12394a;
}

.hero-booking-box {
width: 100%;
max-width: 1215px;
display: grid;
grid-template-columns: 1.3fr 1.1fr 0.82fr 0.82fr 178px;
align-items: stretch;
padding: 12px;
border-radius: 18px;
background: rgba(255, 255, 255, 0.96);
border: 1px solid rgba(255, 255, 255, 0.7);
box-shadow:
0 30px 80px rgba(0, 0, 0, 0.24),
inset 0 1px 0 rgba(255, 255, 255, 0.8);
backdrop-filter: blur(18px);
}

.hero-booking-field {
position: relative;
padding: 4px 18px;
min-height: 70px;
display: flex;
flex-direction: column;
justify-content: center;
}

.hero-booking-field:not(:first-child) {
border-left: 1px solid rgba(18, 57, 74, 0.13);
}

.hero-booking-field label {
display: block;
margin-bottom: 8px;
color: #687782;
font-size: 12px;
font-weight: 800;
text-transform: uppercase;
letter-spacing: 0.4px;
}

.hero-booking-input {
position: relative;
display: flex;
align-items: center;
gap: 10px;
min-width: 0;
}

.hero-booking-input i {
color: #d83212;
font-size: 15px;
flex: 0 0 auto;
}

.hero-booking-input input {
width: 100%;
min-width: 0;
border: 0;
outline: none;
background: transparent;
color: #111827;
font-size: 15px;
font-weight: 600;
font-family: inherit;
}

.hero-booking-input input::placeholder {
color: #697782;
font-weight: 500;
}

.hero-booking-input input:focus {
outline: 2px solid rgba(216, 50, 18, 0.22);
outline-offset: 6px;
border-radius: 8px;
}

.hero-date-group {
gap: 8px;
}

.hero-date-group input {
max-width: 132px;
}

.date-arrow {
color: #111827;
font-weight: 700;
}

.hero-mini-stepper {
display: flex;
align-items: center;
gap: 10px;
}

.hero-mini-stepper button,
.modal-stepper button {
width: 32px;
height: 32px;
border: 0;
border-radius: 50%;
background: rgba(216, 50, 18, 0.12);
color: #d83212;
font-size: 20px;
font-weight: 900;
line-height: 1;
cursor: pointer;
transition: all 0.2s ease;
}

.hero-mini-stepper button:hover,
.modal-stepper button:hover {
background: #d83212;
color: #ffffff;
}

.hero-mini-stepper input,
.modal-stepper input {
width: 48px !important;
height: 34px !important;
min-width: 48px !important;
padding: 0 !important;
border: 1px solid rgba(18, 57, 74, 0.14) !important;
border-radius: 12px !important;
background: #ffffff !important;
color: #111827 !important;
-webkit-text-fill-color: #111827 !important;
opacity: 1 !important;
text-align: center !important;
font-size: 16px !important;
font-weight: 900 !important;
line-height: 34px !important;
appearance: textfield !important;
pointer-events: none;
}

.hero-mini-stepper input::-webkit-outer-spin-button,
.hero-mini-stepper input::-webkit-inner-spin-button,
.modal-stepper input::-webkit-outer-spin-button,
.modal-stepper input::-webkit-inner-spin-button {
margin: 0;
appearance: none;
}

.hero-booking-action {
display: flex;
align-items: stretch;
}

.hero-booking-action button {
width: 100%;
min-height: 70px;
border: 0;
border-radius: 12px;
background: linear-gradient(135deg, #d83212 0%, #b9270c 100%);
color: #ffffff;
font-size: 15px;
font-weight: 800;
text-transform: uppercase;
letter-spacing: 0.5px;
cursor: pointer;
box-shadow: 0 18px 34px rgba(216, 50, 18, 0.28);
transition: all 0.25s ease;
}

.hero-booking-action button:hover {
transform: translateY(-1px);
box-shadow: 0 22px 42px rgba(216, 50, 18, 0.36);
}

.search-modal-overlay,
.booking-modal-overlay {
position: fixed;
inset: 0;
z-index: 9999;
display: none;
align-items: center;
justify-content: center;
padding: 22px;
background: rgba(6, 22, 32, 0.72);
backdrop-filter: blur(10px);
}

.search-modal-overlay.is-open,
.booking-modal-overlay.is-open {
display: flex;
}

.swal2-container,
body > .swal2-container,
.booking-toast-container {
position: fixed !important;
z-index: 2147483647 !important;
pointer-events: none !important;
}

.swal2-popup {
pointer-events: auto !important;
}

.search-modal,
.booking-modal {
width: min(1120px, 100%);
max-height: 92vh;
overflow: hidden;
border-radius: 28px;
background: #f8fafc;
box-shadow: 0 34px 100px rgba(0, 0, 0, 0.35);
border: 1px solid rgba(255, 255, 255, 0.76);
}

.booking-modal {
width: min(820px, 100%);
}

.search-modal-header,
.booking-modal-header {
display: flex;
align-items: flex-start;
justify-content: space-between;
gap: 18px;
padding: 24px 26px;
background:
radial-gradient(circle at top left, rgba(216, 50, 18, 0.16), transparent 36%),
#ffffff;
border-bottom: 1px solid rgba(18, 57, 74, 0.09);
}

.search-modal-header h2,
.booking-modal-header h2 {
margin: 0 0 6px;
color: #12394a;
font-size: 26px;
font-weight: 900;
}

.modal-close {
width: 42px;
height: 42px;
border: 0;
border-radius: 50%;
background: #f1f5f9;
color: #0f172a;
cursor: pointer;
font-size: 18px;
transition: all 0.2s ease;
}

.modal-close:hover {
background: #d83212;
color: #ffffff;
}

.search-modal-body,
.booking-modal-body {
max-height: calc(92vh - 110px);
overflow-y: auto;
padding: 24px;
}

.search-summary {
display: flex;
align-items: center;
flex-wrap: wrap;
gap: 10px;
margin-bottom: 18px;
}

.search-chip {
display: inline-flex;
align-items: center;
gap: 8px;
padding: 9px 13px;
border-radius: 999px;
background: #ffffff;
color: #334155;
border: 1px solid #e2e8f0;
font-size: 13px;
font-weight: 800;
}

.search-results-list {
display: grid;
grid-template-columns: 1fr;
gap: 18px;
}

.search-result-card {
display: grid;
grid-template-columns: 310px 1fr;
gap: 0;
overflow: hidden;
border-radius: 24px;
background: #ffffff;
border: 1px solid #e5e7eb;
box-shadow: 0 18px 48px rgba(15, 23, 42, 0.08);
}

.result-gallery {
position: relative;
min-height: 255px;
background: #12394a;
overflow: hidden;
}

.result-gallery-track {
height: 100%;
}

.result-gallery-slide {
display: none;
width: 100%;
height: 100%;
}

.result-gallery-slide.is-active {
display: block;
}

.result-gallery-slide img {
width: 100%;
height: 100%;
object-fit: cover;
}

.gallery-nav {
position: absolute;
top: 50%;
transform: translateY(-50%);
width: 34px;
height: 34px;
border: 0;
border-radius: 50%;
background: rgba(255, 255, 255, 0.9);
color: #12394a;
cursor: pointer;
box-shadow: 0 8px 20px rgba(0, 0, 0, 0.16);
}

.gallery-nav.prev {
left: 12px;
}

.gallery-nav.next {
right: 12px;
}

.gallery-counter {
position: absolute;
left: 12px;
bottom: 12px;
padding: 7px 10px;
border-radius: 999px;
background: rgba(0, 0, 0, 0.52);
color: #ffffff;
font-size: 12px;
font-weight: 800;
}

.result-content {
padding: 22px;
display: flex;
flex-direction: column;
gap: 14px;
}

.result-content h3 {
margin: 0;
color: #12394a;
font-size: 24px;
font-weight: 900;
}

.result-content p {
margin: 0;
color: #64748b;
line-height: 1.8;
}

.result-meta {
display: flex;
flex-wrap: wrap;
gap: 9px;
}

.result-meta span {
display: inline-flex;
align-items: center;
gap: 7px;
padding: 8px 10px;
border-radius: 999px;
background: #f8fafc;
color: #334155;
font-size: 13px;
font-weight: 800;
border: 1px solid #e2e8f0;
}

.result-footer {
display: flex;
align-items: center;
justify-content: space-between;
gap: 14px;
margin-top: auto;
padding-top: 8px;
}

.result-price {
color: #d83212;
font-size: 20px;
font-weight: 950;
}

.result-actions {
display: flex;
flex-wrap: wrap;
gap: 10px;
}

.result-actions .btn {
min-height: 44px;
padding: 0 18px;
font-size: 13px;
}

.result-actions .btn.outline {
background: #ffffff;
color: #12394a;
border-color: #cbd5e1;
box-shadow: none;
}

.booking-grid {
display: grid;
grid-template-columns: repeat(2, minmax(0, 1fr));
gap: 14px;
}

.booking-grid .form-group.full {
grid-column: 1 / -1;
}

.booking-modal .form-group label {
font-weight: 800;
color: #12394a;
}

.booking-modal .form-group input,
.booking-modal .form-group textarea {
width: 100%;
min-height: 48px;
border: 1px solid #dbe3ec;
border-radius: 14px;
padding: 0 14px;
font-family: inherit;
background: #ffffff;
}

.booking-modal .form-group textarea {
min-height: 96px;
padding-top: 12px;
resize: vertical;
}

.modal-stepper {
display: flex;
align-items: center;
justify-content: space-between;
gap: 12px;
padding: 12px 14px;
border-radius: 16px;
background: #ffffff;
border: 1px solid #dbe3ec;
}

.modal-stepper span {
color: #12394a;
font-weight: 850;
}

.modal-stepper-control {
display: flex;
align-items: center;
gap: 9px;
}

.booking-selected-box {
display: flex;
align-items: center;
gap: 14px;
margin-bottom: 18px;
padding: 14px;
border-radius: 20px;
background: #ffffff;
border: 1px solid #e2e8f0;
}

.booking-selected-box img {
width: 86px;
height: 68px;
object-fit: cover;
border-radius: 14px;
}

.booking-selected-box h3 {
margin: 0 0 4px;
color: #12394a;
font-size: 18px;
font-weight: 900;
}

.booking-selected-box p {
margin: 0;
color: #64748b;
font-size: 13px;
}

.no-results {
display: none;
padding: 28px;
border-radius: 22px;
background: #ffffff;
color: #64748b;
text-align: center;
border: 1px dashed #cbd5e1;
}

.no-results.is-visible {
display: block;
}

@media (max-width: 1199px) {
.hero {
min-height: auto;
}

.hero-content {
padding: 100px 0 80px;
}

.hero-booking-box {
grid-template-columns: repeat(2, minmax(0, 1fr));
gap: 0;
}

.hero-booking-field {
border-left: 0 !important;
border-bottom: 1px solid rgba(18, 57, 74, 0.12);
}

.hero-booking-field:nth-child(odd) {
border-right: 1px solid rgba(18, 57, 74, 0.12);
}

.hero-booking-action {
grid-column: 1 / -1;
padding-top: 12px;
}
}

@media (max-width: 767px) {
.hero-content {
padding: 85px 0 60px;
}

.hero-content h1 {
letter-spacing: -0.8px;
}

.hero-content p {
font-size: 16px;
}

.btn-row,
.btn-row .btn {
width: 100%;
}

.hero-booking-box {
grid-template-columns: 1fr;
padding: 10px;
border-radius: 16px;
}

.hero-booking-field {
padding: 16px 14px;
border-right: 0 !important;
border-left: 0 !important;
border-bottom: 1px solid rgba(18, 57, 74, 0.12);
}

.hero-date-group {
flex-wrap: wrap;
}

.hero-date-group input {
max-width: none;
flex: 1 1 120px;
}

.hero-booking-action {
padding-top: 10px;
}

.hero-booking-action button {
min-height: 58px;
}

.search-modal-overlay,
.booking-modal-overlay {
padding: 10px;
}

.search-modal,
.booking-modal {
border-radius: 20px;
}

.search-modal-header,
.booking-modal-header {
padding: 18px;
}

.search-modal-body,
.booking-modal-body {
padding: 16px;
}

.search-result-card {
grid-template-columns: 1fr;
}

.result-gallery {
min-height: 230px;
}

.result-footer,
.booking-selected-box {
align-items: flex-start;
flex-direction: column;
}

.booking-grid {
grid-template-columns: 1fr;
}
}

@media (max-width: 420px) {
.eyebrow,
.hero-booking-input input {
font-size: 12px;
}
}

/* =========================================================
   Luxor Total Solar Eclipse Feature
   ========================================================= */
.eclipse-event-section {
    width: 100%;
    margin: 0;
    padding: 0 0 90px;
    background: transparent;
}

.eclipse-event-card {
    width: 100%;
    margin: 0;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid rgba(18, 57, 74, 0.12);
    border-radius: 26px;
    box-shadow: 0 24px 70px rgba(15, 23, 42, 0.10);
}

.eclipse-event-visual {
    position: relative;
    width: 100%;
    height: 180px;
    margin: 0;
    overflow: hidden;
    line-height: 0;
    background: #223b68;
}

.eclipse-event-visual svg {
    display: block;
    width: 100%;
    height: 100%;
}

.eclipse-event-body {
    position: relative;
    padding: 40px 42px 42px;
}

.eclipse-event-body::before {
    position: absolute;
    top: 0;
    left: 42px;
    width: 92px;
    height: 5px;
    content: "";
    background: linear-gradient(
        90deg,
        #c58b24 0%,
        #f1cf79 100%
    );
    border-radius: 0 0 7px 7px;
}

.eclipse-event-badge {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin: 0 0 18px;
    padding: 9px 16px;
    color: #8a5b12;
    font-size: 14px;
    font-weight: 800;
    line-height: 1.4;
    background: #fff8e8;
    border: 1px solid #eed69d;
    border-radius: 999px;
}

.eclipse-event-badge i {
    color: #d49a2e;
}

.eclipse-event-title {
    width: 100%;
    margin: 0 0 14px;
    color: #12394a;
    font-size: clamp(10px, 3vw, 42px);
    font-weight: 900;
    line-height: 1.2;
    letter-spacing: -1px;
    white-space: nowrap;
}

.eclipse-event-intro {
    margin: 0 0 24px;
    color: #c17b16;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.6;
}

.eclipse-event-content {
    color: #586873;
    font-size: 17px;
    line-height: 1.9;
}

.eclipse-event-content p {
    margin: 0 0 18px;
}

.eclipse-event-content p:last-child {
    margin-bottom: 0;
}

.eclipse-event-highlight {
    color: #243946;
    font-weight: 700;
}

.eclipse-event-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-top: 30px;
    padding-top: 26px;
    border-top: 1px solid #e8edf0;
}

.eclipse-event-detail {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    padding: 17px 18px;
    background: #f8fafb;
    border: 1px solid #e5eaed;
    border-radius: 17px;
}

.eclipse-event-detail-icon {
    display: inline-flex;
    flex: 0 0 46px;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    color: #b27316;
    font-size: 18px;
    background: #fff2d2;
    border-radius: 50%;
}

.eclipse-event-detail-content {
    min-width: 0;
}

.eclipse-event-detail-label {
    display: block;
    margin: 0 0 3px;
    color: #7a8790;
    font-size: 12px;
    font-weight: 800;
    line-height: 1.4;
    text-transform: uppercase;
    letter-spacing: 0.7px;
}

.eclipse-event-detail-value {
    display: block;
    color: #183746;
    font-size: 16px;
    font-weight: 900;
    line-height: 1.5;
}

@media (max-width: 991px) {
    .eclipse-event-section {
        padding-bottom: 72px;
    }

    .eclipse-event-visual {
        height: 160px;
    }

    .eclipse-event-body {
        padding: 36px 30px 34px;
    }

    .eclipse-event-body::before {
        left: 30px;
    }

    .eclipse-event-title {
        letter-spacing: -0.6px;
    }
}

@media (max-width: 767px) {
    .eclipse-event-section {
        padding-bottom: 58px;
    }

    .eclipse-event-card {
        border-radius: 20px;
    }

    .eclipse-event-visual {
        height: 142px;
    }

    .eclipse-event-body {
        padding: 32px 20px 24px;
    }

    .eclipse-event-body::before {
        left: 20px;
        width: 76px;
    }

    .eclipse-event-title {
        line-height: 1.28;
        letter-spacing: -0.45px;
    }

    .eclipse-event-intro {
        margin-bottom: 20px;
        font-size: 16px;
    }

    .eclipse-event-content {
        font-size: 15px;
        line-height: 1.8;
    }

    .eclipse-event-details {
        grid-template-columns: 1fr;
        margin-top: 24px;
        padding-top: 22px;
    }
}

@media (max-width: 420px) {
    .eclipse-event-visual {
        height: 125px;
    }

    .eclipse-event-badge {
        font-size: 12px;
    }
}

</style>
<section class="hero">
<img class="hero-bg" src="<?= h(asset('images/signaturehouseluxor.webp')); ?>" alt="<?= h(setting('site_name', 'Signature House Luxor')); ?>" width="1920" height="900" fetchpriority="high" decoding="async" >
<div class="hero-overlay"></div>
<div class="container">
<div class="hero-content">
<span class="eyebrow">
<i class="fa-solid fa-star"></i>
<?= h(t('hero_eyebrow')); ?>
</span>

<h1>
<?= h(t('hero_title')); ?>
</h1>

<p>
<?= h(t('hero_desc')); ?>
</p>

<div class="btn-row">
<a class="btn" href="<?= h(url('apartment/')); ?>">
<?= h(t('nav_apartments')); ?>
</a>

<a class="btn secondary" href="<?= h(url('contact-us/')); ?>">
<?= h(t('nav_contact')); ?>
</a>
</div>

<form class="hero-booking-box" id="heroSearchForm" action="#" method="get">
<div class="hero-booking-field">
<label for="hero_destination">
<?= h(t('field_destination')); ?>
</label>

<div class="hero-booking-input">
<i class="fa-solid fa-magnifying-glass"></i>

<input
type="text"
id="hero_destination"
name="destination"
placeholder="Luxor, Egypt"
aria-label="Destination"
>
</div>
</div>

<div class="hero-booking-field">
<label for="hero_checkin">
<?= h(t('field_stay_dates')); ?>
</label>

<div class="hero-booking-input hero-date-group">
<i class="fa-solid fa-calendar-days"></i>

<input
class="js-date-picker"
type="text"
id="hero_checkin"
name="check_in"
placeholder="Check in"
aria-label="Check in date"
>

<span class="date-arrow">
→
</span>

<input
class="js-date-picker"
type="text"
id="hero_checkout"
name="check_out"
placeholder="Check out"
aria-label="Check out date"
>
</div>
</div>

<div class="hero-booking-field">
<label>
<?= h(t('field_adults')); ?>
</label>

<div class="hero-booking-input hero-mini-stepper" data-hotel-stepper>
<i class="fa-solid fa-user-group"></i>
<button type="button" data-hotel-step="-1" aria-label="Decrease adults">−</button>
<input type="number" id="hero_adults" name="adults" value="1" min="1" readonly>
<button type="button" data-hotel-step="1" aria-label="Increase adults">+</button>
</div>
</div>

<div class="hero-booking-field">
<label>
<?= h(t('field_children')); ?>
</label>

<div class="hero-booking-input hero-mini-stepper" data-hotel-stepper>
<i class="fa-solid fa-child"></i>
<button type="button" data-hotel-step="-1" aria-label="Decrease children">−</button>
<input type="number" id="hero_children" name="children" value="0" min="0" readonly>
<button type="button" data-hotel-step="1" aria-label="Increase children">+</button>
</div>
</div>

<div class="hero-booking-action">
<button type="submit">
<?= h(t('btn_search')); ?>
</button>
</div>
</form>
</div>
</div>
</section>

<section class="section">
<div class="container">
<div class="section-head center-title">
<span class="section-kicker"><i class="fa-solid fa-house-chimney-window"></i> <?= h(t('featured_kicker')); ?></span>
<h2><?= h(t('featured_apartments_title')); ?></h2>
<p><?= h(t('featured_apartments_desc')); ?></p>
</div>
<div class="grid grid-3">
<?php foreach ($apartments as $apartment) include __DIR__ . '/inc/apartment-card.php'; ?>
</div>
</div>
</section>






<section class="section soft">
<div class="container">
<div class="section-head center-title">
<span class="section-kicker"><i class="fa-solid fa-screwdriver-wrench"></i> <?= h(t('services_kicker')); ?></span>
<h2><?= h(t('services_title')); ?></h2>
<p><?= h(t('services_desc')); ?></p>
</div>
<div class="grid services-grid">
<?php foreach ($services as $service) : ?>
<div class="icon-card">
<i class="<?= h($service['icon']); ?>"></i>
<h3><?= h($service['title']); ?></h3>
<p><?= h($service['description']); ?></p>
</div>
<?php endforeach; ?>
</div>
</div>
</section>

<section class="section">
<div class="container">
<div class="section-head center-title">
<span class="section-kicker"><i class="fa-regular fa-images"></i> <?= h(t('gallery_kicker')); ?></span>
<h2><?= h(t('gallery_title')); ?></h2>
<p><?= h(t('gallery_desc')); ?></p>
<div class="section-action"><a class="btn" href="<?= h(url('gallery/')); ?>"><?= h(t('btn_view_gallery')); ?></a></div>
</div>
<div class="gallery-grid">
<?php foreach ($gallery as $item) : ?>
<a class="gallery-item js-lightbox" href="<?= h(upload_url($item['image'])); ?>">
<img src="<?= h(upload_url($item['image'])); ?>" alt="<?= h($item['title']); ?>">
</a>
<?php endforeach; ?>
</div>
</div>
</section>

<section class="section soft">
<div class="container">
<div class="section-head center-title">
<span class="section-kicker"><i class="fa-regular fa-newspaper"></i> <?= h(t('blog_kicker')); ?></span>
<h2><?= h(t('blog_title')); ?></h2>
<p><?= h(t('blog_desc')); ?></p>
<div class="section-action"><a class="btn" href="<?= h(url('blog/')); ?>"><?= h(t('btn_read_blog')); ?></a></div>
</div>
<div class="grid grid-3">
<?php foreach ($posts as $post) include __DIR__ . '/inc/blog-card.php'; ?>
</div>
</div>
</section>

<!-- Google Maps & Prime Location Section -->
<section class="section location-map-section">
<div class="container">
<div class="section-head center-title">
<span class="section-kicker"><i class="fa-solid fa-map-location-dot"></i> <?= h(t('location_kicker')); ?></span>
<h2><?= h(t('location_title')); ?></h2>
<p><?= h(t('location_desc')); ?></p>
</div>

<div class="location-map-grid">
<div class="location-info-card">
<h3><?= h(t('how_to_reach')); ?></h3>
<p class="location-address">
<i class="fa-solid fa-location-dot"></i>
<span><?= h(setting('site_address', '22 Behind AlShaab Club St, Gazirat Al Awameyah, Luxor, Egypt')); ?></span>
</p>

<div class="proximity-list">
<div class="proximity-item">
<div class="proximity-icon"><i class="fa-solid fa-water"></i></div>
<div>
<strong><?= h(t('nile_corniche')); ?></strong>
<span><?= h(t('nile_time')); ?></span>
</div>
</div>

<div class="proximity-item">
<div class="proximity-icon"><i class="fa-solid fa-landmark"></i></div>
<div>
<strong><?= h(t('luxor_temple')); ?></strong>
<span><?= h(t('luxor_temple_time')); ?></span>
</div>
</div>

<div class="proximity-item">
<div class="proximity-icon"><i class="fa-solid fa-monument"></i></div>
<div>
<strong><?= h(t('karnak_temple')); ?></strong>
<span><?= h(t('karnak_time')); ?></span>
</div>
</div>

<div class="proximity-item">
<div class="proximity-icon"><i class="fa-solid fa-plane-departure"></i></div>
<div>
<strong><?= h(t('airport_title')); ?></strong>
<span><?= h(t('airport_time')); ?></span>
</div>
</div>
</div>

<div class="location-cta-box">
<a href="<?= h(setting('social_google_maps') !== '' ? setting('social_google_maps') : 'https://maps.google.com/maps?q=22+Behind+AlShaab+Club+St,+Gazirat+Al+Awameyah,+Luxor,+Egypt'); ?>" target="_blank" rel="noopener nofollow" class="btn btn-map-full">
<i class="fa-solid fa-diamond-turn-right"></i> <?= h(t('btn_open_google_maps')); ?>
</a>
<a href="https://wa.me/<?= h(preg_replace('/\D+/', '', setting('site_whatsapp'))); ?>" target="_blank" rel="noopener nofollow" class="btn secondary btn-map-full">
<i class="fa-brands fa-whatsapp"></i> <?= h(t('btn_airport_pickup')); ?>
</a>
</div>
</div>

<div class="location-embed-wrap">
<div class="map-frame-box">
<iframe
title="Signature House Luxor Google Map"
src="https://maps.google.com/maps?q=22+Behind+AlShaab+Club+St,+Gazirat+Al+Awameyah,+Luxor,+Egypt&t=&z=16&ie=UTF8&iwloc=&output=embed"
width="100%"
height="480"
style="border:0;"
allowfullscreen=""
loading="lazy"
referrerpolicy="no-referrer-when-downgrade">
</iframe>
</div>
</div>
</div>
</div>
</section>

<div class="search-modal-overlay" id="searchResultsModal" aria-hidden="true">
<div class="search-modal" role="dialog" aria-modal="true" aria-labelledby="searchResultsTitle">
<div class="search-modal-header">
<div>
<h2 id="searchResultsTitle">Available Apartments</h2>
</div>
<button class="modal-close" type="button" data-close-modal="searchResultsModal" aria-label="Close search results">
<i class="fa-solid fa-xmark"></i>
</button>
</div>

<div class="search-modal-body">
<div class="search-summary" id="searchSummary"></div>
<div class="no-results" id="noSearchResults">No apartments matched your search. Try changing the number of guests or search text.</div>

<div class="search-results-list" id="searchResultsList">
<?php foreach ($searchCards as $cardIndex => $card) : ?>
<?php
$apartment = $card['apartment'];
$cardGallery = $card['gallery'];
$keywords = strtolower(trim(
($apartment['title'] ?? '') . ' ' .
($apartment['short_description'] ?? '') . ' ' .
($apartment['description'] ?? '') . ' ' .
($apartment['size_text'] ?? '')
));
$detailsUrl = url('apartment/' . $apartment['slug'] . '/');
?>
<article
class="search-result-card"
data-result-card
data-title="<?= h($apartment['title']); ?>"
data-image="<?= h(upload_url($apartment['main_image'])); ?>"
data-keywords="<?= h($keywords); ?>"
data-max-adults="<?= (int) ($apartment['max_adults'] ?? 99); ?>"
data-max-children="<?= (int) ($apartment['max_children'] ?? 99); ?>"
data-apartment-id="<?= (int) $apartment['id']; ?>"
data-price="<?= h($apartment['show_price'] ? $apartment['price_per_night'] : 0); ?>"
data-base-adults="<?= h($apartment['base_adults'] ?? 1); ?>"
data-extra-adult="<?= h($apartment['extra_adult_price'] ?? 0); ?>"
data-child-price="<?= h($apartment['child_price'] ?? 0); ?>"
data-infant-price="<?= h($apartment['infant_price'] ?? 0); ?>"
>
<div class="result-gallery" data-gallery>
<div class="result-gallery-track">
<?php foreach ($cardGallery as $imageIndex => $image) : ?>
<a
class="result-gallery-slide <?= $imageIndex === 0 ? 'is-active' : ''; ?>"
href="<?= h(upload_url($image['image'])); ?>"
target="_blank"
rel="noopener"
data-slide
>
<img src="<?= h(upload_url($image['image'])); ?>" alt="<?= h($image['title'] ?: $apartment['title']); ?>">
</a>
<?php endforeach; ?>
</div>

<?php if (count($cardGallery) > 1) : ?>
<button class="gallery-nav prev" type="button" data-gallery-prev aria-label="Previous image">
<i class="fa-solid fa-chevron-left"></i>
</button>
<button class="gallery-nav next" type="button" data-gallery-next aria-label="Next image">
<i class="fa-solid fa-chevron-right"></i>
</button>
<?php endif; ?>

<span class="gallery-counter" data-gallery-counter>1 / <?= count($cardGallery); ?></span>
</div>

<div class="result-content">
<h3><?= h($apartment['title']); ?></h3>
<p><?= h($apartment['short_description'] ?: $apartment['description']); ?></p>

<div class="result-meta">
<span><i class="fa-solid fa-user-group"></i> <?= (int) $apartment['max_adults']; ?> Adults</span>
<span><i class="fa-solid fa-child"></i> <?= (int) $apartment['max_children']; ?> Children</span>
<span><i class="fa-solid fa-baby"></i> <?= (int) $apartment['max_infants']; ?> Infants</span>
<?php if (!empty($apartment['size_text'])) : ?>
<span><i class="fa-solid fa-ruler-combined"></i> <?= h($apartment['size_text']); ?></span>
<?php endif; ?>
</div>

<div class="result-footer">
<div class="result-price">
<?php if ((int) $apartment['show_price'] === 1) : ?>
$<?= number_format((float) $apartment['price_per_night'], 2); ?> / night
<?php else : ?>
Price on request
<?php endif; ?>
</div>

<div class="result-actions">
<a class="btn outline" href="<?= h($detailsUrl); ?>">Details</a>
<button class="btn" type="button" data-open-booking>Book Now</button>
</div>
</div>
</div>
</article>
<?php endforeach; ?>
</div>
</div>
</div>
</div>

<div class="booking-modal-overlay <?= $bookingError ? 'is-open' : ''; ?>" id="bookingModal" aria-hidden="<?= $bookingError ? 'false' : 'true'; ?>">
<div class="booking-modal" role="dialog" aria-modal="true" aria-labelledby="bookingModalTitle">
<div class="booking-modal-header">
<div>
<h2 id="bookingModalTitle">Complete Your Booking</h2>
</div>
<button class="modal-close" type="button" data-close-modal="bookingModal" aria-label="Close booking form">
<i class="fa-solid fa-xmark"></i>
</button>
</div>

<div class="booking-modal-body">
<div class="booking-selected-box">
<img id="bookingSelectedImage" src="<?= h(upload_url($heroImage)); ?>" alt="Selected apartment">
<div>
<h3 id="bookingSelectedTitle">Selected apartment</h3>
<p id="bookingSelectedMeta">Dates and guests will be copied from your search.</p>
</div>
</div>

<form method="post" id="modalBookingForm" data-booking-form>
<input type="hidden" name="booking_csrf" value="<?= h($_SESSION['public_booking_csrf']); ?>">
<input type="hidden" name="booking_source" value="home_search_modal">
<input type="hidden" name="apartment_id" id="modal_apartment_id" value="<?= (int) $postedApartmentId; ?>">

<div class="booking-grid">
<div class="form-group">
<label>Name *</label>
<input name="customer_name" required value="<?= h($_POST['customer_name'] ?? ''); ?>">
</div>

<div class="form-group">
<label>Phone *</label>
<input type="tel" name="customer_phone" required value="<?= h($_POST['customer_phone'] ?? ''); ?>">
</div>

<div class="form-group">
<label>Email</label>
<input type="email" name="customer_email" value="<?= h($_POST['customer_email'] ?? ''); ?>">
</div>

<div class="form-group">
<label>WhatsApp</label>
<input type="tel" name="customer_whatsapp" value="<?= h($_POST['customer_whatsapp'] ?? ''); ?>">
</div>

<div class="form-group">
<label>Check in *</label>
<input class="js-date-picker" type="text" name="check_in" id="modal_check_in" placeholder="Select date" required value="<?= h($_POST['check_in'] ?? ''); ?>">
</div>

<div class="form-group">
<label>Check out *</label>
<input class="js-date-picker" type="text" name="check_out" id="modal_check_out" placeholder="Select date" required value="<?= h($_POST['check_out'] ?? ''); ?>">
</div>

<div class="modal-stepper" data-hotel-stepper>
<span>Adults</span>
<div class="modal-stepper-control">
<button type="button" data-hotel-step="-1">−</button>
<input type="number" name="adults" id="modal_adults" value="<?= h($_POST['adults'] ?? 1); ?>" min="1" readonly>
<button type="button" data-hotel-step="1">+</button>
</div>
</div>

<div class="modal-stepper" data-hotel-stepper>
<span>Children</span>
<div class="modal-stepper-control">
<button type="button" data-hotel-step="-1">−</button>
<input type="number" name="children" id="modal_children" value="<?= h($_POST['children'] ?? 0); ?>" min="0" readonly>
<button type="button" data-hotel-step="1">+</button>
</div>
</div>

<div class="modal-stepper" data-hotel-stepper>
<span>Infants</span>
<div class="modal-stepper-control">
<button type="button" data-hotel-step="-1">−</button>
<input type="number" name="infants" id="modal_infants" value="<?= h($_POST['infants'] ?? 0); ?>" min="0" readonly>
<button type="button" data-hotel-step="1">+</button>
</div>
</div>

<div class="form-group full">
<label>Notes</label>
<textarea name="notes"><?= h($_POST['notes'] ?? ''); ?></textarea>
</div>
</div>

<?= render_turnstile('booking'); ?>

<button class="btn" type="submit" style="width:100%; margin-top:16px;">
Send Booking Request
</button>
</form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
'use strict';

const searchForm = document.getElementById('heroSearchForm');
const resultsModal = document.getElementById('searchResultsModal');
const bookingModal = document.getElementById('bookingModal');
const resultCards = Array.from(document.querySelectorAll('[data-result-card]'));
const noResults = document.getElementById('noSearchResults');
const searchSummary = document.getElementById('searchSummary');

function showToast(type, message) {
if (!message) {
return;
}

if (typeof Swal === 'undefined') {
alert(message);
return;
}

Swal.fire({
target: document.body,
toast: true,
position: 'top-end',
icon: type,
title: message,
showConfirmButton: false,
backdrop: false,
allowOutsideClick: false,
timer: 4500,
timerProgressBar: true,
customClass: {
container: 'booking-toast-container'
},
didOpen: function () {
document.querySelectorAll('.swal2-container').forEach(function (container) {
container.style.setProperty('z-index', '2147483647', 'important');
container.style.setProperty('position', 'fixed', 'important');
});
}
});
}

function openModal(modal) {
if (!modal) {
return;
}

modal.classList.add('is-open');
modal.setAttribute('aria-hidden', 'false');
document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
if (!modal) {
return;
}

modal.classList.remove('is-open');
modal.setAttribute('aria-hidden', 'true');

if (!document.querySelector('.search-modal-overlay.is-open, .booking-modal-overlay.is-open')) {
document.body.style.overflow = '';
}
}

function normalizeText(value) {
return String(value || '').trim().toLowerCase();
}

function getSearchValues() {
return {
destination: document.getElementById('hero_destination')?.value || '',
checkIn: document.getElementById('hero_checkin')?.value || '',
checkOut: document.getElementById('hero_checkout')?.value || '',
adults: parseInt(document.getElementById('hero_adults')?.value || '1', 10),
children: parseInt(document.getElementById('hero_children')?.value || '0', 10),
};
}

function renderSummary(values, count) {
const destination = values.destination ? values.destination : 'All apartments';
const dates = values.checkIn || values.checkOut ? `${values.checkIn || 'Any'} → ${values.checkOut || 'Any'}` : 'Any dates';

searchSummary.innerHTML = `
<span class="search-chip"><i class="fa-solid fa-location-dot"></i> ${destination}</span>
<span class="search-chip"><i class="fa-solid fa-calendar-days"></i> ${dates}</span>
<span class="search-chip"><i class="fa-solid fa-user-group"></i> ${values.adults} Adults</span>
<span class="search-chip"><i class="fa-solid fa-child"></i> ${values.children} Children</span>
<span class="search-chip"><i class="fa-solid fa-house"></i> ${count} Result${count === 1 ? '' : 's'}</span>
`;
}

function filterResults(values) {
const destination = normalizeText(values.destination);
let visibleCount = 0;

resultCards.forEach((card) => {
const keywords = normalizeText(card.dataset.keywords);
const maxAdults = parseInt(card.dataset.maxAdults || '99', 10);
const maxChildren = parseInt(card.dataset.maxChildren || '99', 10);
const matchesText = destination === '' || keywords.includes(destination);
const matchesGuests = values.adults <= maxAdults && values.children <= maxChildren;
const visible = matchesText && matchesGuests;

card.style.display = visible ? '' : 'none';

if (visible) {
visibleCount += 1;
}
});

noResults.classList.toggle('is-visible', visibleCount === 0);
renderSummary(values, visibleCount);
}

function setInputValue(selector, value) {
const input = document.querySelector(selector);

if (input) {
input.value = value;
}
}

function openBookingFromCard(card) {
const values = getSearchValues();
const title = card.dataset.title || 'Selected apartment';
const image = card.dataset.image || '';

setInputValue('#modal_apartment_id', card.dataset.apartmentId || '');
setInputValue('#modal_check_in', values.checkIn);
setInputValue('#modal_check_out', values.checkOut);
setInputValue('#modal_adults', Math.max(1, values.adults));
setInputValue('#modal_children', Math.max(0, values.children));
setInputValue('#modal_infants', 0);

const selectedTitle = document.getElementById('bookingSelectedTitle');
const selectedMeta = document.getElementById('bookingSelectedMeta');
const selectedImage = document.getElementById('bookingSelectedImage');
const bookingForm = document.getElementById('modalBookingForm');

if (selectedTitle) {
selectedTitle.textContent = title;
}

if (selectedImage && image) {
selectedImage.src = image;
}

if (selectedMeta) {
selectedMeta.textContent = `${values.checkIn || 'Check in'} → ${values.checkOut || 'Check out'} | ${values.adults} adults, ${values.children} children`;
}

if (bookingForm) {
bookingForm.dataset.price = card.dataset.price || '0';
bookingForm.dataset.baseAdults = card.dataset.baseAdults || '1';
bookingForm.dataset.extraAdult = card.dataset.extraAdult || '0';
bookingForm.dataset.childPrice = card.dataset.childPrice || '0';
bookingForm.dataset.infantPrice = card.dataset.infantPrice || '0';
}

closeModal(resultsModal);
openModal(bookingModal);
}

function updateGalleryCounter(gallery, index, total) {
const counter = gallery.querySelector('[data-gallery-counter]');

if (counter) {
counter.textContent = `${index + 1} / ${total}`;
}
}

function moveGallery(gallery, direction) {
const slides = Array.from(gallery.querySelectorAll('[data-slide]'));

if (slides.length <= 1) {
return;
}

let currentIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
currentIndex = currentIndex < 0 ? 0 : currentIndex;

const nextIndex = (currentIndex + direction + slides.length) % slides.length;
slides[currentIndex].classList.remove('is-active');
slides[nextIndex].classList.add('is-active');
updateGalleryCounter(gallery, nextIndex, slides.length);
}

document.querySelectorAll('.js-date-picker').forEach((input) => {
if (typeof flatpickr === 'function') {
flatpickr(input, {
dateFormat: 'Y-m-d',
minDate: 'today',
disableMobile: true,
});
}
});

document.addEventListener('click', (event) => {
const stepButton = event.target.closest('[data-hotel-step]');

if (stepButton) {
event.preventDefault();
event.stopPropagation();
event.stopImmediatePropagation();

const stepper = stepButton.closest('[data-hotel-stepper]');
const input = stepper ? stepper.querySelector('input[type="number"]') : null;

if (input) {
const min = parseInt(input.getAttribute('min') || '0', 10);
const max = input.hasAttribute('max') ? parseInt(input.getAttribute('max'), 10) : null;
const step = parseInt(stepButton.dataset.hotelStep || '0', 10);
const current = parseInt(input.value || String(min), 10);
let nextValue = Math.max(min, current + step);

if (max !== null && !Number.isNaN(max)) {
nextValue = Math.min(max, nextValue);
}

input.value = String(nextValue);
input.setAttribute('value', String(nextValue));
input.dispatchEvent(new Event('input', { bubbles: true }));
input.dispatchEvent(new Event('change', { bubbles: true }));
}
}

const closeButton = event.target.closest('[data-close-modal]');

if (closeButton) {
closeModal(document.getElementById(closeButton.dataset.closeModal));
}

const bookingButton = event.target.closest('[data-open-booking]');

if (bookingButton) {
const card = bookingButton.closest('[data-result-card]');

if (card) {
openBookingFromCard(card);
}
}

const prevButton = event.target.closest('[data-gallery-prev]');
const nextButton = event.target.closest('[data-gallery-next]');

if (prevButton || nextButton) {
const gallery = event.target.closest('[data-gallery]');

if (gallery) {
moveGallery(gallery, prevButton ? -1 : 1);
}
}
});

if (searchForm) {
searchForm.addEventListener('submit', (event) => {
event.preventDefault();
const values = getSearchValues();
filterResults(values);
openModal(resultsModal);
});
}

const modalBookingForm = document.getElementById('modalBookingForm');

if (modalBookingForm) {
modalBookingForm.addEventListener('submit', (event) => {
if (!modalBookingForm.checkValidity()) {
event.preventDefault();
showToast('error', 'Please complete the required fields.');
modalBookingForm.reportValidity();
return;
}

showToast('info', 'Sending your booking request...');
});
}

<?php if ($bookingMessage) : ?>
showToast('success', <?= json_encode($bookingMessage); ?>);
<?php endif; ?>

<?php if ($bookingError) : ?>
showToast('error', <?= json_encode($bookingError); ?>);
<?php endif; ?>

if (bookingModal && bookingModal.classList.contains('is-open')) {
document.body.style.overflow = 'hidden';
}
})();
</script>
<?php include __DIR__ . '/inc/footer.php'; ?>