<?php
$pageTitle = 'Dashboard';
include __DIR__ . '/admin-header.php';
require_permission('dashboard', 'view');

$stats = [
    'Apartments' => (int) $pdo->query('SELECT COUNT(*) FROM apartments')->fetchColumn(),
    'Bookings' => (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
    'Messages' => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn(),
    'Blog Posts' => (int) $pdo->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn(),
];

$latestBookings = $pdo->query(
    "SELECT b.*, a.title AS apartment_title
     FROM bookings b
     LEFT JOIN apartments a ON a.id = b.apartment_id
     ORDER BY b.id DESC
     LIMIT 6"
)->fetchAll();
?>

<div class="stats-grid">
    <?php foreach ($stats as $label => $value): ?>
        <div class="stat">
            <span><?= h($label); ?></span>
            <strong><?= (int) $value; ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <div>
            <h2>Latest bookings</h2>
        </div>
        <a class="btn light" href="/dashboard/bookings/"><i class="fa-solid fa-calendar-check"></i> View all</a>
    </div>

    <?php if ($latestBookings): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Apartment</th>
                        <th>Dates</th>
                        <th>Guests</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestBookings as $booking): ?>
                        <tr>
                            <td>
                                <span class="row-title"><?= h($booking['customer_name']); ?></span>
                                <span class="row-subtitle"><?= h($booking['customer_phone']); ?></span>
                            </td>
                            <td><?= h($booking['apartment_title'] ?? 'Apartment removed'); ?></td>
                            <td><?= h($booking['check_in']); ?> → <?= h($booking['check_out']); ?></td>
                            <td><?= (int) $booking['adults']; ?> adults / <?= (int) $booking['children']; ?> children / <?= (int) $booking['infants']; ?> infants</td>
                            <td><span class="badge <?= h($booking['status']); ?>"><?= h($booking['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty">
            <i class="fa-solid fa-calendar-plus"></i>
            <h2>No bookings yet</h2>
            <p>New booking requests will appear here.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
