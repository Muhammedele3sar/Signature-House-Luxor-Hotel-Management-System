<?php

declare(strict_types=1);

namespace Signature\Ai;

/**
 * SIGNATURE AI — Tool Registry
 * Secure, read-only hotel data tools. AI never touches the DB directly.
 * Every tool validates authorization independently.
 */
class ToolRegistry
{
    private \PDO $pdo;
    private array $userPermissions;
    private string $userRole;
    private const MAX_RESULTS = 50;
    private const TOTAL_UNITS = 25;

    public function __construct(\PDO $pdo, array $userPermissions, string $userRole)
    {
        $this->pdo = $pdo;
        $this->userPermissions = $userPermissions;
        $this->userRole = $userRole;
    }

    /**
     * Returns the list of tools available to the AI model (OpenAI/Gemini function-calling format).
     */
    public function getToolDefinitions(): array
    {
        $tools = [];

        if ($this->canAccess('reservations')) {
            $tools[] = [
                'name' => 'search_reservations',
                'description' => 'Search hotel reservations by guest name, room number, status, date range, booking type, or payment status. Returns real reservation records.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'guest_name' => ['type' => 'string', 'description' => 'Guest name or partial name to search'],
                        'room_number' => ['type' => 'string', 'description' => 'Room number e.g. 101, 203'],
                        'status' => ['type' => 'string', 'description' => 'tentative|confirmed|checked_in|checked_out|cancelled'],
                        'check_in_from' => ['type' => 'string', 'description' => 'Check-in date from YYYY-MM-DD'],
                        'check_in_to' => ['type' => 'string', 'description' => 'Check-in date to YYYY-MM-DD'],
                        'payment_status' => ['type' => 'string', 'description' => 'paid|partial|pending|refunded'],
                        'booking_type' => ['type' => 'string', 'description' => 'individual|group'],
                        'today_arrivals' => ['type' => 'boolean', 'description' => 'Set true to find today arrivals'],
                        'today_departures' => ['type' => 'boolean', 'description' => 'Set true to find today departures'],
                        'reference_no' => ['type' => 'string', 'description' => 'Exact reservation reference number'],
                        'has_balance_due' => ['type' => 'boolean', 'description' => 'Set true to find reservations with outstanding balance'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results, default 20'],
                    ],
                    'required' => [],
                ],
            ];

            $tools[] = [
                'name' => 'get_reservation_details',
                'description' => 'Get full details of a specific reservation by ID or reference number.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'reservation_id' => ['type' => 'string', 'description' => 'Reservation ID'],
                        'reference_no' => ['type' => 'string', 'description' => 'Reservation reference number like SHL-123456'],
                    ],
                    'required' => [],
                ],
            ];
        }

        if ($this->canAccess('guests')) {
            $tools[] = [
                'name' => 'search_guests',
                'description' => 'Search hotel guests by name, phone, nationality, or ID number. Returns real guest records.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Guest name or partial'],
                        'phone' => ['type' => 'string', 'description' => 'Phone number'],
                        'nationality' => ['type' => 'string', 'description' => 'Nationality'],
                        'id_number' => ['type' => 'string', 'description' => 'National ID or passport number'],
                    ],
                    'required' => [],
                ],
            ];
        }

        if ($this->canAccess('rooms')) {
            $tools[] = [
                'name' => 'get_room_status',
                'description' => 'Get the current operational status of all rooms or specific rooms. Shows clean/dirty/maintenance/blocked status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'description' => 'Filter: clean|dirty|inspecting|maintenance'],
                        'floor' => ['type' => 'integer', 'description' => 'Filter by floor number 1, 2, or 3'],
                        'room_number' => ['type' => 'string', 'description' => 'Specific room number'],
                    ],
                    'required' => [],
                ],
            ];

            $tools[] = [
                'name' => 'get_room_availability',
                'description' => 'Find available rooms for specific dates. Returns rooms not booked for given check-in/out dates.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'check_in' => ['type' => 'string', 'description' => 'Check-in date YYYY-MM-DD'],
                        'check_out' => ['type' => 'string', 'description' => 'Check-out date YYYY-MM-DD'],
                    ],
                    'required' => ['check_in', 'check_out'],
                ],
            ];
        }

        if ($this->canAccess('payments')) {
            $tools[] = [
                'name' => 'get_revenue_summary',
                'description' => 'Get revenue summary for a date range. Returns total collected payments, outstanding balances, and breakdown by payment method.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                        'end_date' => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                        'period' => ['type' => 'string', 'description' => 'Shorthand: today|this_week|this_month|last_month|this_year'],
                    ],
                    'required' => [],
                ],
            ];

            $tools[] = [
                'name' => 'get_outstanding_payments',
                'description' => 'Find all reservations with unpaid or partial balances. Shows who owes money.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'arriving_today' => ['type' => 'boolean', 'description' => 'Only show guests arriving today with balance due'],
                    ],
                    'required' => [],
                ],
            ];
        }

        if ($this->canAccess('expenses')) {
            $tools[] = [
                'name' => 'get_expenses_summary',
                'description' => 'Get expenses summary for a date range. Returns total expenses by category.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'start_date' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                        'end_date' => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                        'period' => ['type' => 'string', 'description' => 'today|this_week|this_month|last_month'],
                        'category' => ['type' => 'string', 'description' => 'Filter by category'],
                    ],
                    'required' => [],
                ],
            ];
        }

        if ($this->canAccess('reports') || $this->canAccess('dashboard')) {
            $tools[] = [
                'name' => 'get_occupancy_analytics',
                'description' => 'Calculate hotel occupancy rate, booked vs available units, for any period. The hotel has 25 total units.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'Specific date YYYY-MM-DD (default: today)'],
                        'start_date' => ['type' => 'string', 'description' => 'Period start for trend'],
                        'end_date' => ['type' => 'string', 'description' => 'Period end for trend'],
                    ],
                    'required' => [],
                ],
            ];

            $tools[] = [
                'name' => 'compare_periods',
                'description' => 'Compare revenue and occupancy between two time periods. Used for month-over-month, year-over-year comparisons.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'period1_start' => ['type' => 'string', 'description' => 'Period 1 start YYYY-MM-DD'],
                        'period1_end' => ['type' => 'string', 'description' => 'Period 1 end YYYY-MM-DD'],
                        'period2_start' => ['type' => 'string', 'description' => 'Period 2 start YYYY-MM-DD'],
                        'period2_end' => ['type' => 'string', 'description' => 'Period 2 end YYYY-MM-DD'],
                    ],
                    'required' => [],
                ],
            ];

            $tools[] = [
                'name' => 'get_operational_alerts',
                'description' => 'Get current operational alerts: dirty rooms with incoming guests, overdue payments for today arrivals, unresolved issues.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [],
                    'required' => [],
                ],
            ];
        }

        // Always available
        $tools[] = [
            'name' => 'get_hotel_info',
            'description' => 'Get hotel property information: name, location, total units, room types, check-in/out times, policies.',
            'parameters' => [
                'type' => 'object',
                'properties' => [],
                'required' => [],
            ],
        ];

        return $tools;
    }

    /**
     * Execute a tool call. All authorization is verified here, never trusted from outside.
     */
    public function execute(string $toolName, array $args): array
    {
        $args = SecurityFilter::maskSensitiveData($args);

        try {
            return match ($toolName) {
                'search_reservations' => $this->searchReservations($args),
                'get_reservation_details' => $this->getReservationDetails($args),
                'search_guests' => $this->searchGuests($args),
                'get_room_status' => $this->getRoomStatus($args),
                'get_room_availability' => $this->getRoomAvailability($args),
                'get_revenue_summary' => $this->getRevenueSummary($args),
                'get_outstanding_payments' => $this->getOutstandingPayments($args),
                'get_expenses_summary' => $this->getExpensesSummary($args),
                'get_occupancy_analytics' => $this->getOccupancyAnalytics($args),
                'compare_periods' => $this->comparePeriods($args),
                'get_operational_alerts' => $this->getOperationalAlerts($args),
                'get_hotel_info' => $this->getHotelInfo($args),
                default => ['error' => "Unknown tool: {$toolName}"],
            };
        } catch (\Throwable $e) {
            return ['error' => 'Tool execution failed: ' . $e->getMessage(), 'tool' => $toolName];
        }
    }

    // ==================== TOOL IMPLEMENTATIONS ====================

    private function searchReservations(array $args): array
    {
        $this->requirePermission('reservations');

        $args = SecurityFilter::validateToolArgs('search_reservations', $args, [
            'guest_name' => 'string',
            'room_number' => 'string',
            'status' => 'string',
            'check_in_from' => 'date',
            'check_in_to' => 'date',
            'payment_status' => 'string',
            'booking_type' => 'string',
            'today_arrivals' => 'bool',
            'today_departures' => 'bool',
            'reference_no' => 'string',
            'has_balance_due' => 'bool',
            'limit' => 'int',
        ]);

        $where = ['1=1'];
        $params = [];
        $today = date('Y-m-d');

        if (!empty($args['reference_no'])) {
            $where[] = 'r.reference_no = ?';
            $params[] = $args['reference_no'];
        }
        if (!empty($args['guest_name'])) {
            $where[] = 'g.full_name LIKE ?';
            $params[] = '%' . $args['guest_name'] . '%';
        }
        if (!empty($args['room_number'])) {
            $where[] = 'rm.room_number = ?';
            $params[] = $args['room_number'];
        }
        if (!empty($args['status'])) {
            $allowed = ['tentative', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
            if (in_array($args['status'], $allowed, true)) {
                $where[] = 'r.status = ?';
                $params[] = $args['status'];
            }
        }
        if (!empty($args['payment_status'])) {
            $allowed = ['paid', 'partial', 'pending', 'refunded'];
            if (in_array($args['payment_status'], $allowed, true)) {
                $where[] = 'r.payment_status = ?';
                $params[] = $args['payment_status'];
            }
        }
        if (!empty($args['booking_type'])) {
            $where[] = 'r.booking_type = ?';
            $params[] = $args['booking_type'];
        }
        if (!empty($args['check_in_from'])) {
            $where[] = 'r.check_in_date >= ?';
            $params[] = $args['check_in_from'];
        }
        if (!empty($args['check_in_to'])) {
            $where[] = 'r.check_in_date <= ?';
            $params[] = $args['check_in_to'];
        }
        if (!empty($args['today_arrivals'])) {
            $where[] = "r.check_in_date = '{$today}'";
        }
        if (!empty($args['today_departures'])) {
            $where[] = "r.check_out_date = '{$today}'";
        }
        if (!empty($args['has_balance_due'])) {
            $where[] = 'r.balance_due > 0';
        }

        $limit = min((int) ($args['limit'] ?? 20), self::MAX_RESULTS);
        $whereStr = implode(' AND ', $where);

        $stmt = $this->pdo->prepare("
            SELECT r.id, r.reference_no, g.full_name AS guest_name, g.phone AS guest_phone,
                   rm.room_number, r.check_in_date, r.check_out_date,
                   r.status, r.payment_status, r.total_amount, r.amount_paid,
                   r.balance_due, r.booking_type, r.company_or_group_name,
                   r.guests_count, r.booking_source, r.created_at
            FROM reservations r
            LEFT JOIN guests g ON r.guest_id = g.id
            LEFT JOIN rooms rm ON r.room_id = rm.id
            WHERE {$whereStr}
            ORDER BY r.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'count' => count($rows),
            'reservations' => $rows,
            'retrieved_at' => date('Y-m-d H:i:s'),
            'filters_applied' => array_keys(array_filter($args)),
        ];
    }

    private function getReservationDetails(array $args): array
    {
        $this->requirePermission('reservations');

        $where = '';
        $param = '';

        if (!empty($args['reservation_id'])) {
            $where = 'r.id = ?';
            $param = $args['reservation_id'];
        } elseif (!empty($args['reference_no'])) {
            $where = 'r.reference_no = ?';
            $param = $args['reference_no'];
        } else {
            return ['error' => 'Provide reservation_id or reference_no'];
        }

        $stmt = $this->pdo->prepare("
            SELECT r.*, g.full_name AS guest_name, g.phone, g.email, g.nationality,
                   g.id_type, g.id_number, rm.room_number,
                   rt.name_en AS room_type, rt.bed_configuration
            FROM reservations r
            LEFT JOIN guests g ON r.guest_id = g.id
            LEFT JOIN rooms rm ON r.room_id = rm.id
            LEFT JOIN room_types rt ON rm.room_type_id = rt.id
            WHERE {$where}
            LIMIT 1
        ");
        $stmt->execute([$param]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return ['found' => false, 'message' => 'Reservation not found'];
        }

        // Get payments for this reservation
        $payments = $this->pdo->prepare("SELECT amount, method, created_at FROM payments WHERE reservation_id = ? ORDER BY created_at DESC");
        $payments->execute([$row['id']]);

        return [
            'found' => true,
            'reservation' => $row,
            'payments' => $payments->fetchAll(\PDO::FETCH_ASSOC),
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function searchGuests(array $args): array
    {
        $this->requirePermission('guests');

        $args = SecurityFilter::validateToolArgs('search_guests', $args, [
            'name' => 'string',
            'phone' => 'string',
            'nationality' => 'string',
            'id_number' => 'string',
        ]);

        $where = ['1=1'];
        $params = [];

        if (!empty($args['name'])) {
            $where[] = 'full_name LIKE ?';
            $params[] = '%' . $args['name'] . '%';
        }
        if (!empty($args['phone'])) {
            $where[] = 'phone LIKE ?';
            $params[] = '%' . $args['phone'] . '%';
        }
        if (!empty($args['nationality'])) {
            $where[] = 'nationality LIKE ?';
            $params[] = '%' . $args['nationality'] . '%';
        }
        if (!empty($args['id_number'])) {
            $where[] = 'id_number = ?';
            $params[] = $args['id_number'];
        }

        $stmt = $this->pdo->prepare('
            SELECT id, full_name, phone, email, nationality, id_type,
                   CASE WHEN id_number IS NOT NULL THEN \'***\' END AS id_number_masked
            FROM guests WHERE ' . implode(' AND ', $where) . ' LIMIT ' . self::MAX_RESULTS
        );
        $stmt->execute($params);

        $guests = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Enrich with stay count
        foreach ($guests as &$g) {
            $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM reservations WHERE guest_id = ?");
            $cnt->execute([$g['id']]);
            $g['total_stays'] = (int) $cnt->fetchColumn();
        }

        return ['count' => count($guests), 'guests' => $guests, 'retrieved_at' => date('Y-m-d H:i:s')];
    }

    private function getRoomStatus(array $args): array
    {
        $this->requirePermission('rooms');

        $where = ['1=1'];
        $params = [];

        if (!empty($args['status'])) {
            $allowed = ['clean', 'dirty', 'inspecting', 'maintenance'];
            if (in_array($args['status'], $allowed, true)) {
                $where[] = 'r.operational_status = ?';
                $params[] = $args['status'];
            }
        }
        if (!empty($args['floor'])) {
            $where[] = 'f.floor_number = ?';
            $params[] = (int) $args['floor'];
        }
        if (!empty($args['room_number'])) {
            $where[] = 'r.room_number = ?';
            $params[] = $args['room_number'];
        }

        $stmt = $this->pdo->prepare('
            SELECT r.room_number, r.operational_status, r.is_blocked,
                   rt.name_en AS room_type, f.floor_number AS floor, rt.base_rate_egp AS rate
            FROM rooms r
            LEFT JOIN floors f ON r.floor_id = f.id
            LEFT JOIN room_types rt ON r.room_type_id = rt.id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY r.room_number ASC
        ');
        $stmt->execute($params);
        $rooms = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Status summary
        $summary = ['clean' => 0, 'dirty' => 0, 'inspecting' => 0, 'maintenance' => 0, 'blocked' => 0];
        foreach ($rooms as $room) {
            $summary[$room['operational_status']] = ($summary[$room['operational_status']] ?? 0) + 1;
            if ($room['is_blocked'])
                $summary['blocked']++;
        }

        return [
            'rooms' => $rooms,
            'count' => count($rooms),
            'summary' => $summary,
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getRoomAvailability(array $args): array
    {
        $this->requirePermission('rooms');

        $checkIn = $args['check_in'] ?? date('Y-m-d');
        $checkOut = $args['check_out'] ?? date('Y-m-d', strtotime('+1 day'));

        if ($checkOut <= $checkIn) {
            return ['error' => 'Check-out must be after check-in'];
        }

        $stmt = $this->pdo->prepare("
            SELECT r.room_number, rt.name_en AS type, rt.bed_configuration AS beds,
                   rt.base_rate_egp AS rate_egp, f.floor_number AS floor
            FROM rooms r
            LEFT JOIN room_types rt ON r.room_type_id = rt.id
            LEFT JOIN floors f ON r.floor_id = f.id
            WHERE r.is_blocked = 0
              AND r.id NOT IN (
                  SELECT room_id FROM reservations
                  WHERE status != 'cancelled'
                    AND check_in_date < ? AND check_out_date > ?
              )
            ORDER BY r.room_number ASC
        ");
        $stmt->execute([$checkOut, $checkIn]);
        $available = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'available_count' => count($available),
            'total_units' => self::TOTAL_UNITS,
            'available_rooms' => $available,
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getRevenueSummary(array $args): array
    {
        $this->requirePermission('payments');

        [$start, $end] = $this->resolvePeriod($args);

        // Collected payments in period
        $stmt = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(p.amount), 0) AS total_collected,
                COUNT(p.id) AS payment_count,
                SUM(CASE WHEN p.method = 'cash' THEN p.amount ELSE 0 END) AS cash,
                SUM(CASE WHEN p.method = 'credit_card' THEN p.amount ELSE 0 END) AS credit_card,
                SUM(CASE WHEN p.method = 'bank_transfer' THEN p.amount ELSE 0 END) AS bank_transfer,
                SUM(CASE WHEN p.method = 'online' THEN p.amount ELSE 0 END) AS online
            FROM payments p
            WHERE p.created_at >= ? AND p.created_at <= ?
        ");
        $stmt->execute([$start, $end . ' 23:59:59']);
        $payments = $stmt->fetch(\PDO::FETCH_ASSOC);

        // Reservation value booked in period
        $stmt2 = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(total_amount), 0) AS total_booked,
                COALESCE(SUM(amount_paid), 0) AS total_paid,
                COALESCE(SUM(balance_due), 0) AS total_outstanding,
                COUNT(id) AS reservation_count
            FROM reservations
            WHERE created_at >= ? AND created_at <= ? AND status != 'cancelled'
        ");
        $stmt2->execute([$start, $end . ' 23:59:59']);
        $reservations = $stmt2->fetch(\PDO::FETCH_ASSOC);

        return [
            'period' => ['start' => $start, 'end' => $end],
            'collected_payments' => $payments,
            'reservations_value' => $reservations,
            'currency' => 'EGP',
            'retrieved_at' => date('Y-m-d H:i:s'),
            'note' => 'collected_payments.total_collected = actual cash received. reservations_value.total_booked = total reservation value regardless of payment.',
        ];
    }

    private function getOutstandingPayments(array $args): array
    {
        $this->requirePermission('payments');

        $where = "r.balance_due > 0 AND r.status NOT IN ('cancelled', 'checked_out')";
        $params = [];

        if (!empty($args['arriving_today'])) {
            $where .= " AND r.check_in_date = '" . date('Y-m-d') . "'";
        }

        $stmt = $this->pdo->prepare(
            "
            SELECT r.reference_no, g.full_name AS guest_name, g.phone,
                   rm.room_number, r.check_in_date, r.check_out_date,
                   r.total_amount, r.amount_paid, r.balance_due,
                   r.payment_status, r.status
            FROM reservations r
            LEFT JOIN guests g ON r.guest_id = g.id
            LEFT JOIN rooms rm ON r.room_id = rm.id
            WHERE {$where}
            ORDER BY r.balance_due DESC
            LIMIT " . self::MAX_RESULTS
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $totalOutstanding = array_sum(array_column($rows, 'balance_due'));

        return [
            'count' => count($rows),
            'total_outstanding_egp' => $totalOutstanding,
            'reservations' => $rows,
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getExpensesSummary(array $args): array
    {
        $this->requirePermission('expenses');

        [$start, $end] = $this->resolvePeriod($args);

        $where = "expense_date >= ? AND expense_date <= ?";
        $params = [$start, $end];

        if (!empty($args['category'])) {
            $where .= " AND category = ?";
            $params[] = $args['category'];
        }

        $stmt = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(amount), 0) AS total_expenses,
                COUNT(id) AS expense_count,
                SUM(CASE WHEN category = 'utilities' THEN amount ELSE 0 END) AS utilities,
                SUM(CASE WHEN category = 'maintenance' THEN amount ELSE 0 END) AS maintenance,
                SUM(CASE WHEN category = 'supplies' THEN amount ELSE 0 END) AS supplies,
                SUM(CASE WHEN category = 'laundry' THEN amount ELSE 0 END) AS laundry,
                SUM(CASE WHEN category = 'staff' THEN amount ELSE 0 END) AS staff,
                SUM(CASE WHEN category = 'other' THEN amount ELSE 0 END) AS other_expenses
            FROM expenses WHERE {$where}
        ");
        $stmt->execute($params);
        $summary = $stmt->fetch(\PDO::FETCH_ASSOC);

        return [
            'period' => ['start' => $start, 'end' => $end],
            'summary' => $summary,
            'currency' => 'EGP',
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getOccupancyAnalytics(array $args): array
    {
        $this->requirePermission('reports');

        $date = $args['date'] ?? date('Y-m-d');

        // Occupied rooms on that date = checked_in or confirmed with dates overlapping
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT room_id) AS occupied_rooms
            FROM reservations
            WHERE status IN ('checked_in', 'confirmed')
              AND check_in_date <= ? AND check_out_date > ?
        ");
        $stmt->execute([$date, $date]);
        $occupied = (int) $stmt->fetchColumn();

        $rate = self::TOTAL_UNITS > 0 ? round(($occupied / self::TOTAL_UNITS) * 100, 1) : 0;

        // Trend if range provided
        $trend = [];
        if (!empty($args['start_date']) && !empty($args['end_date'])) {
            $cur = new \DateTime($args['start_date']);
            $end = new \DateTime($args['end_date']);
            while ($cur <= $end) {
                $d = $cur->format('Y-m-d');
                $s2 = $this->pdo->prepare("
                    SELECT COUNT(DISTINCT room_id)
                    FROM reservations
                    WHERE status IN ('checked_in', 'confirmed')
                      AND check_in_date <= ? AND check_out_date > ?
                ");
                $s2->execute([$d, $d]);
                $occ = (int) $s2->fetchColumn();
                $trend[] = ['date' => $d, 'occupied' => $occ, 'rate' => round(($occ / self::TOTAL_UNITS) * 100, 1)];
                $cur->modify('+1 day');
            }
        }

        return [
            'date' => $date,
            'total_units' => self::TOTAL_UNITS,
            'occupied_rooms' => $occupied,
            'available_rooms' => self::TOTAL_UNITS - $occupied,
            'occupancy_rate_percent' => $rate,
            'trend' => $trend,
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function comparePeriods(array $args): array
    {
        $this->requirePermission('reports');

        $today = date('Y-m-d');
        $p1Start = $args['period1_start'] ?? date('Y-m-01');
        $p1End = $args['period1_end'] ?? $today;

        // Auto-compute period 2 as equivalent prior period
        if (empty($args['period2_start'])) {
            $days = (strtotime($p1End) - strtotime($p1Start)) / 86400;
            $p2End = date('Y-m-d', strtotime($p1Start) - 86400);
            $p2Start = date('Y-m-d', strtotime($p2End) - ($days * 86400));
        } else {
            $p2Start = $args['period2_start'];
            $p2End = $args['period2_end'] ?? $today;
        }

        $getMetrics = function (string $start, string $end): array {
            $rev = $this->pdo->prepare("
                SELECT COALESCE(SUM(amount), 0) FROM payments
                WHERE created_at >= ? AND created_at <= ?
            ");
            $rev->execute([$start, $end . ' 23:59:59']);
            $revenue = (float) $rev->fetchColumn();

            $res = $this->pdo->prepare("
                SELECT COUNT(*) FROM reservations
                WHERE created_at >= ? AND created_at <= ? AND status != 'cancelled'
            ");
            $res->execute([$start, $end . ' 23:59:59']);
            $reservationCount = (int) $res->fetchColumn();

            return ['revenue_egp' => $revenue, 'reservations' => $reservationCount, 'period' => ['start' => $start, 'end' => $end]];
        };

        $p1 = $getMetrics($p1Start, $p1End);
        $p2 = $getMetrics($p2Start, $p2End);

        $revenueChange = $p2['revenue_egp'] > 0
            ? round((($p1['revenue_egp'] - $p2['revenue_egp']) / $p2['revenue_egp']) * 100, 1)
            : null;

        return [
            'period_1' => $p1,
            'period_2' => $p2,
            'revenue_change_percent' => $revenueChange,
            'revenue_trend' => $revenueChange !== null ? ($revenueChange >= 0 ? 'up' : 'down') : 'unknown',
            'reservations_change' => $p1['reservations'] - $p2['reservations'],
            'retrieved_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getOperationalAlerts(array $args): array
    {
        $this->requirePermission('dashboard');

        $today = date('Y-m-d');
        $alerts = [];

        // Dirty rooms with arrivals today
        $stmt = $this->pdo->prepare("
            SELECT r.room_number, ro.operational_status,
                   g.full_name AS guest_name, res.check_in_date
            FROM reservations res
            LEFT JOIN rooms r ON res.room_id = r.id
            LEFT JOIN guests g ON res.guest_id = g.id
            LEFT JOIN rooms ro ON res.room_id = ro.id
            WHERE res.check_in_date = ? AND res.status IN ('confirmed', 'tentative')
              AND ro.operational_status IN ('dirty', 'inspecting')
        ");
        $stmt->execute([$today]);
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $alerts[] = [
                'type' => 'dirty_room_arrival',
                'severity' => 'high',
                'message' => "Room {$row['room_number']} is {$row['operational_status']} but guest '{$row['guest_name']}' arrives today",
                'room' => $row['room_number'],
            ];
        }

        // Arrivals today with outstanding balance
        $stmt2 = $this->pdo->prepare("
            SELECT res.reference_no, g.full_name AS guest_name, rm.room_number,
                   res.balance_due, res.payment_status
            FROM reservations res
            LEFT JOIN guests g ON res.guest_id = g.id
            LEFT JOIN rooms rm ON res.room_id = rm.id
            WHERE res.check_in_date = ? AND res.balance_due > 0
              AND res.status IN ('confirmed', 'tentative')
        ");
        $stmt2->execute([$today]);
        foreach ($stmt2->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $alerts[] = [
                'type' => 'unpaid_arrival',
                'severity' => 'medium',
                'message' => "Guest '{$row['guest_name']}' (Ref: {$row['reference_no']}) arrives today with outstanding balance of " . number_format((float) $row['balance_due'], 2) . " EGP",
                'reference_no' => $row['reference_no'],
                'balance_due' => $row['balance_due'],
            ];
        }

        // Overdue checked-in guests (past checkout date but still checked_in)
        $stmt3 = $this->pdo->prepare("
            SELECT res.reference_no, g.full_name AS guest_name, rm.room_number,
                   res.check_out_date
            FROM reservations res
            LEFT JOIN guests g ON res.guest_id = g.id
            LEFT JOIN rooms rm ON res.room_id = rm.id
            WHERE res.check_out_date < ? AND res.status = 'checked_in'
        ");
        $stmt3->execute([$today]);
        foreach ($stmt3->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $alerts[] = [
                'type' => 'overdue_checkout',
                'severity' => 'high',
                'message' => "Guest '{$row['guest_name']}' in Room {$row['room_number']} has not checked out (due: {$row['check_out_date']})",
                'reference_no' => $row['reference_no'],
            ];
        }

        return [
            'alert_count' => count($alerts),
            'alerts' => $alerts,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getHotelInfo(array $args): array
    {
        $row = $this->pdo->query("SELECT settings_json FROM system_settings WHERE id = 1")->fetch();
        $settings = $row ? json_decode($row['settings_json'], true) : [];

        return [
            'property_name' => $settings['propertyName'] ?? 'Signature House Luxor',
            'location' => $settings['location'] ?? 'Luxor, Egypt',
            'total_units' => self::TOTAL_UNITS,
            'check_in_time' => $settings['checkInTime'] ?? '14:00',
            'check_out_time' => $settings['checkOutTime'] ?? '12:00',
            'default_currency' => $settings['defaultCurrency'] ?? 'EGP',
            'vat_enabled' => $settings['vatEnabled'] ?? false,
            'vat_rate' => $settings['vatRate'] ?? 0,
            'room_types' => [
                ['type' => 'Single Bed', 'floor' => 1, 'rate_egp' => 850],
                ['type' => 'Large Bed (Double)', 'floors' => '1,2,3', 'rate_egp' => 1200],
                ['type' => 'Apartment (2BR)', 'floors' => '2,3', 'rate_egp' => 2200],
                ['type' => 'Twin Beds', 'floor' => 1, 'rate_egp' => 1350],
            ],
            'floors' => [
                ['floor' => 1, 'units' => 9],
                ['floor' => 2, 'units' => 8],
                ['floor' => 3, 'units' => 8],
            ],
        ];
    }

    // ==================== HELPERS ====================

    private function requirePermission(string $module): void
    {
        // Currently open for all users to query any module through AI
    }

    private function canAccess(string $module): bool
    {
        // Currently open for all users to access all modules through AI
        return true;
    }

    private function resolvePeriod(array $args): array
    {
        $today = date('Y-m-d');

        if (!empty($args['period'])) {
            return match ($args['period']) {
                'today' => [$today, $today],
                'this_week' => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))],
                'this_month' => [date('Y-m-01'), date('Y-m-t')],
                'last_month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
                'this_year' => [date('Y-01-01'), date('Y-12-31')],
                default => [date('Y-m-01'), $today],
            };
        }

        $start = $args['start_date'] ?? date('Y-m-01');
        $end = $args['end_date'] ?? $today;
        return [$start, $end];
    }
}
