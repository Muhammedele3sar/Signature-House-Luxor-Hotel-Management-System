<?php

declare(strict_types=1);

/** Shared booking operations for the list and calendar; loaded after authentication. */
function booking_statuses(): array
{
    return [
        'new' => 'New',
        'confirmed' => 'Confirmed',
        'done' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
}

function booking_is_date(string $date): bool
{
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $value !== false && $value->format('Y-m-d') === $date;
}

function booking_filter_input(string $key): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function booking_filter_apartments(PDO $pdo): array
{
    return $pdo->query('SELECT id, title FROM apartments ORDER BY title ASC')->fetchAll();
}

function booking_store_status_update(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['booking_action'] ?? '') !== 'update_status') {
        return;
    }

    if (!admin_can('bookings', 'edit')) {
        http_response_code(403);
        exit('Access denied.');
    }

    check_csrf();

    $id = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    $note = trim((string) ($_POST['status_note'] ?? ''));
    $allowed = array_keys(booking_statuses());

    if (!$id || !in_array($status, $allowed, true) || mb_strlen($note) > 1000) {
        admin_flash('Invalid booking update.', 'error');
        admin_redirect('/dashboard/bookings/');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, status, apartment_id, check_in, check_out FROM bookings WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            throw new RuntimeException('Booking not found.');
        }

        if ($status === 'confirmed' && $booking['apartment_id'] !== null) {
            // Serialize confirmations for the same apartment to avoid race conditions.
            $apartmentLock = $pdo->prepare('SELECT id FROM apartments WHERE id = ? FOR UPDATE');
            $apartmentLock->execute([(int) $booking['apartment_id']]);
            $apartmentLock->fetchColumn();

            $overlap = $pdo->prepare(
                "SELECT COUNT(*) FROM bookings
                 WHERE apartment_id = :apartment_id
                   AND id <> :id
                   AND status = 'confirmed'
                   AND check_in < :check_out
                   AND check_out > :check_in"
            );
            $overlap->execute([
                'apartment_id' => $booking['apartment_id'],
                'id' => $id,
                'check_in' => $booking['check_in'],
                'check_out' => $booking['check_out'],
            ]);

            if ((int) $overlap->fetchColumn() > 0) {
                throw new RuntimeException('This apartment already has a confirmed booking for overlapping dates.');
            }
        }

        if ($booking['status'] !== $status) {
            $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$status, $id]);
        }

        if ($booking['status'] !== $status || $note !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO booking_status_history
                    (booking_id, admin_user_id, old_status, new_status, note, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $id,
                (int) (admin_user()['id'] ?? 0),
                $booking['status'],
                $status,
                $note !== '' ? $note : null,
            ]);
        }

        $pdo->commit();
        admin_flash('Booking updated successfully.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Booking update failed: ' . $exception->getMessage());
        admin_flash($exception instanceof RuntimeException ? $exception->getMessage() : 'Could not update booking.', 'error');
    }

    $returnPath = (string) ($_POST['return_page'] ?? 'bookings');
    $safePage = $returnPath === 'calendar' ? 'calendar/' : 'bookings/';
    $query = trim((string) ($_POST['return_query'] ?? ''));
    $parameters = [];

    parse_str(ltrim($query, '?'), $parsed);

    foreach (['month', 'status', 'apartment_id', 'from', 'to', 'q', 'page'] as $key) {
        if (isset($parsed[$key]) && is_scalar($parsed[$key])) {
            $parameters[$key] = (string) $parsed[$key];
        }
    }

    admin_redirect('/dashboard/' . $safePage . ($parameters ? '?' . http_build_query($parameters) : ''));
}

function booking_history_by_booking(PDO $pdo, array $bookings): array
{
    $ids = array_values(array_unique(array_map(
        static fn (array $booking): int => (int) $booking['id'],
        $bookings
    )));

    if (!$ids) {
        return [];
    }

    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        'SELECT h.*, u.name AS admin_name
         FROM booking_status_history h
         LEFT JOIN admin_users u ON u.id = h.admin_user_id
         WHERE h.booking_id IN (' . $placeholders . ')
         ORDER BY h.id DESC'
    );
    $stmt->execute($ids);
    $history = [];

    foreach ($stmt->fetchAll() as $entry) {
        $history[(int) $entry['booking_id']][] = $entry;
    }

    return $history;
}

function booking_detail_modal(array $booking, string $returnPage, array $history = []): void
{
    $id = (int) $booking['id'];
    $status = (string) $booking['status'];
    $title = (string) ($booking['apartment_title'] ?? 'Apartment removed');
    $query = http_build_query($_GET);
    ?>
    <div class="admin-modal booking-detail-modal" id="bookingModal<?= $id; ?>" role="dialog"
         aria-modal="true" aria-labelledby="bookingModalTitle<?= $id; ?>">
        <div class="modal-panel booking-modal-panel">
            <div class="modal-header">
                <div class="modal-title">
                    <h2 id="bookingModalTitle<?= $id; ?>">Booking #<?= $id; ?></h2>
                    <p><?= h($title); ?> · <?= h($booking['check_in']); ?> to <?= h($booking['check_out']); ?></p>
                </div>
                <button class="modal-close" type="button" data-modal-close aria-label="Close dialog">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="booking-detail-grid">
                    <?php
                    $items = [
                        'Guest' => $booking['customer_name'],
                        'Email' => $booking['customer_email'] ?: 'Not provided',
                        'Phone' => $booking['customer_phone'],
                        'WhatsApp' => $booking['customer_whatsapp'] ?: 'Not provided',
                        'Apartment' => $title,
                        'Check-in' => $booking['check_in'],
                        'Check-out' => $booking['check_out'],
                        'Guests' => (int) $booking['adults'] . ' adults · ' . (int) $booking['children'] . ' children · ' . (int) $booking['infants'] . ' infants',
                        'Estimated total' => '$' . number_format((float) $booking['total_amount'], 2),
                        'Status' => booking_statuses()[$status] ?? ucfirst($status),
                        'Requested on' => $booking['created_at'] ?: 'Not available',
                    ];
                    ?>
                    <?php foreach ($items as $label => $value): ?>
                        <div class="booking-detail-item">
                            <span><?= h($label); ?></span>
                            <strong><?= h($value); ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <div class="booking-detail-item booking-detail-full">
                        <span>Guest notes</span>
                        <strong><?= nl2br(h($booking['notes'] ?: 'No additional notes.')); ?></strong>
                    </div>
                </div>
                <?php if ($history): ?>
                    <div class="booking-history">
                        <h3>Status history</h3>
                        <?php foreach ($history as $entry): ?>
                            <div class="booking-history-entry">
                                <span class="booking-status-dot status-<?= h($entry['new_status']); ?>"></span>
                                <div>
                                    <strong><?= h(booking_statuses()[$entry['old_status']] ?? $entry['old_status']); ?>
                                        → <?= h(booking_statuses()[$entry['new_status']] ?? $entry['new_status']); ?></strong>
                                    <small><?= h($entry['admin_name'] ?: 'Admin'); ?> · <?= h($entry['created_at']); ?></small>
                                    <?php if (!empty($entry['note'])): ?>
                                        <p><?= nl2br(h($entry['note'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (admin_can('bookings', 'edit')): ?>
                    <form method="post" class="booking-status-form">
                        <input type="hidden" name="csrf" value="<?= h(csrf_token()); ?>">
                        <input type="hidden" name="booking_action" value="update_status">
                        <input type="hidden" name="booking_id" value="<?= $id; ?>">
                        <input type="hidden" name="return_page" value="<?= h($returnPage); ?>">
                        <input type="hidden" name="return_query" value="<?= h($query); ?>">
                        <div class="booking-form-row">
                            <div class="form-group">
                                <label for="bookingStatus<?= $id; ?>">Booking status</label>
                                <select id="bookingStatus<?= $id; ?>" name="status" required>
                                    <?php foreach (booking_statuses() as $key => $label): ?>
                                        <option value="<?= h($key); ?>" <?= $status === $key ? 'selected' : ''; ?>>
                                            <?= h($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="bookingNote<?= $id; ?>">Internal status note (optional)</label>
                                <input id="bookingNote<?= $id; ?>" name="status_note" maxlength="1000"
                                       placeholder="e.g. Confirmed by phone">
                            </div>
                        </div>
                        <button type="submit" class="btn">
                            <i class="fa-solid fa-floppy-disk"></i> Save booking status
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}
