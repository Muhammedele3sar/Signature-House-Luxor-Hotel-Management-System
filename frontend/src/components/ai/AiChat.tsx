import React, { useState, useEffect, useRef } from 'react';
import { useApp } from '../../context/AppContext';
import { useAi } from '../../context/AiContext';
import { aiApi, SuggestedQuestion } from '../../services/aiApi';
import { AiMessageBubble } from './AiMessageBubble';
import { AiTypingIndicator } from './AiTypingIndicator';
import { AiSuggestedQuestions } from './AiSuggestedQuestions';
import { Send, Sparkles, RefreshCw, AlertCircle } from 'lucide-react';

export const AiChat: React.FC = () => {
  const { language } = useApp();
  const { messages, isTyping, toolCallStatus, sendMessage } = useAi();
  const [inputText, setInputText] = useState('');
  const [suggestions, setSuggestions] = useState<SuggestedQuestion[]>([]);
  const messagesEndRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLTextAreaElement>(null);
  const isAr = language === 'ar';

  useEffect(() => {
    aiApi.getSuggestedQuestions().then(setSuggestions).catch(() => {});
  }, [language]);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, isTyping, toolCallStatus]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!inputText.trim() || isTyping) return;
    const txt = inputText;
    setInputText('');
    sendMessage(txt);
  };

  const handleKeyDown = (e: React.KeyboardEvent<HTMLTextAreaElement>) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSubmit(e);
    }
  };

  const handleSelectSuggested = (text: string) => {
    sendMessage(text);
  };

  return (
    <div className="flex-1 flex flex-col h-full bg-background min-w-0">
      {/* Top Banner / Header */}
      <div className="h-14 border-b border-border bg-card px-4 sm:px-6 flex items-center justify-between shrink-0">
        <div className="flex items-center gap-2.5">
          <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-[#C69A39] to-[#E5C378] flex items-center justify-center font-black text-[#0B0F17] shadow-xs">
            ✦
          </div>
          <div>
            <div className="text-xs font-black text-foreground flex items-center gap-1.5">
              <span>SIGNATURE AI</span>
              <span className="text-[10px] font-semibold text-emerald-500 bg-emerald-500/10 border border-emerald-500/20 px-1.5 py-0.2 rounded-full">
                {isAr ? 'متصل بالبيانات الحية' : 'Live Connected'}
              </span>
            </div>
            <div className="text-[10px] text-muted-foreground truncate">
              {isAr ? 'مساعد العمليات الفندقية الذكي — سيجنتشر هاوس الأقصر' : 'Hotel Intelligence & Operations Assistant — Signature House Luxor'}
            </div>
          </div>
        </div>
      </div>

      {/* Message List */}
      <div className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
        {messages.length === 0 ? (
          <AiSuggestedQuestions questions={suggestions} onSelect={handleSelectSuggested} />
        ) : (
          messages.map((m, idx) => (
            <AiMessageBubble
              key={idx}
              role={m.role}
              content={m.content}
              thinking={m.thinking}
              toolCalls={m.tool_calls}
              isLatest={idx === messages.length - 1}
            />
          ))
        )}

        {isTyping && (
          <AiTypingIndicator
            toolLabel={
              toolCallStatus
                ? isAr
                  ? `جارٍ استدعاء أداة النظام: ${toolCallStatus.tool}`
                  : `Calling system tool: ${toolCallStatus.tool}`
                : undefined
            }
          />
        )}
        <div ref={messagesEndRef} />
      </div>

      {/* Input Area */}
      <div className="p-4 border-t border-border bg-card">
        <form onSubmit={handleSubmit} className="max-w-4xl mx-auto flex items-end gap-2 relative">
          <div className="flex-1 relative">
            <textarea
              ref={inputRef}
              rows={1}
              value={inputText}
              onChange={e => setInputText(e.target.value)}
              onKeyDown={handleKeyDown}
              disabled={isTyping}
              placeholder={
                isAr
                  ? 'اكتب سؤالك أو استفسارك الفندقي هنا... (Enter للإرسال، Shift+Enter لسطر جديد)'
                  : 'Ask about reservations, revenue, guests, or rooms... (Enter to send)'
              }
              className="w-full resize-none max-h-32 pms-input py-2.5 px-4 text-xs rounded-2xl bg-surface-secondary border border-border focus:border-primary outline-none transition-all pr-10 rtl:pr-4 rtl:pl-10"
              style={{ minHeight: '44px' }}
            />
          </div>

          <button
            type="submit"
            disabled={!inputText.trim() || isTyping}
            className="h-11 w-11 rounded-2xl pms-btn-primary flex items-center justify-center shrink-0 disabled:opacity-40 transition-all shadow-xs"
            title={isAr ? 'إرسال' : 'Send'}
          >
            <Send className="w-4 h-4 rtl:rotate-180" />
          </button>
        </form>
        <div className="text-[10px] text-center text-muted-foreground mt-2">
          {isAr
            ? 'يتعامل SIGNATURE AI مع قاعدة البيانات الحقيقية فقط ولا يؤلف أرقاماً أو حجوزات.'
            : 'SIGNATURE AI answers strictly using live operational database tools with verified RBAC.'}
        </div>
      </div>
    </div>
  );
};
