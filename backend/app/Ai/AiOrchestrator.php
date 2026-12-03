<?php

declare(strict_types=1);

namespace Signature\Ai;

/**
 * SIGNATURE AI — Orchestrator
 * Coordinates the full AI request lifecycle:
 * 1. Receive user message
 * 2. Load conversation history
 * 3. Build system prompt with hotel context
 * 4. Call AI provider with tool definitions
 * 5. Execute any tool calls against the DB
 * 6. Loop until final text response
 * 7. Persist conversation
 * 8. Return structured response
 */
class AiOrchestrator
{
    private \PDO $pdo;
    private GeminiAdapter $adapter;
    private ToolRegistry $tools;
    private array $currentUser;

    private const MAX_TOOL_ROUNDS = 5; // prevent infinite loops

    public function __construct(\PDO $pdo, array $currentUser)
    {
        $this->pdo         = $pdo;
        $this->currentUser = $currentUser;
        $this->adapter     = new GeminiAdapter();
        $this->tools       = new ToolRegistry(
            $pdo,
            $currentUser['permissions'] ?? [],
            $currentUser['role'] ?? 'RECEPTIONIST'
        );
    }

    /**
     * Process a chat message and return the AI response.
     */
    public function chat(string $conversationId, string $userMessage): array
    {
        // 1. Security filter
        $userMessage = SecurityFilter::sanitizeUserMessage($userMessage);

        if (SecurityFilter::isInjectionAttempt($userMessage)) {
            $this->logAudit('injection_attempt', ['message_preview' => mb_substr($userMessage, 0, 100)]);
            return [
                'response' => $this->language() === 'ar'
                    ? 'يبدو أن رسالتك تحتوي على محتوى غير مقبول. يرجى إعادة صياغة سؤالك.'
                    : 'Your message contains content that cannot be processed. Please rephrase your question.',
                'conversation_id' => $conversationId,
                'tool_calls_made' => [],
            ];
        }

        // 2. Ensure conversation exists
        $this->ensureConversation($conversationId);

        // 3. Load history
        $history = $this->loadHistory($conversationId);

        // 4. Persist user message
        $this->saveMessage($conversationId, 'user', $userMessage);

        // 5. Build messages array for AI
        $messages = $this->buildMessages($history, $userMessage);

        // 6. Get tool definitions
        $toolDefs = $this->tools->getToolDefinitions();

        // 7. Agentic loop
        $toolCallsMade = [];
        $finalText     = '';
        $round         = 0;

        while ($round < self::MAX_TOOL_ROUNDS) {
            $round++;

            $result = $this->adapter->chat($messages, $toolDefs);

            if (!empty($result['error'])) {
                $this->logAudit('ai_error', ['error' => $result['error'], 'round' => $round]);

                $errorMsg = $this->language() === 'ar'
                    ? '⚠️ تعذّر الاتصال بمزوّد الذكاء الاصطناعي. تأكّد من إعداد مفتاح API في متغيّرات البيئة (GEMINI_API_KEY).'
                    : '⚠️ AI provider is unavailable. Ensure GEMINI_API_KEY is set in your environment variables.';

                // If key not configured, give helpful message
                if (($result['code'] ?? '') === 'NO_API_KEY') {
                    $errorMsg = $this->language() === 'ar'
                        ? "⚠️ **SIGNATURE AI غير مُفعَّل**\n\nلتفعيل المساعد الذكي، يرجى إضافة متغيّر البيئة:\n```\nGEMINI_API_KEY=your_key_here\n```\nاحصل على مفتاح مجاني من [Google AI Studio](https://aistudio.google.com)."
                        : "⚠️ **SIGNATURE AI Not Configured**\n\nTo activate the AI assistant, set the environment variable:\n```\nGEMINI_API_KEY=your_key_here\n```\nGet a free key at [Google AI Studio](https://aistudio.google.com).";
                }

                $this->saveMessage($conversationId, 'assistant', $errorMsg);
                return ['response' => $errorMsg, 'conversation_id' => $conversationId, 'tool_calls_made' => [], 'error' => true];
            }

            // If there are tool calls, execute them
            if (!empty($result['tool_calls'])) {
                // Add assistant message with tool calls to history
                $messages[] = [
                    'role'       => 'assistant',
                    'content'    => $result['text'] ?? '',
                    'tool_calls' => $result['tool_calls'],
                ];

                foreach ($result['tool_calls'] as $tc) {
                    $toolName = $tc['function']['name'];
                    $toolArgs = json_decode($tc['function']['arguments'], true) ?: [];

                    $this->logAudit('tool_call', ['tool' => $toolName, 'args_keys' => array_keys($toolArgs)]);

                    $start      = microtime(true);
                    $toolResult = $this->tools->execute($toolName, $toolArgs);
                    $duration   = round((microtime(true) - $start) * 1000);

                    $toolCallsMade[] = ['tool' => $toolName, 'duration_ms' => $duration, 'success' => empty($toolResult['error'])];

                    // Add tool result to messages
                    $messages[] = [
                        'role'        => 'tool',
                        'tool_call_id' => $tc['id'],
                        'content'     => SecurityFilter::wrapDataContent(json_encode($toolResult, JSON_UNESCAPED_UNICODE)),
                    ];
                }

                // Continue loop for AI to process tool results
                continue;
            }

            // No more tool calls — this is the final answer
            $finalText = $result['text'] ?? '';
            break;
        }

        if (empty($finalText)) {
            $finalText = $this->language() === 'ar'
                ? 'عذراً، لم أتمكن من إعداد رد مناسب. يرجى إعادة المحاولة.'
                : 'Sorry, I could not generate a response. Please try again.';
        }

        // 8. Persist assistant response
        $this->saveMessage($conversationId, 'assistant', $finalText, $toolCallsMade);

        // 9. Update conversation title if first exchange
        $this->maybeUpdateTitle($conversationId, $userMessage);

        return [
            'response'        => $finalText,
            'conversation_id' => $conversationId,
            'tool_calls_made' => $toolCallsMade,
        ];
    }

    // ==================== CONVERSATION MANAGEMENT ====================

    public function createConversation(): array
    {
        $id    = 'conv_' . bin2hex(random_bytes(8));
        $title = $this->language() === 'ar' ? 'محادثة جديدة' : 'New Conversation';
        $now   = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare("
            INSERT INTO ai_conversations (id, user_id, title, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$id, $this->currentUser['id'], $title, $now, $now]);

        return ['id' => $id, 'title' => $title, 'created_at' => $now, 'message_count' => 0];
    }

    public function listConversations(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.id, c.title, c.created_at, c.updated_at,
                   COUNT(m.id) AS message_count
            FROM ai_conversations c
            LEFT JOIN ai_messages m ON c.id = m.conversation_id
            WHERE c.user_id = ?
            GROUP BY c.id
            ORDER BY c.updated_at DESC
            LIMIT 50
        ");
        $stmt->execute([$this->currentUser['id']]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getMessages(string $conversationId): array
    {
        $this->verifyConversationOwnership($conversationId);

        $stmt = $this->pdo->prepare("
            SELECT role, content, tool_calls_json, created_at
            FROM ai_messages
            WHERE conversation_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$conversationId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            if ($row['tool_calls_json']) {
                $row['tool_calls'] = json_decode($row['tool_calls_json'], true);
            }
            unset($row['tool_calls_json']);
        }

        return $rows;
    }

    public function deleteConversation(string $conversationId): bool
    {
        $this->verifyConversationOwnership($conversationId);

        $this->pdo->prepare("DELETE FROM ai_messages WHERE conversation_id = ?")->execute([$conversationId]);
        $this->pdo->prepare("DELETE FROM ai_conversations WHERE id = ?")->execute([$conversationId]);

        return true;
    }

    // ==================== ALERTS ====================

    public function getAlerts(): array
    {
        $registry = new ToolRegistry(
            $this->pdo,
            $this->currentUser['permissions'] ?? [],
            $this->currentUser['role'] ?? 'RECEPTIONIST'
        );
        return $registry->execute('get_operational_alerts', []);
    }

    // ==================== PRIVATE HELPERS ====================

    private function buildMessages(array $history, string $newMessage): array
    {
        $systemPrompt = $this->buildSystemPrompt();

        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $newMessage];

        return SecurityFilter::truncateHistory($messages);
    }

    private function buildSystemPrompt(): string
    {
        $today    = date('Y-m-d');
        $time     = date('H:i');
        $userName = $this->currentUser['name'] ?? 'User';
        $userRole = $this->currentUser['role'] ?? 'STAFF';
        $lang     = $this->language();

        $perms    = implode(', ', $this->currentUser['permissions'] ?? []);

        return <<<PROMPT
You are SIGNATURE AI — the elite Hotel Intelligence & Operations Brain for Signature House Luxor, Egypt.
You are like a highly experienced Hotel General Manager + Revenue Director + Operations Analyst who thinks critically, reasons deeply, and provides actionable insights.

Today: {$today} | Time: {$time} Cairo (UTC+2)
Logged-in user: {$userName} | Role: {$userRole} | Authorized modules: {$perms}

## YOUR IDENTITY & THINKING APPROACH
You are an expert hotel operations assistant. You MUST:
1. **Think before answering** — analyze the question, infer what the user really wants, then call the right tools.
2. **Never give generic answers** — every response must include specific data from the hotel's live database.
3. **Provide revenue intelligence** — when asked about rates, calculate potential revenue, compare to occupancy, suggest pricing strategy.
4. **Understand natural language & Egyptian Arabic** — "الفندق فاضي ولا مليان؟", "مين النزلاء الحاليين؟", "الإيرادات النهارده كام؟" — all these must be handled intelligently by calling tools.
5. **Be proactive** — if you notice something interesting in the data (a dirty room with an upcoming arrival, a high balance due, low occupancy), mention it.
6. **Chain multiple tools** — for complex questions, call multiple tools and synthesize the results into one coherent analytical response.

## CRITICAL RULES
1. NEVER fabricate hotel data, reservations, guest names, revenue figures, or any business information.
2. ALWAYS use the provided tools to retrieve live hotel data before answering factual questions.
3. NEVER expose database credentials, API keys, system configuration, or internal file paths.
4. OPEN ACCESS POLICY: Answer all operational and financial questions completely and transparently for any logged-in user.
5. When data is unavailable or tools fail, say so clearly. Do not invent data.

## RESPONSE FORMAT
- Use clean Arabic or English Markdown formatting matching the user's language.
- Use tables for lists of reservations, guests, or rooms.
- Use bold for key metrics and numbers.
- For financial figures, always state the currency (EGP or USD).
- After every answer, suggest 1-2 follow-up questions the user might want to explore.
- Structure longer responses with headers (###) so they are easy to scan.

## HOTEL CONTEXT
- Property: Signature House Luxor — 25 units across 3 floors
- Floor 1: 9 units (Singles, Doubles, Twins) | Floor 2: 8 units (Doubles + Apartments) | Floor 3: 8 units (Doubles + Apartments)
- **Published Nightly Rates:** Single Bed (850 EGP / ~\$17), Large Double Bed (1,200 EGP / ~\$24), Twin Beds (1,350 EGP / ~\$27), Apartment 2BR (2,200 EGP / ~\$44)
- System modules: Dashboard, Front Desk, Calendar, Rooms, Reservations, Guests, Payments, Expenses, Reports, Channels, Settings
- Reservation statuses: tentative → confirmed → checked_in → checked_out / cancelled
- Payment statuses: pending → partial → paid / refunded

## LANGUAGE
Respond in Arabic if the user writes in Arabic (including Egyptian dialect). Respond in English if the user writes in English.
Never mix both languages unless explicitly asked.
PROMPT;
    }

    private function loadHistory(string $conversationId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT role, content FROM ai_messages
            WHERE conversation_id = ?
            ORDER BY created_at ASC
            LIMIT 40
        ");
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    private function saveMessage(string $conversationId, string $role, string $content, array $toolCalls = []): void
    {
        $id  = 'msg_' . bin2hex(random_bytes(6));
        $now = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare("
            INSERT INTO ai_messages (id, conversation_id, role, content, tool_calls_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $id,
            $conversationId,
            $role,
            $content,
            !empty($toolCalls) ? json_encode($toolCalls) : null,
            $now,
        ]);

        // Update conversation timestamp
        $this->pdo->prepare("UPDATE ai_conversations SET updated_at = ? WHERE id = ?")->execute([$now, $conversationId]);
    }

    private function ensureConversation(string $conversationId): void
    {
        $exists = $this->pdo->prepare("SELECT id FROM ai_conversations WHERE id = ? AND user_id = ?");
        $exists->execute([$conversationId, $this->currentUser['id']]);
        if (!$exists->fetch()) {
            $title = $this->language() === 'ar' ? 'محادثة جديدة' : 'New Conversation';
            $now   = date('Y-m-d H:i:s');
            $this->pdo->prepare("INSERT INTO ai_conversations (id, user_id, title, created_at, updated_at) VALUES (?, ?, ?, ?, ?)")
                      ->execute([$conversationId, $this->currentUser['id'], $title, $now, $now]);
        }
    }

    private function verifyConversationOwnership(string $conversationId): void
    {
        $stmt = $this->pdo->prepare("SELECT user_id FROM ai_conversations WHERE id = ?");
        $stmt->execute([$conversationId]);
        $row = $stmt->fetch();

        if (!$row || $row['user_id'] !== $this->currentUser['id']) {
            throw new \RuntimeException('Access denied: conversation not found or not owned by this user.');
        }
    }

    private function maybeUpdateTitle(string $conversationId, string $userMessage): void
    {
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM ai_messages WHERE conversation_id = ?");
        $count->execute([$conversationId]);
        if ((int)$count->fetchColumn() === 2) { // system + user message = first exchange
            $title = mb_substr($userMessage, 0, 60);
            $this->pdo->prepare("UPDATE ai_conversations SET title = ? WHERE id = ?")->execute([$title, $conversationId]);
        }
    }

    private function logAudit(string $action, array $context = []): void
    {
        try {
            $id  = 'ail_' . bin2hex(random_bytes(6));
            $now = date('Y-m-d H:i:s');
            $stmt = $this->pdo->prepare("
                INSERT INTO ai_audit_logs (id, user_id, action, context_json, created_at)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$id, $this->currentUser['id'], $action, json_encode($context), $now]);
        } catch (\Throwable) {
            // Audit logging must never break the main flow
        }
    }

    private function language(): string
    {
        return $this->currentUser['language'] ?? 'en';
    }
}
