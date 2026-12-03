<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/pms-client.php';
require_once __DIR__ . '/inc/booking-requests.php';

safe_session_init('sh_public_booking');

if (empty($_SESSION['public_booking_csrf'])) {
    $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
}


$slug = $_GET['slug'] ?? '';
$apartment = get_apartment_by_slug($slug);

if (!$apartment) {
    http_response_code(404);
    include __DIR__ . '/not-found.php';
    exit;
}

$images = get_apartment_images((int) $apartment['id']);
$services = get_apartment_services((int) $apartment['id']);
$galleryImages = array_merge(
    [['image' => $apartment['main_image'], 'title' => $apartment['title']]],
    $images
);
$meta = page_meta($apartment);
$message = (string) ($_SESSION['apartment_booking_flash'] ?? '');
unset($_SESSION['apartment_booking_flash']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(
        (string) $_SESSION['public_booking_csrf'],
        trim((string) ($_POST['booking_csrf'] ?? ''))
    )) {
        $error = 'Your booking session has expired. Please reload the page.';
    } elseif (!verify_turnstile('booking')) {
        $error = 'Security verification failed. Please try again.';
    } else {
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

        if ($name === '' || $phone === '' || $checkIn === '' || $checkOut === '') {
            $error = 'Please complete the required fields.';
        } elseif (mb_strlen($name) > 255 || mb_strlen($notes) > 5000) {
            $error = 'Please shorten your name or notes.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $error = public_booking_validate_stay(
                $apartment,
                $checkIn,
                $checkOut,
                $adults,
                $children,
                $infants
            ) ?? '';
        }

        if ($error === '' && public_booking_is_unavailable(
            $pdo,
            (int) $apartment['id'],
            $checkIn,
            $checkOut
        )) {
            $error = 'This apartment is already reserved for those dates.';
        }

        $fingerprint = hash('sha256', implode('|', [
            $phone,
            (string) $apartment['id'],
            $checkIn,
            $checkOut,
        ]));

        if ($error === '' && $fingerprint === ($_SESSION['last_booking_hash'] ?? '')
            && time() - (int) ($_SESSION['last_booking_time'] ?? 0) < 300) {
            $error = 'This request has already been received. Please avoid submitting it twice.';
        }

        if ($error === '') {
            try {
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
                    'apartment_slug' => $apartment['slug'] ?? '',
                    'notes' => $notes,
                ]);

                if (!empty($pmsResponse['error'])) {
                    $error = $pmsResponse['error'];
                } else {
                    $refNo = $pmsResponse['reservation']['reference_no'] ?? ('SHL-' . strtoupper(substr(md5((string) mt_rand()), 0, 6)));
                    $_SESSION['last_booking_hash'] = $fingerprint;
                    $_SESSION['last_booking_time'] = time();
                    $_SESSION['public_booking_csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['apartment_booking_flash'] = 'Reservation #' . $refNo
                        . ' confirmed! Room ' . ($pmsResponse['reservation']['room_number'] ?? 'Allocated') . ' has been booked.';

                    header('Location: ' . url('apartment/' . rawurlencode($apartment['slug']) . '/'), true, 303);
                    exit;
                }
            } catch (Throwable $exception) {
                error_log('Apartment booking save failed: ' . $exception->getMessage());
                $error = 'Unable to save your booking request. Please try again.';
            }
        }
    }
}

include __DIR__ . '/inc/header.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
.detail-stats {
    font-family: "Cairo", "Tajawal", "Inter", Arial, sans-serif;
}

.detail-stat {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    flex-wrap: nowrap;
    min-height: 20px;
    padding: 4px 8px;
    line-height: 1;
}

.detail-stat i {
    flex: 0 0 auto;
    font-size: 14px;
    line-height: 1;
}

.detail-stat strong,
.detail-stat span {
    display: inline-flex;
    align-items: center;
    line-height: 1;
    white-space: nowrap;
}

.detail-stat strong {
    font-size: 17px;
    font-weight: 800;
}

.detail-stat span {
    font-size: 13px;
    font-weight: 600;
}

.booking-panel .form-group input,
.booking-panel .form-group textarea {
    border-radius: 14px;
}

.booking-panel input.js-date-picker {
    background: #ffffff;
    cursor: pointer;
}

@media (max-width: 575px) {
    .detail-stat {
        min-height: 32px;
        padding: 3px 6px;
        gap: 5px;
    }

    .detail-stat i {
        font-size: 14px;
    }

    .detail-stat strong {
        font-size: 15px;
    }

    .detail-stat span {
        font-size: 12px;
    }
}
</style>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs">
            Home / Apartments / <?= h($apartment['title']); ?>
        </div>
        <h1><?= h($apartment['title']); ?></h1>
        <p><?= h($apartment['short_description']); ?></p>
    </div>
</section>

<section class="section">
    <div class="container detail-layout">
        <div>
            <div class="detail-gallery detail-gallery-collage">
                <?php foreach (array_slice($galleryImages, 0, 5) as $index => $image) : ?>
                    <?php $remainingPhotos = max(0, count($galleryImages) - 5); ?>
                    <a
                        class="js-lightbox detail-gallery-tile <?= $index === 0 ? 'is-large' : ''; ?>"
                        href="<?= h(upload_url($image['image'])); ?>"
                        data-gallery="apartment-gallery"
                    >
                        <img src="<?= h(upload_url($image['image'])); ?>" alt="<?= h($image['title'] ?: $apartment['title']); ?>">

                        <?php if ($index === 4 && $remainingPhotos > 0) : ?>
                            <span class="gallery-more-overlay">+<?= (int) $remainingPhotos; ?> Photos</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <?php foreach (array_slice($galleryImages, 5) as $image) : ?>
                    <a
                        class="js-lightbox hidden-lightbox-link"
                        href="<?= h(upload_url($image['image'])); ?>"
                        data-gallery="apartment-gallery"
                    >
                        <img src="<?= h(upload_url($image['image'])); ?>" alt="<?= h($image['title'] ?: $apartment['title']); ?>">
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="panel detail-main-panel">
                <span class="section-kicker">
                    <i class="fa-solid fa-circle-info"></i>
                    Apartment Details
                </span>

                <h2>Apartment Overview</h2>
                <p><?= nl2br(h($apartment['description'])); ?></p>

                <div class="detail-stats">
                    <div class="detail-stat">
                        <i class="fa-solid fa-user-group"></i>
                        <strong><?= (int) $apartment['max_adults']; ?></strong>
                        <span>Adults</span>
                    </div>

                    <div class="detail-stat">
                        <i class="fa-solid fa-child"></i>
                        <strong><?= (int) $apartment['max_children']; ?></strong>
                        <span>Children</span>
                    </div>

                    <div class="detail-stat">
                        <i class="fa-solid fa-baby"></i>
                        <strong><?= (int) $apartment['max_infants']; ?></strong>
                        <span>Infants</span>
                    </div>

                    <div class="detail-stat">
                        <i class="fa-solid fa-ruler-combined"></i>
                        <strong><?= h($apartment['size_text']); ?></strong>
                        <span>Size</span>
                    </div>
                </div>
            </div>

            <div class="panel detail-main-panel" style="margin-top: 24px;">
                <span class="section-kicker">
                    <i class="fa-solid fa-bell-concierge"></i>
                    Guest Comfort
                </span>

                <h2>Included Services</h2>

                <div class="detail-services-grid">
                    <?php foreach ($services as $service) : ?>
                        <div class="detail-service-card">
                            <i class="<?= h($service['icon']); ?>"></i>
                            <div>
                                <h3><?= h($service['title']); ?></h3>
                                <p><?= h($service['description']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <aside class="panel booking-panel">
            <h2>Book this apartment</h2>

            <?php if ($message) : ?>
                <div class="alert success"><?= h($message); ?></div>
            <?php endif; ?>

            <?php if ($error) : ?>
                <div class="alert error"><?= h($error); ?></div>
            <?php endif; ?>

            <?php if ((int) $apartment['show_price'] === 1) : ?>
                <div class="price">
                    $<?= number_format((float) $apartment['price_per_night'], 2); ?> / night
                </div>
                <p data-booking-total style="font-weight: 900; color: var(--secondary);"></p>
            <?php else : ?>
                <p class="alert success">
                    Price is available on request. Send your dates and we will contact you.
                </p>
            <?php endif; ?>

            <form
                method="post"
                data-booking-form
                data-price="<?= h($apartment['show_price'] ? $apartment['price_per_night'] : 0); ?>"
                data-base-adults="<?= h($apartment['base_adults']); ?>"
                data-extra-adult="<?= h($apartment['extra_adult_price']); ?>"
                data-child-price="<?= h($apartment['child_price']); ?>"
                data-infant-price="<?= h($apartment['infant_price']); ?>"
            >
                <input type="hidden" name="booking_csrf" value="<?= h($_SESSION['public_booking_csrf']); ?>">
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
                    <input
                        class="js-date-picker"
                        type="text"
                        name="check_in"
                        placeholder="Select date"
                        required
                        value="<?= h($_POST['check_in'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Check out *</label>
                    <input
                        class="js-date-picker"
                        type="text"
                        name="check_out"
                        placeholder="Select date"
                        required
                        value="<?= h($_POST['check_out'] ?? ''); ?>"
                    >
                </div>

                <div class="guest-stepper" data-stepper>
                    <span>Adults</span>
                    <div class="stepper-control">
                        <button type="button" data-step="-1">−</button>
                        <input type="number" name="adults" value="<?= h($_POST['adults'] ?? 1); ?>" min="1" readonly>
                        <button type="button" data-step="1">+</button>
                    </div>
                </div>

                <div class="guest-stepper" data-stepper style="margin-top: 10px;">
                    <span>Children</span>
                    <div class="stepper-control">
                        <button type="button" data-step="-1">−</button>
                        <input type="number" name="children" value="<?= h($_POST['children'] ?? 0); ?>" min="0" readonly>
                        <button type="button" data-step="1">+</button>
                    </div>
                </div>

                <div class="guest-stepper" data-stepper style="margin-top: 10px;">
                    <span>Infants</span>
                    <div class="stepper-control">
                        <button type="button" data-step="-1">−</button>
                        <input type="number" name="infants" value="<?= h($_POST['infants'] ?? 0); ?>" min="0" readonly>
                        <button type="button" data-step="1">+</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes"><?= h($_POST['notes'] ?? ''); ?></textarea>
                </div>

                <?= render_turnstile('booking'); ?>

                <button class="btn" type="submit" style="width: 100%;">
                    Send Booking Request
                </button>
            </form>
        </aside>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
(function () {
    'use strict';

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
        const button = event.target.closest('[data-step]');

        if (!button) {
            return;
        }

        const stepper = button.closest('[data-stepper]');
        const input = stepper ? stepper.querySelector('input[type="number"]') : null;

        if (!input) {
            return;
        }

        const min = parseInt(input.getAttribute('min') || '0', 10);
        const step = parseInt(button.dataset.step || '0', 10);
        const current = parseInt(input.value || String(min), 10);

        input.value = Math.max(min, current + step);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });
})();
</script>

<?php include __DIR__ . '/inc/footer.php'; ?>
