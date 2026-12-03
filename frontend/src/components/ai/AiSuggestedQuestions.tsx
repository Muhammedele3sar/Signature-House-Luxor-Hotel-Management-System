import React from 'react';
import { useApp } from '../../context/AppContext';
import { BarChart3, Calendar, CreditCard, BedDouble, TrendingUp, ArrowUpDown, LogOut, Search } from 'lucide-react';

interface SuggestedQuestion {
  text: string;
  icon: string;
}

interface AiSuggestedQuestionsProps {
  questions: SuggestedQuestion[];
  onSelect: (q: string) => void;
}

const ICON_MAP: Record<string, React.ComponentType<{ className?: string }>> = {
  chart:        BarChart3,
  arrivals:     Calendar,
  revenue:      CreditCard,
  payments:     CreditCard,
  rooms:        BedDouble,
  compare:      TrendingUp,
  departures:   LogOut,
  availability: BedDouble,
  search:       Search,
  default:      ArrowUpDown,
};

export const AiSuggestedQuestions: React.FC<AiSuggestedQuestionsProps> = ({ questions, onSelect }) => {
  const { language } = useApp();
  const isAr = language === 'ar';

  return (
    <div className="max-w-2xl mx-auto space-y-6 py-8 px-4">
      {/* Hero */}
      <div className="text-center space-y-3">
        <div className="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#C69A39] to-[#E5C378] flex items-center justify-center mx-auto shadow-lg shadow-primary/20">
          <span className="text-2xl font-black text-[#0B0F17]">✦</span>
        </div>
        <div>
          <h1 className="text-xl font-black text-foreground tracking-tight">
            {isAr ? 'SIGNATURE AI' : 'SIGNATURE AI'}
          </h1>
          <p className="text-sm text-muted-foreground mt-1">
            {isAr
              ? 'مساعدك الذكي لإدارة العمليات الفندقية — اسأل بالعربية أو الإنجليزية'
              : 'Your Hotel Intelligence & Operations Assistant — ask in Arabic or English'}
          </p>
        </div>
      </div>

      {/* Capability Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
        {[
          {
            icon: '🔍',
            titleAr: 'بحث ذكي',
            titleEn: 'Smart Search',
            descAr: 'ابحث في الحجوزات والنزلاء والغرف بلغة طبيعية',
            descEn: 'Search reservations, guests & rooms in natural language',
          },
          {
            icon: '📊',
            titleAr: 'تحليلات فندقية',
            titleEn: 'Hotel Analytics',
            descAr: 'إيرادات، إشغال، مقارنات بين الفترات',
            descEn: 'Revenue, occupancy, period comparisons',
          },
          {
            icon: '⚡',
            titleAr: 'تنبيهات فورية',
            titleEn: 'Instant Alerts',
            descAr: 'وصول اليوم، مستحقات، غرف تحتاج تنظيف',
            descEn: "Today's arrivals, balances due, dirty rooms",
          },
        ].map((card, i) => (
          <div key={i} className="pms-card p-4 text-center space-y-2 hover:border-primary/30 transition-all cursor-default">
            <div className="text-2xl">{card.icon}</div>
            <div className="text-sm font-bold text-foreground">{isAr ? card.titleAr : card.titleEn}</div>
            <div className="text-xs text-muted-foreground leading-relaxed">{isAr ? card.descAr : card.descEn}</div>
          </div>
        ))}
      </div>

      {/* Suggested Questions */}
      <div>
        <div className="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-3">
          {isAr ? 'جرّب هذه الأسئلة' : 'Try asking'}
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
          {questions.map((q, i) => {
            const Icon = ICON_MAP[q.icon] || ICON_MAP.default;
            return (
              <button
                key={i}
                onClick={() => onSelect(q.text)}
                className="flex items-center gap-2.5 px-3.5 py-3 rounded-xl text-xs font-semibold text-foreground bg-surface-secondary hover:bg-primary/5 hover:border-primary/20 border border-border transition-all text-start group"
              >
                <Icon className="w-3.5 h-3.5 text-primary shrink-0 group-hover:scale-110 transition-transform" />
                <span className="truncate">{q.text}</span>
              </button>
            );
          })}
        </div>
      </div>
    </div>
  );
};
