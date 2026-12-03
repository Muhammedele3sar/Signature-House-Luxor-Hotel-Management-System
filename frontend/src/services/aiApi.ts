import { pmsApi } from './api';

const AI_BASE = '/api/v1/ai';

function getAuthHeaders(): Record<string, string> {
  try {
    const userId = localStorage.getItem('shl_pms_user_id') || 'u1';
    const rawUsers = localStorage.getItem('shl_pms_users');
    let userRole = 'ADMIN';
    let permissions: string[] = [];

    if (rawUsers) {
      const users = JSON.parse(rawUsers);
      const u = users.find((item: { id: string }) => item.id === userId);
      if (u) {
        userRole = u.role || 'ADMIN';
        permissions = u.permissions || [];
      }
    }

    const lang = localStorage.getItem('shl_pms_lang') || 'ar';
    return {
      'X-User-Id': userId,
      'X-User-Role': userRole,
      'X-User-Permissions': JSON.stringify(permissions),
      'X-User-Language': lang,
    };
  } catch {
    return {};
  }
}

async function apiFetch<T = unknown>(path: string, options: RequestInit = {}): Promise<T> {
  const baseUrl = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000').replace(/\/$/, '');
  const url = `${baseUrl}${path}`;

  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    ...getAuthHeaders(),
    ...(options.headers as Record<string, string> || {}),
  };

  const res = await fetch(url, { ...options, headers });
  if (!res.ok) {
    const err = await res.json().catch(() => ({ error: 'Network error' }));
    throw new Error((err as { error?: string }).error || `HTTP ${res.status}`);
  }
  return res.json() as T;
}

export interface AiConversation {
  id: string;
  title: string;
  created_at: string;
  updated_at: string;
  message_count: number;
}

export interface AiMessage {
  role: 'user' | 'assistant';
  content: string;
  thinking?: string;
  tool_calls?: { tool: string; duration_ms: number; success: boolean }[];
  created_at: string;
}

export interface AiChatResponse {
  data: {
    response: string;
    conversation_id: string;
    tool_calls_made: { tool: string; duration_ms: number; success: boolean }[];
    error?: boolean;
  };
}

export interface SuggestedQuestion {
  text: string;
  icon: string;
}

export const aiApi = {
  async createConversation(): Promise<AiConversation> {
    const res = await apiFetch<{ data: AiConversation }>(
      `${AI_BASE}/conversations`, { method: 'POST', body: '{}' }
    );
    return res.data;
  },

  async listConversations(): Promise<AiConversation[]> {
    const res = await apiFetch<{ data: AiConversation[] }>(`${AI_BASE}/conversations`);
    return res.data;
  },

  async getMessages(conversationId: string): Promise<AiMessage[]> {
    const res = await apiFetch<{ data: AiMessage[] }>(
      `${AI_BASE}/conversations/${conversationId}/messages`
    );
    return res.data;
  },

  async deleteConversation(conversationId: string): Promise<void> {
    await apiFetch(`${AI_BASE}/conversations/${conversationId}`, { method: 'DELETE' });
  },

  async sendMessage(conversationId: string, message: string): Promise<AiChatResponse['data']> {
    const res = await apiFetch<AiChatResponse>(`${AI_BASE}/chat`, {
      method: 'POST',
      body: JSON.stringify({ conversation_id: conversationId, message }),
    });
    return res.data;
  },

  async getAlerts(): Promise<{ alert_count: number; alerts: unknown[] }> {
    const res = await apiFetch<{ data: { alert_count: number; alerts: unknown[] } }>(`${AI_BASE}/alerts`);
    return res.data;
  },

  async getSuggestedQuestions(): Promise<SuggestedQuestion[]> {
    const res = await apiFetch<{ data: SuggestedQuestion[] }>(`${AI_BASE}/suggested-questions`);
    return res.data;
  },
};
