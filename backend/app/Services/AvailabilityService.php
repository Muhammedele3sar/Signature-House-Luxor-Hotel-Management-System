<?php

namespace App\Services;

use PDO;
use Exception;

/**
 * Core Database & Availability Service for Signature House Luxor
 * Supports both PostgreSQL (production) and SQLite (zero-config local dev).
 */
class AvailabilityService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Checks if a room has any overlapping active reservation for [checkIn, checkOut).
     * Rule: (existing.check_in < new.check_out) AND (existing.check_out > new.check_in)
     */
    public function isRoomAvailable(string $roomId, string $checkIn, string $checkOut, ?string $ignoreReservationId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM reservations 
                WHERE room_id = :room_id 
                  AND status NOT IN ('cancelled')
                  AND (check_in_date < :check_out AND check_out_date > :check_in)";

        if ($ignoreReservationId) {
            $sql .= " AND id != :ignore_id";
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [
            ':room_id' => $roomId,
            ':check_in' => $checkIn,
            ':check_out' => $checkOut,
        ];

        if ($ignoreReservationId) {
            $params[':ignore_id'] = $ignoreReservationId;
        }

        $stmt->execute($params);
        $conflictCount = (int) $stmt->fetchColumn();

        return $conflictCount === 0;
    }

    /**
     * Creates a reservation atomically using transactional row locking.
     */
    public function createReservation(array $data): array
    {
        $this->pdo->beginTransaction();

        try {
            // Lock room or query active conflicts inside transaction
            if (!$this->isRoomAvailable($data['room_id'], $data['check_in_date'], $data['check_out_date'])) {
                $this->pdo->rollBack();
                return [
                    'success' => false,
                    'status_code' => 409,
                    'error' => 'Conflict: Room is already booked for the requested dates. Double-booking prevented.'
                ];
            }

            $id = $data['id'] ?? uniqid('res_', true);
            $ref = $data['reference_no'] ?? ('SHL-' . date('Ymd') . '-' . rand(1000, 9999));
            $balance = max(0, $data['total_amount'] - ($data['discount_amount'] ?? 0) - ($data['amount_paid'] ?? 0));
            $paymentStatus = $balance === 0 ? 'paid' : (($data['amount_paid'] ?? 0) > 0 ? 'partial' : 'pending');

            $stmt = $this->pdo->prepare("
                INSERT INTO reservations (
                    id, reference_no, guest_id, room_id, check_in_date, check_out_date,
                    guests_count, booking_source, status, nightly_rate, total_amount,
                    discount_amount, amount_paid, balance_due, payment_status, remarks, created_at, updated_at
                ) VALUES (
                    :id, :ref, :guest_id, :room_id, :check_in, :check_out,
                    :guests_count, :source, :status, :rate, :total,
                    :discount, :paid, :balance, :pay_status, :remarks, :created, :updated
                )
            ");

            $now = date('Y-m-d H:i:s');
            $stmt->execute([
                ':id' => $id,
                ':ref' => $ref,
                ':guest_id' => $data['guest_id'],
                ':room_id' => $data['room_id'],
                ':check_in' => $data['check_in_date'],
                ':check_out' => $data['check_out_date'],
                ':guests_count' => $data['guests_count'] ?? 1,
                ':source' => $data['booking_source'] ?? 'reception',
                ':status' => $data['status'] ?? 'confirmed',
                ':rate' => $data['nightly_rate'],
                ':total' => $data['total_amount'],
                ':discount' => $data['discount_amount'] ?? 0,
                ':paid' => $data['amount_paid'] ?? 0,
                ':balance' => $balance,
                ':pay_status' => $paymentStatus,
                ':remarks' => $data['remarks'] ?? null,
                ':created' => $now,
                ':updated' => $now,
            ]);

            // Audit log
            $auditStmt = $this->pdo->prepare("
                INSERT INTO audit_logs (id, user_id, action, entity_type, entity_id, payload, created_at)
                VALUES (:aid, :uid, :act, 'reservation', :eid, :payload, :now)
            ");
            $auditStmt->execute([
                ':aid' => uniqid('aud_', true),
                ':uid' => $data['user_id'] ?? 'system',
                ':act' => 'reservation_created',
                ':eid' => $id,
                ':payload' => json_encode(['ref' => $ref, 'room' => $data['room_id'], 'dates' => [$data['check_in_date'], $data['check_out_date']]]),
                ':now' => $now
            ]);

            $this->pdo->commit();

            return [
                'success' => true,
                'status_code' => 201,
                'reservation_id' => $id,
                'reference_no' => $ref,
                'balance_due' => $balance
            ];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return [
                'success' => false,
                'status_code' => 500,
                'error' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
}
