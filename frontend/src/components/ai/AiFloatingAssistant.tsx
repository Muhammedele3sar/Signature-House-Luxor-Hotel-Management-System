import React, { useState } from 'react';
import { useApp } from '../../context/AppContext';
import { Sparkles, X, MessageSquare, ArrowUpRight } from 'lucide-react';
import { useNavigate, useLocation } from 'react-router-dom';
import { AiChat } from './AiChat';
import { AiProvider } from '../../context/AiContext';

export const AiFloatingAssistant: React.FC = () => {
  const [isOpen, setIsOpen] = useState(false);
  const { language, currentUser } = useApp();
  const navigate = useNavigate();
  const location = useLocation();
  const isAr = language === 'ar';

  // Do not show on the dedicated full /ai page
  if (location.pathname === '/ai') {
    return null;
  }

  return (
    <div className="fixed bottom-6 right-6 rtl:right-auto rtl:left-6 z-50 no-print flex flex-col items-end rtl:items-start">
      {/* Floating Chat Window Modal */}
      {isOpen && (
        <div className="mb-3 w-[92vw] sm:w-[420px] h-[550px] max-h-[80vh] rounded-3xl bg-card border border-[#C69A39]/30 shadow-2xl flex flex-col overflow-hidden animate-fadeIn backdrop-blur-md">
          {/* Header */}
          <div className="h-12 bg-[#0E131F] border-b border-[#C69A39]/20 px-4 flex items-center justify-between text-white shrink-0">
            <div className="flex items-center gap-2">
              <div className="w-6 h-6 rounded-lg bg-gradient-to-br from-[#C69A39] to-[#E5C378] flex items-center justify-center font-black text-black text-xs">
                ✦
              </div>
              <span className="font-black text-xs tracking-tight text-white">SIGNATURE AI</span>
            </div>

            <div className="flex items-center gap-1">
              <button
                type="button"
                onClick={() => {
                  setIsOpen(false);
                  navigate('/ai');
                }}
                className="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
                title={isAr ? 'فتح في صفحة كاملة' : 'Open full page'}
              >
                <ArrowUpRight className="w-3.5 h-3.5" />
              </button>
              <button
                type="button"
                onClick={() => setIsOpen(false)}
                className="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
                title={isAr ? 'إغلاق' : 'Close'}
              >
                <X className="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          {/* Embedded AiChat Body */}
          <div className="flex-1 overflow-hidden">
            <AiProvider>
              <AiChat />
            </AiProvider>
          </div>
        </div>
      )}

      {/* Floating Trigger Button (FAB) */}
      <button
        type="button"
        onClick={() => setIsOpen(v => !v)}
        className="group flex items-center gap-2.5 px-4 py-3 rounded-full gold-gradient-bg text-[#0B0F17] font-extrabold shadow-xl hover:shadow-[0_8px_25px_rgba(198,154,57,0.45)] hover:scale-105 active:scale-95 transition-all duration-200 border border-[#E5C378]/50"
        title={isAr ? 'المساعد الذكي SIGNATURE AI' : 'SIGNATURE AI Assistant'}
        aria-label="SIGNATURE AI"
      >
        <span className="relative flex items-center justify-center">
          <Sparkles className="w-5 h-5 animate-spin-slow" />
          <span className="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
        </span>
        <span className="text-xs tracking-tight font-black uppercase">
          {isOpen ? (isAr ? 'إغلاق' : 'Close') : 'SIGNATURE AI'}
        </span>
      </button>
    </div>
  );
};
