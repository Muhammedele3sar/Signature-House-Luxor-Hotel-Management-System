<?php

declare(strict_types=1);

namespace Signature\Ai;

/**
 * SIGNATURE AI — Configuration
 * Reads from environment variables. Never hardcodes secrets.
 */
class AiConfig
{
    public static function getProvider(): string
    {
        return getenv('AI_PROVIDER') ?: 'gemini';
    }

    public static function getApiKey(): string
    {
        $key = getenv('GROQ_API_KEY') ?: getenv('GEMINI_API_KEY') ?: getenv('OPENAI_API_KEY') ?: '';
        if (empty($key)) {
            // Check .env file directly if getenv is not loaded
            $envPath = __DIR__ . '/../../.env';
            if (file_exists($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if (str_starts_with($trimmed, 'GROQ_API_KEY=')) {
                        $parts = explode('=', $trimmed, 2);
                        if (!empty($parts[1])) return trim($parts[1]);
                    }
                    if (str_starts_with($trimmed, 'GEMINI_API_KEY=')) {
                        $parts = explode('=', $trimmed, 2);
                        if (!empty($parts[1])) return trim($parts[1]);
                    }
                }
            }

            // Check settings table in database if available
            try {
                $dbPath = __DIR__ . '/../../database/pms.sqlite';
                if (file_exists($dbPath)) {
                    $pdo = new \PDO('sqlite:' . $dbPath);
                    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key IN ('groq_api_key', 'gemini_api_key') LIMIT 1");
                    $stmt->execute();
                    $dbKey = $stmt->fetchColumn();
                    if (!empty($dbKey)) return (string)$dbKey;
                }
            } catch (\Throwable) {}
        }
        return $key;
    }

    public static function getModel(): string
    {
        $provider = self::getProvider();
        if ($provider === 'openai') {
            return getenv('AI_MODEL') ?: 'gpt-4o-mini';
        }
        return getenv('AI_MODEL') ?: 'gemini-2.0-flash';
    }

    public static function getMaxTokens(): int
    {
        return (int)(getenv('AI_MAX_TOKENS') ?: 4096);
    }

    public static function getTemperature(): float
    {
        return (float)(getenv('AI_TEMPERATURE') ?: 0.3);
    }

    public static function getMaxConversationsPerUser(): int
    {
        return (int)(getenv('AI_MAX_CONVERSATIONS') ?: 50);
    }

    public static function getRateLimitPerMinute(): int
    {
        return (int)(getenv('AI_RATE_LIMIT_PER_MINUTE') ?: 20);
    }

    public static function isEnabled(): bool
    {
        $key = self::getApiKey();
        return !empty($key);
    }
}
