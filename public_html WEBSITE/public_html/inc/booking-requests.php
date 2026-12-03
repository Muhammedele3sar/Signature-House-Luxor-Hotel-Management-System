<?php

declare(strict_types=1);

/** Validation and persistence shared by the two public apartment booking forms. */
function public_booking_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

function public_booking_validate_stay(
    array $apartment,
    string $checkIn,
    string $checkOut,
    int $adults,
    int $children,
    int $infants
): ?string {
    if (!public_booking_date($checkIn) || !public_booking_date($checkOut)) {
        return 'Please select valid check-in and check-out dates.';
    }

    if ($checkIn < date('Y-m-d') || $checkOut <= $checkIn) {
        return 'Check-out must be after check-in, and check-in cannot be in the past.';
    }

    if ($adults < 1 || $children < 0 || $infants < 0) {
        return 'Please enter a valid number of guests.';
    }

    $maxAdults = (int) ($apartment['max_adults'] ?? 0);
    $maxChildren = (int) ($apartment['max_children'] ?? 0);
    $maxInfants = (int) ($apartment['max_infants'] ?? 0);

    if (($maxAdults > 0 && $adults > $maxAdults)
        || $children > $maxChildren
        || $infants > $maxInfants) {
        return 'The number of guests exceeds this apartment’s capacity.';
    }

    return null;
}

function public_booking_is_unavailable(PDO $pdo, int $apartmentId, string $checkIn, string $checkOut): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM bookings
         WHERE apartment_id = :apartment_id
           AND status = 'confirmed'
           AND check_in < :check_out
           AND check_out > :check_in
         LIMIT 1"
    );
    $stmt->execute([
        'apartment_id' => $apartmentId,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
    ]);

    return (bool) $stmt->fetchColumn();
}

function public_booking_create(PDO $pdo, array $apartment, array $data): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO bookings (
            apartment_id,
            customer_name,
            customer_phone,
            customer_email,
            customer_whatsapp,
            check_in,
            check_out,
            adults,
            children,
            infants,
            total_amount,
            notes,
            status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', NOW())"
    );

    $total = calculate_booking_total(
        $apartment,
        $data['check_in'],
        $data['check_out'],
        (int) $data['adults'],
        (int) $data['children'],
        (int) $data['infants']
    );

    $stmt->execute([
        (int) $apartment['id'],
        $data['customer_name'],
        $data['customer_phone'],
        $data['customer_email'] ?? null,
        $data['customer_whatsapp'] ?? null,
        $data['check_in'],
        $data['check_out'],
        (int) $data['adults'],
        (int) $data['children'],
        (int) $data['infants'],
        $total,
        $data['notes'] ?? '',
    ]);

    return (int) $pdo->lastInsertId();
}
