<?php

declare(strict_types=1);

/**
 * Migration & Seeder for Signature House Luxor Database
 * Target: PostgreSQL (Compatible with SQLite for test runner).
 */

function runMigration(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $autoId = $driver === 'pgsql'
        ? 'UUID PRIMARY KEY'
        : ($driver === 'mysql' ? 'VARCHAR(64) PRIMARY KEY' : 'TEXT PRIMARY KEY');
    $strKey = $driver === 'mysql' ? 'VARCHAR(191)' : 'TEXT';
    $tableOpts = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS floors (
            id {$autoId},
            floor_number INTEGER UNIQUE,
            name_en TEXT,
            name_ar TEXT
        );

        CREATE TABLE IF NOT EXISTS room_types (
            id {$autoId},
            name_en TEXT,
            name_ar TEXT,
            bed_configuration TEXT,
            base_rate_egp REAL
        );

        CREATE TABLE IF NOT EXISTS rooms (
            id {$autoId},
            room_number {$strKey} UNIQUE,
            floor_id TEXT,
            room_type_id TEXT,
            operational_status TEXT DEFAULT 'clean',
            is_blocked INTEGER DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS guests (
            id {$autoId},
            full_name TEXT,
            phone TEXT,
            email TEXT,
            nationality TEXT,
            id_type TEXT,
            id_number TEXT
        );

        CREATE TABLE IF NOT EXISTS reservations (
            id {$autoId},
            reference_no {$strKey} UNIQUE,
            guest_id TEXT,
            room_id TEXT,
            check_in_date TEXT,
            check_out_date TEXT,
            guests_count INTEGER,
            booking_type TEXT DEFAULT 'individual',
            company_or_group_name TEXT,
            booking_source TEXT,
            status TEXT,
            nightly_rate REAL,
            total_amount REAL,
            discount_amount REAL DEFAULT 0,
            amount_paid REAL DEFAULT 0,
            balance_due REAL DEFAULT 0,
            payment_status TEXT,
            remarks TEXT,
            created_at TEXT,
            updated_at TEXT
        );

        CREATE TABLE IF NOT EXISTS payments (
            id {$autoId},
            reservation_id TEXT,
            amount REAL,
            currency TEXT DEFAULT 'EGP',
            method TEXT,
            recorded_by TEXT,
            created_at TEXT
        );

        CREATE TABLE IF NOT EXISTS expenses (
            id {$autoId},
            title TEXT,
            category TEXT,
            amount REAL,
            currency TEXT DEFAULT 'EGP',
            expense_date TEXT,
            receipt_ref TEXT,
            recorded_by TEXT
        );

        CREATE TABLE IF NOT EXISTS audit_logs (
            id {$autoId},
            user_id TEXT,
            action TEXT,
            entity_type TEXT,
            entity_id TEXT,
            payload TEXT,
            created_at TEXT
        );

        CREATE TABLE IF NOT EXISTS users (
            id {$autoId},
            name TEXT,
            email {$strKey} UNIQUE,
            password TEXT,
            role TEXT,
            permissions TEXT,
            is_active INTEGER DEFAULT 1,
            last_login TEXT
        );

        CREATE TABLE IF NOT EXISTS system_settings (
            id INTEGER PRIMARY KEY,
            settings_json TEXT
        );

        CREATE TABLE IF NOT EXISTS ai_conversations (
            id {$autoId},
            user_id TEXT NOT NULL,
            title TEXT,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        ){$tableOpts};

        CREATE TABLE IF NOT EXISTS ai_messages (
            id {$autoId},
            conversation_id TEXT NOT NULL,
            role TEXT NOT NULL,
            content TEXT NOT NULL,
            tool_calls_json TEXT,
            created_at TEXT NOT NULL
        ){$tableOpts};

        CREATE TABLE IF NOT EXISTS ai_audit_logs (
            id {$autoId},
            user_id TEXT,
            action TEXT,
            context_json TEXT,
            created_at TEXT
        ){$tableOpts};

        CREATE TABLE IF NOT EXISTS website_pages (
            id {$autoId},
            slug {$strKey} UNIQUE,
            title_en TEXT,
            title_ar TEXT,
            content_en TEXT,
            content_ar TEXT,
            template TEXT DEFAULT 'standard',
            seo_title TEXT,
            seo_description TEXT,
            seo_keywords TEXT,
            status TEXT DEFAULT 'published',
            sort_order INTEGER DEFAULT 0,
            updated_at TEXT
        );

        CREATE TABLE IF NOT EXISTS website_sections (
            id {$autoId},
            page_slug TEXT,
            section_key TEXT,
            section_type TEXT,
            title_en TEXT,
            title_ar TEXT,
            content_json TEXT,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            updated_at TEXT
        );

        CREATE TABLE IF NOT EXISTS website_accommodations (
            id {$autoId},
            slug {$strKey} UNIQUE,
            room_type_id TEXT,
            title_en TEXT,
            title_ar TEXT,
            short_description_en TEXT,
            short_description_ar TEXT,
            description_en TEXT,
            description_ar TEXT,
            size_text TEXT,
            max_adults INTEGER DEFAULT 2,
            max_children INTEGER DEFAULT 1,
            max_infants INTEGER DEFAULT 1,
            price_per_night REAL DEFAULT 0,
            main_image TEXT,
            gallery_json TEXT,
            services_json TEXT,
            is_active INTEGER DEFAULT 1,
            sort_order INTEGER DEFAULT 0,
            updated_at TEXT
        );

        CREATE TABLE IF NOT EXISTS website_media (
            id {$autoId},
            filename TEXT,
            file_path TEXT,
            mime_type TEXT,
            file_size INTEGER,
            alt_en TEXT,
            alt_ar TEXT,
            uploaded_by TEXT,
            created_at TEXT
        );

        CREATE TABLE IF NOT EXISTS website_services (
            id {$autoId},
            title_en TEXT,
            title_ar TEXT,
            description_en TEXT,
            description_ar TEXT,
            icon TEXT,
            is_highlighted INTEGER DEFAULT 0,
            sort_order INTEGER DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS website_settings (
            `key` {$strKey} PRIMARY KEY,
            `value` TEXT
        ){$tableOpts};
    ");

    // Seed Floors
    $floorsCount = (int) $pdo->query("SELECT COUNT(*) FROM floors")->fetchColumn();
    if ($floorsCount === 0) {
        $pdo->exec("INSERT INTO floors VALUES ('f1', 1, '1st Floor (Ground)', 'الطابق الأول (الأرضي)')");
        $pdo->exec("INSERT INTO floors VALUES ('f2', 2, '2nd Floor', 'الطابق الثاني')");
        $pdo->exec("INSERT INTO floors VALUES ('f3', 3, '3rd Floor', 'الطابق الثالث')");
    }

    // Seed Room Types
    $typesCount = (int) $pdo->query("SELECT COUNT(*) FROM room_types")->fetchColumn();
    if ($typesCount === 0) {
        $pdo->exec("INSERT INTO room_types (id, name_en, name_ar, bed_configuration, base_rate_egp) VALUES ('rt_single', 'Single Bed', 'سرير مفرد', '120 cm', 850)");
        $pdo->exec("INSERT INTO room_types (id, name_en, name_ar, bed_configuration, base_rate_egp) VALUES ('rt_large', 'Large Bed', 'سرير كبير', '160 cm', 1200)");
        $pdo->exec("INSERT INTO room_types (id, name_en, name_ar, bed_configuration, base_rate_egp) VALUES ('rt_twin', 'Twin Beds', 'سريرين منفصلين', '120 cm + 120 cm', 1350)");
        $pdo->exec("INSERT INTO room_types (id, name_en, name_ar, bed_configuration, base_rate_egp) VALUES ('rt_apt', 'Apartment', 'شقة فندقية', '2 Beds / 2BR', 2200)");
    }

    // Seed or update 25 Units with proper room_type_id
    $units = [
        // Floor 1 (9 units)
        ['101', 'f1', 'rt_single'],
        ['102', 'f1', 'rt_large'],
        ['103', 'f1', 'rt_twin'],
        ['104', 'f1', 'rt_large'],
        ['105', 'f1', 'rt_large'],
        ['106', 'f1', 'rt_single'],
        ['107', 'f1', 'rt_single'],
        ['108', 'f1', 'rt_single'],
        ['109', 'f1', 'rt_single'],
        // Floor 2 (8 units)
        ['201', 'f2', 'rt_large'],
        ['202', 'f2', 'rt_large'],
        ['203', 'f2', 'rt_apt'],
        ['204', 'f2', 'rt_apt'],
        ['205', 'f2', 'rt_apt'],
        ['206', 'f2', 'rt_apt'],
        ['207', 'f2', 'rt_apt'],
        ['208', 'f2', 'rt_large'],
        // Floor 3 (8 units)
        ['301', 'f3', 'rt_large'],
        ['302', 'f3', 'rt_large'],
        ['303', 'f3', 'rt_apt'],
        ['304', 'f3', 'rt_apt'],
        ['305', 'f3', 'rt_apt'],
        ['306', 'f3', 'rt_apt'],
        ['307', 'f3', 'rt_apt'],
        ['308', 'f3', 'rt_large'],
    ];

    $roomsCount = (int) $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    if ($roomsCount === 0) {
        $stmt = $pdo->prepare("INSERT INTO rooms (id, room_number, floor_id, room_type_id, operational_status, is_blocked) VALUES (:id, :num, :fid, :tid, 'clean', 0)");
        foreach ($units as $u) {
            $stmt->execute([':id' => 'r_' . $u[0], ':num' => $u[0], ':fid' => $u[1], ':tid' => $u[2]]);
        }
    } else {
        // Fix existing rooms where room_type_id is null
        $updateStmt = $pdo->prepare("UPDATE rooms SET room_type_id = :tid, floor_id = :fid WHERE room_number = :num");
        foreach ($units as $u) {
            $updateStmt->execute([':tid' => $u[2], ':fid' => $u[1], ':num' => $u[0]]);
        }
    }
}
