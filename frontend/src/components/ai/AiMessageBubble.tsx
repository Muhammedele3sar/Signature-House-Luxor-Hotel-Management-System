import React, { useState } from 'react';
import { useApp } from '../../context/AppContext';
import { Brain, ChevronDown, ChevronUp } from 'lucide-react';

interface AiMessageBubbleProps {
  role: 'user' | 'assistant';
  content: string;
  thinking?: string;
  toolCalls?: { tool: string; duration_ms: number; success: boolean }[];
  isLatest?: boolean;
}

/** Simple markdown renderer — no external deps */
function renderMarkdown(text: string): string {
  return text
    // Code blocks
    .replace(/```(\w*)\n([\s\S]*?)```/g, '<pre class="ai-code-block"><code>$2</code></pre>')
    // Inline code
    .replace(/`([^`]+)`/g, '<code class="ai-inline-code">$1</code>')
    // Bold
    .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
    // Italic
    .replace(/_([^_]+)_/g, '<em>$1</em>')
    // Headers
    .replace(/^### (.+)$/gm, '<h3 class="ai-h3">$1</h3>')
    .replace(/^## (.+)$/gm, '<h2 class="ai-h2">$1</h2>')
    .replace(/^# (.+)$/gm, '<h1 class="ai-h1">$1</h1>')
    // Tables
    .replace(/^\|(.+)\|$/gm, (_, row) => {
      const cells = row.split('|').map((c: string) => c.trim());
      return '<tr>' + cells.map((c: string) => `<td class="ai-td">${c}</td>`).join('') + '</tr>';
    })
    .replace(/(<tr>.*<\/tr>)/gs, '<table class="ai-table"><tbody>$1</tbody></table>')
    // Separator rows (---) in tables
    .replace(/<td class="ai-td">-+<\/td>/g, '')
    // Horizontal rule
    .replace(/^---$/gm, '<hr class="ai-hr">')
    // Bullet lists
    .replace(/^- (.+)$/gm, '<li class="ai-li">$1</li>')
    .replace(/(<li[^>]*>.*<\/li>)/gs, '<ul class="ai-ul">$1</ul>')
    // Numbered lists
    .replace(/^\d+\. (.+)$/gm, '<li class="ai-li">$1</li>')
    // Links
    .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" class="ai-link" target="_blank" rel="noopener">$1</a>')
    // Line breaks
    .replace(/\n\n/g, '</p><p class="ai-p">')
    .replace(/\n/g, '<br/>');
}

const TOOL_LABELS: Record<string, { ar: string; en: string }> = {
  search_reservations:    { ar: 'جارٍ البحث في الحجوزات…', en: 'Searching reservations…' },
  get_reservation_details: { ar: 'جارٍ تحميل تفاصيل الحجز…', en: 'Loading reservation details…' },
  search_guests:          { ar: 'جارٍ البحث في النزلاء…', en: 'Searching guests…' },
  get_room_status:        { ar: 'جارٍ فحص حالة الغرف…', en: 'Checking room status…' },
  get_room_availability:  { ar: 'جارٍ التحقق من التوفر…', en: 'Checking availability…' },
  get_revenue_summary:    { ar: 'جارٍ حساب الإيرادات…', en: 'Calculating revenue…' },
  get_outstanding_payments: { ar: 'جارٍ فحص المستحقات…', en: 'Checking outstanding payments…' },
  get_expenses_summary:   { ar: 'جارٍ تحليل المصروفات…', en: 'Analyzing expenses…' },
  get_occupancy_analytics: { ar: 'جارٍ حساب الإشغال…', en: 'Calculating occupancy…' },
  compare_periods:        { ar: 'جارٍ مقارنة الفترات…', en: 'Comparing periods…' },
  get_operational_alerts: { ar: 'جارٍ فحص التنبيهات…', en: 'Checking operational alerts…' },
  get_hotel_info:         { ar: 'جارٍ تحميل بيانات الفندق…', en: 'Loading hotel info…' },
};

export const AiMessageBubble: React.FC<AiMessageBubbleProps> = ({ role, content, thinking, toolCalls, isLatest }) => {
  const { language } = useApp();
  const [showThinking, setShowThinking] = useState(false);
  const isUser = role === 'user';
  const isAr = language === 'ar';

  const html = isUser ? content : renderMarkdown(content);

  return (
    <div className={`flex gap-3 ${isUser ? 'flex-row-reverse' : 'flex-row'} items-start mb-5`}>
      {/* Avatar */}
      <div className={`w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-xs font-black shadow-sm ${
        isUser
          ? 'bg-info text-white'
          : 'bg-gradient-to-br from-[#C69A39] to-[#E5C378] text-[#0B0F17]'
      }`}>
        {isUser ? '👤' : '✦'}
      </div>

      {/* Message body */}
      <div className={`max-w-[85%] flex flex-col gap-1.5 ${isUser ? 'items-end' : 'items-start'}`}>

        {/* Thinking process dropdown for Assistant */}
        {!isUser && thinking && (
          <div className="w-full mb-1">
            <button
              onClick={() => setShowThinking(!showThinking)}
              className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-500/10 hover:bg-amber-500/20 text-[#A47B25] dark:text-[#E5C378] border border-amber-500/20 transition-colors"
            >
              <Brain className="w-3.5 h-3.5 animate-pulse" />
              <span>{isAr ? 'خطوات التفكير والتحليل التشغيلي' : 'Thought Process & Analysis'}</span>
              {showThinking ? <ChevronUp className="w-3 h-3" /> : <ChevronDown className="w-3 h-3" />}
            </button>
            {showThinking && (
              <div className="mt-1.5 p-3 rounded-xl bg-slate-900/90 text-slate-200 border border-amber-500/30 text-xs font-mono leading-relaxed shadow-inner">
                <div className="text-[10px] uppercase font-bold text-amber-400 mb-1 flex items-center gap-1">
                  <span>⚡ Chain-of-Thought Reasoning</span>
                </div>
                {thinking}
              </div>
            )}
          </div>
        )}

        {/* Tool calls indicator */}
        {!isUser && toolCalls && toolCalls.length > 0 && (
          <div className="flex flex-wrap gap-1 mb-1">
            {toolCalls.map((tc, i) => (
              <span
                key={i}
                className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-primary/10 text-primary border border-primary/20"
              >
                <span className="w-1 h-1 rounded-full bg-primary" />
                {(TOOL_LABELS[tc.tool]?.[isAr ? 'ar' : 'en'] || tc.tool).replace('…', '')}
                {tc.duration_ms && <span className="text-muted-foreground">({tc.duration_ms}ms)</span>}
              </span>
            ))}
          </div>
        )}

        {/* Bubble */}
        <div className={`px-4 py-3 rounded-2xl text-sm leading-relaxed shadow-xs transition-all ${
          isUser
            ? 'bg-info text-white rounded-tr-sm'
            : 'bg-card border border-border text-foreground rounded-tl-sm ai-message-content'
        } ${isLatest && !isUser ? 'animate-fadeIn' : ''}`}>
          {isUser ? (
            <span className="whitespace-pre-wrap">{content}</span>
          ) : (
            <div
              className="ai-prose"
              dir={isAr ? 'rtl' : 'ltr'}
              dangerouslySetInnerHTML={{ __html: '<p class="ai-p">' + html + '</p>' }}
            />
          )}
        </div>
      </div>
    </div>
  );
};
