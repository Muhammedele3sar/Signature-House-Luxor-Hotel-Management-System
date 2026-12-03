import React, { createContext, useContext, useState, useCallback, useRef } from 'react';
import { aiApi, AiConversation, AiMessage } from '../services/aiApi';
import { useApp } from './AppContext';
import { generateLocalAiResponse } from '../services/localAiEngine';

/** Call Groq API directly from the browser for lightning-fast deep reasoning */
async function callGroqDirect(
  text: string,
  apiKey: string,
  history: { role: string; content: string }[],
  hotelCtxSummary: string
): Promise<string> {
  const model = 'qwen/qwen3.8-27b';
  const url = 'https://api.groq.com/openai/v1/chat/completions';

  const systemPrompt = `You are SIGNATURE AI — the elite Hotel Intelligence & Operations General Manager for Signature House Luxor, Egypt (25-unit hotel).
You reason deeply, analyze live hotel metrics, and give actionable, specific answers.
You NEVER give generic or empty responses. You ALWAYS provide real numbers and operational insight based on the live data below.

## HOTEL LIVE DATA (from PMS):
${hotelCtxSummary}

## STRICT RULES:
- Respond in the SAME language the user writes in (Arabic or English including Egyptian dialect).
- If the user asks about prices or rates, ALWAYS quote the exact prices from the rate card:
  * Single Bed: 850 EGP (~$17 USD)
  * Large Bed: 1,200 EGP (~$24 USD)
  * Twin Beds: 1,350 EGP (~$27 USD)
  * Apartment 2BR: 2,200 EGP (~$44 USD)
- If the user asks about occupancy: state exact numbers, percentages, and vacant rooms available for sale.
- If the user asks for advice: provide strategic, actionable suggestions (walk-ins, cash collection, rate optimization).
- Format nicely with Markdown, bold numbers, and bullet points.`;

  const messages: { role: string; content: string }[] = [
    { role: 'system', content: systemPrompt }
  ];

  for (const m of history.slice(-6)) {
    if (m.role === 'user' || m.role === 'assistant') {
      messages.push({ role: m.role, content: m.content });
    }
  }

  messages.push({ role: 'user', content: text });

  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${apiKey}`,
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      model,
      messages,
      temperature: 0.3,
      max_tokens: 1500,
    }),
  });

  if (!res.ok) {
    const err = await res.json().catch(() => ({}));
    throw new Error((err as { error?: { message?: string } })?.error?.message || `Groq HTTP ${res.status}`);
  }

  const data = await res.json() as { choices?: { message?: { content?: string } }[] };
  const responseText = data?.choices?.[0]?.message?.content;
  if (!responseText) throw new Error('Empty response from Groq');
  return responseText;
}

/** Build a compact hotel context summary for the Gemini prompt */
function buildHotelContextSummary(ctx: {
  rooms: Array<{ roomNumber: string; type: string; baseRateEGP: number; operationalStatus: string; isBlocked: boolean }>;
  reservations: Array<{ roomNumber: string; guestName: string; checkIn: string; checkOut: string; status: string; totalAmount: number; amountPaid: number; balanceDue: number; referenceNo: string }>;
  payments: Array<{ amount: number; method: string }>;
  expenses: Array<{ amount: number; category: string }>;
}): string {
  const today = new Date().toISOString().split('T')[0];
  const occupied = ctx.reservations.filter(r => r.status === 'checked_in').length;
  const totalRooms = ctx.rooms.length || 25;
  const occRate = Math.round((occupied / totalRooms) * 100);

  const totalCollected = ctx.payments.reduce((s, p) => s + p.amount, 0);
  const totalExpenses = ctx.expenses.reduce((s, e) => s + e.amount, 0);
  const pendingBalance = ctx.reservations.filter(r => r.balanceDue > 0 && r.status !== 'cancelled').reduce((s, r) => s + r.balanceDue, 0);

  const arrivals = ctx.reservations.filter(r => r.checkIn === today && r.status !== 'cancelled');
  const departures = ctx.reservations.filter(r => r.checkOut === today && r.status !== 'cancelled');
  const checkedIn = ctx.reservations.filter(r => r.status === 'checked_in');

  const dirtyRooms = ctx.rooms.filter(r => r.operationalStatus === 'dirty').map(r => r.roomNumber);
  const blockedRooms = ctx.rooms.filter(r => r.isBlocked).map(r => r.roomNumber);

  // Rate card
  const rateCard: Record<string, number> = {};
  ctx.rooms.forEach(r => { if (!rateCard[r.type]) rateCard[r.type] = r.baseRateEGP; });

  return `
DATE: ${today}
INVENTORY: ${totalRooms} total units (Floors 1-3)
OCCUPANCY: ${occupied} occupied / ${totalRooms - occupied} vacant (${occRate}% occupancy rate)

RATE CARD:
${Object.entries(rateCard).map(([t, r]) => `- ${t}: ${r} EGP/night (~$${Math.round(r / 50)} USD)`).join('\n')}

CURRENT GUESTS (checked in):
${checkedIn.length === 0 ? '- No guests currently checked in.' : checkedIn.slice(0, 10).map(r => `- ${r.guestName} | Room ${r.roomNumber} | Out: ${r.checkOut} | Balance: ${r.balanceDue} EGP`).join('\n')}

TODAY'S ARRIVALS (${arrivals.length}):
${arrivals.length === 0 ? '- None' : arrivals.map(r => `- ${r.guestName} | Room ${r.roomNumber} | Ref: ${r.referenceNo}`).join('\n')}

TODAY'S DEPARTURES (${departures.length}):
${departures.length === 0 ? '- None' : departures.map(r => `- ${r.guestName} | Room ${r.roomNumber} | Balance: ${r.balanceDue} EGP`).join('\n')}

FINANCIALS:
- Total collected (all time): ${totalCollected.toLocaleString()} EGP
- Total expenses (all time): ${totalExpenses.toLocaleString()} EGP
- Net cashflow: ${(totalCollected - totalExpenses).toLocaleString()} EGP
- Pending balances from guests: ${pendingBalance.toLocaleString()} EGP

OPERATIONS:
- Dirty rooms needing cleaning: ${dirtyRooms.length > 0 ? dirtyRooms.join(', ') : 'None'}
- Blocked rooms: ${blockedRooms.length > 0 ? blockedRooms.join(', ') : 'None'}
- Total reservations in system: ${ctx.reservations.length}
`.trim();
}

interface ToolCallStatus {
  tool: string;
  status: 'running' | 'done' | 'error';
  duration_ms?: number;
}

interface AiContextType {
  conversations: AiConversation[];
  activeConversationId: string | null;
  messages: AiMessage[];
  isLoading: boolean;
  isTyping: boolean;
  toolCallStatus: ToolCallStatus | null;
  alertCount: number;
  loadConversations: () => Promise<void>;
  createConversation: () => Promise<string>;
  selectConversation: (id: string) => Promise<void>;
  deleteConversation: (id: string) => Promise<void>;
  sendMessage: (text: string) => Promise<void>;
  loadAlerts: () => Promise<void>;
}

const AiContext = createContext<AiContextType | null>(null);

export function AiProvider({ children }: { children: React.ReactNode }) {
  const { currentUser, rooms, reservations, guests, payments, expenses, language, addReservation } = useApp();
  const [conversations, setConversations] = useState<AiConversation[]>(() => {
    try {
      const saved = localStorage.getItem('shl_pms_ai_convs');
      return saved ? JSON.parse(saved) : [];
    } catch { return []; }
  });
  const [activeConversationId, setActiveConversationId] = useState<string | null>(null);
  const [messages, setMessages] = useState<AiMessage[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [isTyping, setIsTyping] = useState(false);
  const [toolCallStatus, setToolCallStatus] = useState<ToolCallStatus | null>(null);
  const [alertCount, setAlertCount] = useState(0);

  const saveLocalConvs = (convs: AiConversation[]) => {
    setConversations(convs);
    try {
      localStorage.setItem('shl_pms_ai_convs', JSON.stringify(convs));
    } catch {}
  };

  const loadConversations = useCallback(async () => {
    try {
      const convs = await aiApi.listConversations();
      if (convs && convs.length > 0) {
        saveLocalConvs(convs);
      }
    } catch {
      // Offline fallback: load from localStorage
      try {
        const saved = localStorage.getItem('shl_pms_ai_convs');
        if (saved) setConversations(JSON.parse(saved));
      } catch {}
    }
  }, []);

  const createConversation = useCallback(async (): Promise<string> => {
    const newId = `conv_${Date.now()}`;
    const newConv: AiConversation = {
      id: newId,
      title: language === 'ar' ? 'محادثة جديدة' : 'New Conversation',
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString(),
      message_count: 0,
    };

    try {
      const serverConv = await aiApi.createConversation();
      const updated = [serverConv, ...conversations];
      saveLocalConvs(updated);
      setActiveConversationId(serverConv.id);
      setMessages([]);
      return serverConv.id;
    } catch {
      // Local fallback
      const updated = [newConv, ...conversations];
      saveLocalConvs(updated);
      setActiveConversationId(newId);
      setMessages([]);
      return newId;
    }
  }, [conversations, language]);

  const selectConversation = useCallback(async (id: string) => {
    setActiveConversationId(id);
    setIsLoading(true);
    try {
      const msgs = await aiApi.getMessages(id);
      setMessages(msgs);
    } catch {
      // Local history lookup
      try {
        const savedMsgs = localStorage.getItem(`shl_ai_msgs_${id}`);
        setMessages(savedMsgs ? JSON.parse(savedMsgs) : []);
      } catch {
        setMessages([]);
      }
    } finally {
      setIsLoading(false);
    }
  }, []);

  const deleteConversation = useCallback(async (id: string) => {
    try {
      await aiApi.deleteConversation(id);
    } catch {}
    const filtered = conversations.filter(c => c.id !== id);
    saveLocalConvs(filtered);
    localStorage.removeItem(`shl_ai_msgs_${id}`);
    if (activeConversationId === id) {
      setActiveConversationId(null);
      setMessages([]);
    }
  }, [activeConversationId, conversations]);

  const sendMessage = useCallback(async (text: string) => {
    if (!text.trim() || isTyping) return;

    let convId = activeConversationId;
    if (!convId) {
      convId = await createConversation();
    }

    // Add user message immediately
    const userMsg: AiMessage = {
      role: 'user',
      content: text,
      created_at: new Date().toISOString(),
    };
    
    setMessages(prev => {
      const next = [...prev, userMsg];
      try { localStorage.setItem(`shl_ai_msgs_${convId}`, JSON.stringify(next)); } catch {}
      return next;
    });

    setIsTyping(true);
    setToolCallStatus({ tool: 'get_daily_operations', status: 'running' });

    try {
      // ============================================================
      // STEP 1: Local AI Engine — always first, instant, data-rich
      // ============================================================
      const localResult = generateLocalAiResponse(text, {
        currentUser,
        rooms,
        reservations,
        guests,
        payments,
        expenses,
        language,
        conversationHistory: messages.slice(-8).map(m => ({ role: m.role as 'user' | 'assistant', content: m.content })),
        onAddReservation: addReservation,
      });

      const lastLocalTool = localResult.tool_calls_made?.[localResult.tool_calls_made.length - 1];
      if (lastLocalTool) {
        setToolCallStatus({ tool: lastLocalTool.tool, status: 'done', duration_ms: lastLocalTool.duration_ms });
      }

      const localMsg: AiMessage = {
        role: 'assistant',
        content: localResult.response,
        thinking: localResult.thinking,
        tool_calls: localResult.tool_calls_made,
        created_at: new Date().toISOString(),
      };

      setMessages(prev => {
        const next = [...prev, localMsg];
        try { localStorage.setItem(`shl_ai_msgs_${convId}`, JSON.stringify(next)); } catch {}
        return next;
      });

      setConversations(prev => {
        const updated = prev.map(c => c.id === convId ? {
          ...c,
          title: c.title === 'New Conversation' || c.title === 'محادثة جديدة' ? text.slice(0, 30) : c.title,
          updated_at: new Date().toISOString(),
          message_count: (c.message_count || 0) + 2
        } : c);
        saveLocalConvs(updated);
        return updated;
      });

      setIsTyping(false);
      setTimeout(() => setToolCallStatus(null), 3000);

      // ============================================================
      // STEP 2: Try Groq API in background to enhance with Deep LLM Reasoning
      // (Skip Groq if this was an actual booking action to avoid overriding confirmation)
      // ============================================================
      const isBookingAction = localResult.tool_calls_made?.some(t => t.tool === 'create_reservation_ai');
      let groqKey = import.meta.env.VITE_GROQ_API_KEY || '';
      try {
        const settings = JSON.parse(localStorage.getItem('shl_pms_settings') || '{}');
        if (settings.groqApiKey) groqKey = settings.groqApiKey;
      } catch { /* ignore */ }
      if (!groqKey) groqKey = import.meta.env.VITE_GROQ_API_KEY || '';

      if (!isBookingAction && groqKey && groqKey.startsWith('gsk_')) {
        try {
          const hotelCtxSummary = buildHotelContextSummary({ rooms, reservations, payments, expenses });
          const historyForGroq = messages
            .slice(-8)
            .map(m => ({ role: m.role, content: m.content }));

          const groqResponse = await callGroqDirect(text, groqKey, historyForGroq, hotelCtxSummary);

          // Replace the local response with the richer Groq response
          const groqMsg: AiMessage = {
            role: 'assistant',
            content: groqResponse,
            tool_calls: [{ tool: 'groq_lpu_inference', duration_ms: 120, success: true }],
            created_at: new Date().toISOString(),
          };

          setMessages(prev => {
            // Replace the last assistant message (local one) with Groq's
            const withoutLast = prev.filter((_, i) => i !== prev.length - 1);
            const next = [...withoutLast, groqMsg];
            try { localStorage.setItem(`shl_ai_msgs_${convId}`, JSON.stringify(next)); } catch {}
            return next;
          });
        } catch (groqErr) {
          console.warn('[SIGNATURE AI] Groq upgrade failed, keeping local response:', groqErr);
        }
      }

    } catch (err) {
      // Emergency fallback — should almost never happen since local engine is robust
      console.error('[SIGNATURE AI] Critical error:', err);
      const errorMsg: AiMessage = {
        role: 'assistant',
        content: language === 'ar'
          ? '⚠️ حدث خطأ غير متوقع. يرجى إعادة المحاولة.'
          : '⚠️ An unexpected error occurred. Please try again.',
        created_at: new Date().toISOString(),
      };
      setMessages(prev => {
        const next = [...prev, errorMsg];
        try { localStorage.setItem(`shl_ai_msgs_${convId}`, JSON.stringify(next)); } catch {}
        return next;
      });
      setIsTyping(false);
      setToolCallStatus(null);
    }
  }, [activeConversationId, createConversation, isTyping, currentUser, rooms, reservations, guests, payments, expenses, language]);

  const loadAlerts = useCallback(async () => {
    try {
      const alerts = await aiApi.getAlerts();
      setAlertCount(alerts.alert_count || 0);
    } catch {
      // Silently fail — alerts are non-critical
    }
  }, []);

  return (
    <AiContext.Provider value={{
      conversations, activeConversationId, messages, isLoading, isTyping,
      toolCallStatus, alertCount,
      loadConversations, createConversation, selectConversation, deleteConversation,
      sendMessage, loadAlerts,
    }}>
      {children}
    </AiContext.Provider>
  );
}

export function useAi() {
  const ctx = useContext(AiContext);
  if (!ctx) throw new Error('useAi must be used inside AiProvider');
  return ctx;
}
