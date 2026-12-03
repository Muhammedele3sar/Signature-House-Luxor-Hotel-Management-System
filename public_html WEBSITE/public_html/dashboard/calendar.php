<?php

declare(strict_types=1);

$pageTitle = 'Booking Calendar';
require_once __DIR__ . '/auth.php';
require_admin();
if (!admin_can('bookings', 'view')) {
    http_response_code(403);
    exit('Access denied.');
}
require_once __DIR__ . '/booking-common.php';

booking_store_status_update($pdo);

$monthInput = booking_filter_input('month');
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)
    ? DateTimeImmutable::createFromFormat('!Y-m', $monthInput)
    : new DateTimeImmutable('first day of this month 00:00:00');

if (!$month) {
    $month = new DateTimeImmutable('first day of this month 00:00:00');
}

$monthStart = $month->format('Y-m-01');
$monthEnd = $month->modify('first day of next month')->format('Y-m-d');
$startGrid = $month->modify('monday this week');
$endGrid = $month->modify('last day of this month')->modify('sunday this week');
$status = booking_filter_input('status');
$apartmentId = (int) booking_filter_input('apartment_id');
$apartments = booking_filter_apartments($pdo);

$conditions = ['b.check_in < :end_date', 'b.check_out > :start_date'];
$params = [
    'start_date' => $startGrid->format('Y-m-d'),
    'end_date' => $endGrid->modify('+1 day')->format('Y-m-d'),
];

if (array_key_exists($status, booking_statuses())) {
    $conditions[] = 'b.status = :status';
    $params['status'] = $status;
}

if ($apartmentId > 0) {
    $conditions[] = 'b.apartment_id = :apartment_id';
    $params['apartment_id'] = $apartmentId;
}

$stmt = $pdo->prepare(
    'SELECT b.*, a.title AS apartment_title
     FROM bookings b LEFT JOIN apartments a ON a.id = b.apartment_id
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY b.check_in ASC, b.id ASC'
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
$bookingHistory = booking_history_by_booking($pdo, $bookings);
$bookingsByDate = [];

foreach ($bookings as $booking) {
    $start = new DateTimeImmutable($booking['check_in']);
    $checkout = new DateTimeImmutable($booking['check_out']);
    $date = $start < $startGrid ? $startGrid : $start;

    for (; $date < $checkout && $date <= $endGrid; $date = $date->modify('+1 day')) {
        $bookingsByDate[$date->format('Y-m-d')][] = $booking;
    }
}

$navigationQuery = $_GET;
$navigationQuery['month'] = $month->modify('-1 month')->format('Y-m');
$previousLink = '?' . http_build_query($navigationQuery);
$navigationQuery['month'] = $month->modify('+1 month')->format('Y-m');
$nextLink = '?' . http_build_query($navigationQuery);
$days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
$today = date('Y-m-d');

include __DIR__ . '/admin-header.php';
?>
<div class="booking-heading">
    <p>Daily occupancy overview. Each stay runs from check-in until the day before check-out.</p>
    <div class="booking-heading-actions">
        <a class="btn light" href="/dashboard/bookings/"><i class="fa-solid fa-list"></i> Booking list</a>
        <a class="btn light" href="/dashboard/calendar/"><i class="fa-solid fa-calendar-day"></i> Today</a>
    </div>
</div>

<section class="admin-card booking-calendar-card">
    <div class="calendar-toolbar">
        <div>
            <span class="calendar-eyebrow">Reservations overview</span>
            <h2><?= h($month->format('F Y')); ?></h2>
            <p><?= count($bookings); ?> booking<?= count($bookings) === 1 ? '' : 's'; ?> within the displayed calendar</p>
        </div>
        <div class="calendar-controls">
            <form method="get" action="/dashboard/calendar/" class="calendar-filter-form">
                <input type="hidden" name="month" value="<?= h($month->format('Y-m')); ?>">
                <label class="visually-hidden" for="calendarApartment">Apartment</label>
                <select id="calendarApartment" name="apartment_id" aria-label="Filter by apartment">
                    <option value="">All apartments</option>
                    <?php foreach ($apartments as $apartment): ?>
                        <option value="<?= (int) $apartment['id']; ?>" <?= $apartmentId === (int) $apartment['id'] ? 'selected' : ''; ?>>
                            <?= h($apartment['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="visually-hidden" for="calendarStatus">Status</label>
                <select id="calendarStatus" name="status" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <?php foreach (booking_statuses() as $key => $label): ?>
                        <option value="<?= h($key); ?>" <?= $status === $key ? 'selected' : ''; ?>><?= h($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn sm" type="submit">Apply</button>
            </form>
            <div class="calendar-month-nav">
                <a href="<?= h($previousLink); ?>" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></a>
                <a href="<?= h($nextLink); ?>" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></a>
            </div>
        </div>
    </div>

    <div class="calendar-legend" aria-label="Booking status legend">
        <?php foreach (booking_statuses() as $key => $label): ?>
            <span><i class="booking-status-dot status-<?= h($key); ?>"></i> <?= h($label); ?></span>
        <?php endforeach; ?>
    </div>

    <div class="calendar-scroll">
        <div class="booking-month-grid">
            <?php foreach ($days as $day): ?>
                <div class="calendar-weekday"><?= h($day); ?></div>
            <?php endforeach; ?>
            <?php for ($date = $startGrid; $date <= $endGrid; $date = $date->modify('+1 day')): ?>
                <?php
                $dateText = $date->format('Y-m-d');
                $dayBookings = $bookingsByDate[$dateText] ?? [];
                $inMonth = $date->format('Y-m') === $month->format('Y-m');
                ?>
                <div class="calendar-day <?= $inMonth ? '' : 'outside-month'; ?> <?= $dateText === $today ? 'is-today' : ''; ?>">
                    <div class="calendar-day-label">
                        <span><?= $date->format('j'); ?></span>
                        <?php if ($dateText === $today): ?><small>Today</small><?php endif; ?>
                    </div>
                    <div class="calendar-day-events">
                        <?php foreach ($dayBookings as $index => $booking): ?>
                            <button type="button" class="calendar-event status-<?= h($booking['status']); ?>"
                                    data-modal-open="#bookingModal<?= (int) $booking['id']; ?>"
                                    title="<?= h($booking['customer_name'] . ' – ' . ($booking['apartment_title'] ?? 'Apartment removed')); ?>">
                                <strong><?= h($booking['customer_name']); ?></strong>
                                <small><?= h($booking['apartment_title'] ?? 'Apartment removed'); ?> · #<?= (int) $booking['id']; ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<?php foreach ($bookings as $booking): ?>
    <?php booking_detail_modal($booking, 'calendar', $bookingHistory[(int) $booking['id']] ?? []); ?>
<?php endforeach; ?>

<?php include __DIR__ . '/admin-footer.php'; ?>
