<?php

declare(strict_types=1);

$pageTitle = 'Bookings';
require_once __DIR__ . '/auth.php';
require_admin();
if (!admin_can('bookings', 'view')) {
    http_response_code(403);
    exit('Access denied.');
}
require_once __DIR__ . '/booking-common.php';

booking_store_status_update($pdo);

$search = booking_filter_input('q');
$status = booking_filter_input('status');
$apartmentId = (int) booking_filter_input('apartment_id');
$from = booking_filter_input('from');
$to = booking_filter_input('to');
$page = max(1, min(100000, (int) booking_filter_input('page')));
$perPage = 25;
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(b.customer_name LIKE :search_name OR b.customer_phone LIKE :search_phone OR b.customer_email LIKE :search_email OR CAST(b.id AS CHAR) LIKE :search_id)';
    $searchText = '%' . $search . '%';
    $params['search_name'] = $searchText;
    $params['search_phone'] = $searchText;
    $params['search_email'] = $searchText;
    $params['search_id'] = $searchText;
}

if (array_key_exists($status, booking_statuses())) {
    $conditions[] = 'b.status = :status';
    $params['status'] = $status;
}

if ($apartmentId > 0) {
    $conditions[] = 'b.apartment_id = :apartment_id';
    $params['apartment_id'] = $apartmentId;
}

if (booking_is_date($from)) {
    $conditions[] = 'b.check_in >= :from_date';
    $params['from_date'] = $from;
}

if (booking_is_date($to)) {
    $conditions[] = 'b.check_in <= :to_date';
    $params['to_date'] = $to;
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings b' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pageCount = max(1, (int) ceil($total / $perPage));
$page = min($page, $pageCount);

$stmt = $pdo->prepare(
    'SELECT b.*, a.title AS apartment_title
     FROM bookings b LEFT JOIN apartments a ON a.id = b.apartment_id'
    . $where . ' ORDER BY b.created_at DESC, b.id DESC LIMIT :limit OFFSET :offset'
);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$bookings = $stmt->fetchAll();
$bookingHistory = booking_history_by_booking($pdo, $bookings);
$apartments = booking_filter_apartments($pdo);
$stats = array_fill_keys(array_keys(booking_statuses()), 0);

foreach ($pdo->query('SELECT status, COUNT(*) AS count FROM bookings GROUP BY status') as $row) {
    $stats[$row['status']] = (int) $row['count'];
}

include __DIR__ . '/admin-header.php';
?>
<div class="booking-heading">
    <p>Manage guest requests, review stay dates and confirm availability.</p>
    <div class="booking-heading-actions">
        <a class="btn light" href="/dashboard/calendar/"><i class="fa-regular fa-calendar-days"></i> Calendar</a>
        <button type="button" class="btn" data-modal-open="#bookingFilterModal">
            <i class="fa-solid fa-filter"></i> Filter<?= $conditions ? ' · ' . count($conditions) : ''; ?>
        </button>
    </div>
</div>

<div class="booking-stats">
    <?php foreach (booking_statuses() as $key => $label): ?>
        <div class="booking-stat">
            <span class="booking-status-dot status-<?= h($key); ?>"></span>
            <span><?= h($label); ?></span>
            <strong><?= (int) ($stats[$key] ?? 0); ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h2>Booking requests</h2>
            <p><?= number_format($total); ?> matching booking<?= $total === 1 ? '' : 's'; ?></p>
        </div>
        <?php if ($conditions): ?>
            <a class="btn light" href="/dashboard/bookings/"><i class="fa-solid fa-xmark"></i> Clear filters</a>
        <?php endif; ?>
    </div>

    <?php if ($bookings): ?>
        <div class="table-wrap booking-table-wrap">
            <table class="booking-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Guest</th>
                        <th>Apartment</th>
                        <th>Check-in / Check-out</th>
                        <th>Guests</th>
                        <th>Estimate</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td data-label="Reference"><strong>#<?= (int) $booking['id']; ?></strong></td>
                            <td data-label="Guest">
                                <span class="row-title"><?= h($booking['customer_name']); ?></span>
                                <span class="row-subtitle"><?= h($booking['customer_phone']); ?></span>
                            </td>
                            <td data-label="Apartment"><?= h($booking['apartment_title'] ?? 'Apartment removed'); ?></td>
                            <td data-label="Dates">
                                <?= h($booking['check_in']); ?>
                                <span class="row-subtitle">to <?= h($booking['check_out']); ?></span>
                            </td>
                            <td data-label="Guests"><?= (int) $booking['adults'] + (int) $booking['children'] + (int) $booking['infants']; ?></td>
                            <td data-label="Estimate">$<?= number_format((float) $booking['total_amount'], 2); ?></td>
                            <td data-label="Status">
                                <span class="booking-badge status-<?= h($booking['status']); ?>">
                                    <?= h(booking_statuses()[$booking['status']] ?? $booking['status']); ?>
                                </span>
                            </td>
                            <td data-label="Action">
                                <button class="btn sm light" type="button" data-modal-open="#bookingModal<?= (int) $booking['id']; ?>">
                                    <i class="fa-regular fa-eye"></i> Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pageCount > 1): ?>
            <nav class="booking-pagination" aria-label="Bookings pagination">
                <?php
                $pageQuery = $_GET;
                $pageQuery['page'] = max(1, $page - 1);
                ?>
                <a class="btn light <?= $page <= 1 ? 'is-disabled' : ''; ?>"
                   href="?<?= h(http_build_query($pageQuery)); ?>">Previous</a>
                <span>Page <?= $page; ?> of <?= $pageCount; ?></span>
                <?php $pageQuery['page'] = min($pageCount, $page + 1); ?>
                <a class="btn light <?= $page >= $pageCount ? 'is-disabled' : ''; ?>"
                   href="?<?= h(http_build_query($pageQuery)); ?>">Next</a>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="admin-empty">
            <i class="fa-regular fa-calendar-xmark"></i>
            <h2>No matching bookings</h2>
            <p>Try changing the filters or check again when new requests arrive.</p>
        </div>
    <?php endif; ?>
</div>

<div class="admin-modal" id="bookingFilterModal" role="dialog" aria-modal="true" aria-labelledby="bookingFilterTitle">
    <div class="modal-panel booking-filter-panel">
        <div class="modal-header">
            <div class="modal-title">
                <h2 id="bookingFilterTitle">Filter bookings</h2>
                <p>Choose one or more criteria to narrow the booking list.</p>
            </div>
            <button class="modal-close" type="button" data-modal-close aria-label="Close filter"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="get" action="/dashboard/bookings/">
            <div class="modal-body">
                <div class="booking-filter-grid">
                    <div class="form-group">
                        <label for="filterSearch">Guest name, phone, email or reference</label>
                        <input id="filterSearch" name="q" value="<?= h($search); ?>" maxlength="150" placeholder="Search bookings">
                    </div>
                    <div class="form-group">
                        <label for="filterStatus">Status</label>
                        <select id="filterStatus" name="status">
                            <option value="">All statuses</option>
                            <?php foreach (booking_statuses() as $key => $label): ?>
                                <option value="<?= h($key); ?>" <?= $status === $key ? 'selected' : ''; ?>><?= h($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="filterApartment">Apartment</label>
                        <select id="filterApartment" name="apartment_id">
                            <option value="">All apartments</option>
                            <?php foreach ($apartments as $apartment): ?>
                                <option value="<?= (int) $apartment['id']; ?>" <?= $apartmentId === (int) $apartment['id'] ? 'selected' : ''; ?>>
                                    <?= h($apartment['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="filterFrom">Check-in from</label>
                        <input type="date" id="filterFrom" name="from" value="<?= booking_is_date($from) ? h($from) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="filterTo">Check-in until</label>
                        <input type="date" id="filterTo" name="to" value="<?= booking_is_date($to) ? h($to) : ''; ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="/dashboard/bookings/" class="btn light">Reset</a>
                <button class="btn" type="submit"><i class="fa-solid fa-filter"></i> Apply filters</button>
            </div>
        </form>
    </div>
</div>

<?php foreach ($bookings as $booking): ?>
    <?php booking_detail_modal($booking, 'bookings', $bookingHistory[(int) $booking['id']] ?? []); ?>
<?php endforeach; ?>

<?php include __DIR__ . '/admin-footer.php'; ?>
