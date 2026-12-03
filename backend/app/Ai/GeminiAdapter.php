<?php

declare(strict_types=1);

namespace Signature\Ai;

use Signature\Ai\AiConfig;
use Signature\Ai\SecurityFilter;

/**
 * SIGNATURE AI — Gemini Adapter
 * Calls Google Gemini API server-side. API key never exposed to browser.
 * Supports tool calling and streaming (non-streaming mode used here for reliability).
 */
class GeminiAdapter
{
    private const GEMINI_API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';

    private string $apiKey;
    private string $model;
    private int $maxTokens;
    private float $temperature;

    public function __construct()
    {
        $this->apiKey      = AiConfig::getApiKey();
        $this->model       = AiConfig::getModel();
        $this->maxTokens   = AiConfig::getMaxTokens();
        $this->temperature = AiConfig::getTemperature();
    }

    /**
     * Send a chat completion request with optional tool definitions.
     * Returns the full response array including any tool_calls.
     */
    public function chat(array $messages, array $tools = []): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'AI provider not configured. Please set GEMINI_API_KEY environment variable.', 'code' => 'NO_API_KEY'];
        }

        // Convert OpenAI-style messages to Gemini format
        $contents = [];
        $systemInstruction = null;

        foreach ($messages as $msg) {
            $role = $msg['role'];
            $content = $msg['content'] ?? '';

            if ($role === 'system') {
                $systemInstruction = ['parts' => [['text' => $content]]];
                continue;
            }

            // Convert tool result messages
            if ($role === 'tool') {
                $contents[] = [
                    'role' => 'user',
                    'parts' => [[
                        'functionResponse' => [
                            'name' => $msg['tool_call_id'] ?? 'tool',
                            'response' => ['content' => $msg['content']],
                        ]
                    ]]
                ];
                continue;
            }

            // Handle assistant messages with tool calls
            if ($role === 'assistant' && !empty($msg['tool_calls'])) {
                $parts = [];
                if (!empty($content)) {
                    $parts[] = ['text' => $content];
                }
                foreach ($msg['tool_calls'] as $tc) {
                    $parts[] = [
                        'functionCall' => [
                            'name' => $tc['function']['name'],
                            'args' => json_decode($tc['function']['arguments'], true) ?: [],
                        ]
                    ];
                }
                $contents[] = ['role' => 'model', 'parts' => $parts];
                continue;
            }

            $geminiRole = $role === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $geminiRole,
                'parts' => [['text' => is_string($content) ? $content : json_encode($content)]],
            ];
        }

        // Build request body
        $body = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature'     => $this->temperature,
                'maxOutputTokens' => $this->maxTokens,
            ],
        ];

        if ($systemInstruction) {
            $body['systemInstruction'] = $systemInstruction;
        }

        // Add tool definitions
        if (!empty($tools)) {
            $functionDeclarations = array_map(function (array $tool): array {
                return [
                    'name'        => $tool['name'],
                    'description' => $tool['description'],
                    'parameters'  => $tool['parameters'],
                ];
            }, $tools);

            $body['tools'] = [['functionDeclarations' => $functionDeclarations]];
            $body['toolConfig'] = ['functionCallingConfig' => ['mode' => 'AUTO']];
        }

        $url = self::GEMINI_API_BASE . '/' . $this->model . ':generateContent?key=' . urlencode($this->apiKey);

        $response = $this->httpPost($url, $body);

        return $this->parseGeminiResponse($response);
    }

    /**
     * Parse Gemini API response into a normalized format.
     */
    private function parseGeminiResponse(array $raw): array
    {
        if (!empty($raw['error'])) {
            return ['error' => $raw['error']['message'] ?? 'Gemini API error', 'code' => $raw['error']['code'] ?? 500];
        }

        $candidate = $raw['candidates'][0] ?? null;
        if (!$candidate) {
            return ['error' => 'No response from AI model', 'code' => 500];
        }

        $content = $candidate['content'] ?? [];
        $parts   = $content['parts'] ?? [];

        $textParts = [];
        $toolCalls = [];

        foreach ($parts as $part) {
            if (!empty($part['text'])) {
                $textParts[] = $part['text'];
            }
            if (!empty($part['functionCall'])) {
                $toolCalls[] = [
                    'id'       => uniqid('tc_'),
                    'function' => [
                        'name'      => $part['functionCall']['name'],
                        'arguments' => json_encode($part['functionCall']['args'] ?? []),
                    ],
                ];
            }
        }

        return [
            'text'       => implode('', $textParts),
            'tool_calls' => $toolCalls,
            'finish_reason' => $candidate['finishReason'] ?? 'STOP',
            'usage' => $raw['usageMetadata'] ?? [],
        ];
    }

    /**
     * HTTP POST helper using cURL.
     */
    private function httpPost(string $url, array $body): array
    {
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Content-Length: ' . strlen($json)],
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $result  = curl_exec($ch);
        $code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['error' => ['message' => 'Network error: ' . $curlErr, 'code' => 0]];
        }

        $decoded = json_decode((string)$result, true);
        return is_array($decoded) ? $decoded : ['error' => ['message' => 'Invalid JSON response', 'code' => $code]];
    }
}
