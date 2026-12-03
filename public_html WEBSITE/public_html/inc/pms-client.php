<?php

declare(strict_types=1);

/**
 * Signature House Luxor - PMS Client
 * Connects the public website directly to the PMS REST API.
 */
class PmsClient
{
    private static ?string $pmsBaseUrl = null;
    private static ?string $apiKey = null;

    public static function getBaseUrl(): string
    {
        if (self::$pmsBaseUrl === null) {
            // Local dev fallback or environment setting
            self::$pmsBaseUrl = getenv('PMS_API_URL') ?: 'http://127.0.0.1:8000';
        }
        return rtrim(self::$pmsBaseUrl, '/');
    }

    public static function getApiKey(): string
    {
        if (self::$apiKey === null) {
            self::$apiKey = getenv('PMS_API_KEY') ?: 'shl_live_sec_99a8b712c4d5e6f7a8b9';
        }
        return self::$apiKey;
    }

    /**
     * Fetch real-time available rooms from the PMS
     */
    public static function checkAvailability(string $checkIn, string $checkOut): array
    {
        // Direct local backend dispatch when running in same PHP runtime or HTTP
        return self::request('GET', '/api/v1/public/availability', [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
    }

    /**
     * Submit reservation directly into the PMS
     */
    public static function createReservation(array $payload): array
    {
        return self::request('POST', '/api/v1/public/reservations', $payload);
    }

    /**
     * Query reservation status by reference number
     */
    public static function getBookingStatus(string $referenceNo, string $phone = ''): array
    {
        return self::request('GET', '/api/v1/public/booking-status', [
            'reference_no' => $referenceNo,
            'phone' => $phone,
        ]);
    }

    /**
     * Internal robust request handler with direct in-process fallback
     */
    private static function request(string $method, string $path, array $data = []): array
    {
        // 1. In-process direct execution if backend/public/index.php is accessible
        $backendPath = dirname(__DIR__, 3) . '/backend/public/index.php';
        if (file_exists($backendPath)) {
            return self::executeInProcess($method, $path, $data, $backendPath);
        }

        // 2. Fallback to HTTP via cURL
        $url = self::getBaseUrl() . $path;
        $headers = [
            'X-API-Key: ' . self::getApiKey(),
            'Accept: application/json',
        ];

        $ch = curl_init();
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        } elseif ($method === 'POST') {
            $jsonData = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
            $headers[] = 'Content-Type: application/json';
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['error' => 'PMS Connection Error: ' . $err];
        }

        $decoded = json_decode((string) $response, true);
        return is_array($decoded) ? $decoded : ['error' => 'Invalid JSON from PMS'];
    }

    private static function executeInProcess(string $method, string $path, array $data, string $backendPath): array
    {
        $backupServer = $_SERVER;
        $backupGet = $_GET;
        $backupPost = $_POST;

        $_SERVER['REQUEST_URI'] = $path;
        $_SERVER['REQUEST_METHOD'] = $method;

        if ($method === 'GET') {
            $_GET = $data;
            $_POST = [];
        } else {
            $_POST = $data;
            $_GET = [];
        }

        if (!defined('SHL_PMS_IN_PROCESS')) {
            define('SHL_PMS_IN_PROCESS', true);
        }

        ob_start();
        try {
            require $backendPath;
            $output = ob_get_clean();
        } catch (\Throwable $e) {
            if ($e->getMessage() === '__SHL_JSON_DONE__') {
                $output = ob_get_clean();
            } else {
                ob_end_clean();
                $output = json_encode(['error' => $e->getMessage()]);
            }
        } finally {
            $_SERVER = $backupServer;
            $_GET = $backupGet;
            $_POST = $backupPost;
        }

        $decoded = json_decode((string) $output, true);
        return is_array($decoded) ? $decoded : ['error' => 'Invalid response from PMS API'];
    }
}
