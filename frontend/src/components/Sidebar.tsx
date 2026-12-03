import React from 'react';
import { NavLink } from 'react-router-dom';
import { useApp } from '../context/AppContext';
import { ModuleKey } from '../types';
import {
  LayoutDashboard,
  Sparkles,
  CalendarDays,
  FileSpreadsheet,
  ConciergeBell,
  BedDouble,
  BookMarked,
  Users,
  CreditCard,
  Receipt,
  BarChart3,
  ShieldCheck,
  Settings,
  Network,
  Globe,
  X
} from 'lucide-react';

interface SidebarProps {
  mobileOpen?: boolean;
  onClose?: () => void;
}

export const Sidebar: React.FC<SidebarProps> = ({ mobileOpen = false, onClose }) => {
  const { t, language, hasPermission } = useApp();

  const navSections: {
    title: string;
    items: { key: ModuleKey; to: string; label: string; icon: React.ComponentType<{ className?: string }>; alwaysShow?: boolean }[];
  }[] = [
    {
      title: t.navSectionFrontDesk,
      items: [
        { key: 'dashboard', to: '/', label: t.navDashboard, icon: LayoutDashboard },
        { key: 'ai', to: '/ai', label: 'SIGNATURE AI ✦', icon: Sparkles, alwaysShow: true },
        { key: 'front_desk', to: '/front-desk', label: t.navFrontDesk, icon: ConciergeBell },
        { key: 'calendar', to: '/calendar', label: t.navCalendar, icon: CalendarDays },
        { key: 'daily_chart', to: '/daily-chart', label: t.navDailyChart, icon: FileSpreadsheet },
      ]
    },
    {
      title: t.navSectionUnitsGuests,
      items: [
        { key: 'rooms', to: '/rooms', label: t.navRooms, icon: BedDouble },
        { key: 'reservations', to: '/reservations', label: t.navReservations, icon: BookMarked },
        { key: 'guests', to: '/guests', label: t.navGuests, icon: Users },
      ]
    },
    {
      title: t.navSectionFinance,
      items: [
        { key: 'payments', to: '/payments', label: t.navPayments, icon: CreditCard },
        { key: 'expenses', to: '/expenses', label: t.navExpenses, icon: Receipt },
        { key: 'reports', to: '/reports', label: t.navReports, icon: BarChart3 },
        { key: 'channels', to: '/channels', label: t.navChannels, icon: Network },
      ]
    },
    {
      title: t.navSectionWebsite,
      items: [
        { key: 'website_management', to: '/website-management', label: t.navWebsiteManagement, icon: Globe },
      ]
    },
    {
      title: t.navSectionSystem,
      items: [
        { key: 'users', to: '/users', label: t.navUsers, icon: ShieldCheck },
        { key: 'settings', to: '/settings', label: t.navSettings, icon: Settings },
      ]
    }
  ];

  const visibleSections = navSections
    .map(section => ({
      ...section,
      items: section.items.filter(item => item.alwaysShow || hasPermission(item.key)),
    }))
    .filter(section => section.items.length > 0);

  const sidebarContent = (
    <aside
      aria-label={language === 'ar' ? 'القائمة الرئيسية' : 'Main Navigation'}
      className="w-64 h-full bg-[#0E131F] text-slate-300 flex flex-col shrink-0 border-r rtl:border-r-0 rtl:border-l border-[#C69A39]/20 select-none no-print transition-colors duration-200"
    >
      {/* Brand Header */}
      <div className="p-4 border-b border-[#C69A39]/20 bg-[#080B12] flex items-center justify-between gap-2">
        <div className="flex items-center gap-3 min-w-0">
          <div className="w-10 h-10 rounded-xl bg-white p-1 border border-[#C69A39]/40 shadow-[0_0_12px_rgba(198,154,57,0.25)] flex items-center justify-center shrink-0">
            <img
              src="/logo.jpg"
              alt="Signature House Luxor"
              className="w-full h-full object-contain"
            />
          </div>
          <div className="overflow-hidden">
            <div className="font-bold text-white text-sm tracking-tight truncate leading-tight">
              {language === 'ar' ? 'سيجنتشر هاوس' : 'Signature House'}
            </div>
            <div className="text-[11px] font-semibold text-[#DFB75A] tracking-wider uppercase mt-0.5">
              {language === 'ar' ? 'الأقصر — نظام PMS' : 'Luxor • PMS'}
            </div>
          </div>
        </div>

        {onClose && (
          <button
            type="button"
            onClick={onClose}
            aria-label={language === 'ar' ? 'إغلاق القائمة' : 'Close menu'}
            className="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
          >
            <X className="w-4 h-4" />
          </button>
        )}
      </div>

      {/* Navigation Sections */}
      <nav className="flex-1 overflow-y-auto p-3 space-y-4">
        {visibleSections.map((section, idx) => (
          <div key={idx} className="space-y-1">
            <div className="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">
              {section.title}
            </div>
            {section.items.map((item) => {
              const Icon = item.icon;
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.to === '/'}
                  onClick={() => onClose && onClose()}
                  className={({ isActive }) =>
                    `flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all ${
                      isActive
                        ? 'gold-gradient-bg text-[#0B0F17] font-extrabold shadow-[0_4px_16px_rgba(198,154,57,0.35)]'
                        : 'text-slate-400 hover:text-white hover:bg-white/5'
                    }`
                  }
                >
                  <Icon className="w-4 h-4 shrink-0" />
                  <span className="truncate">{item.label}</span>
                </NavLink>
              );
            })}
          </div>
        ))}
      </nav>

      {/* Footer Info */}
      <div className="p-3.5 border-t border-[#C69A39]/20 bg-[#080B12] text-xs">
        <div className="flex justify-between items-center mb-1">
          <span className="text-slate-400 text-[11px] font-medium">{t.managedUnits}</span>
          <span className="font-bold text-[#E5C378] bg-[#C69A39]/15 px-2 py-0.5 rounded-md text-[11px] border border-[#C69A39]/30 tabular-nums">
            25 {t.unitLabel}
          </span>
        </div>
        <div className="text-[10px] text-slate-500 font-mono flex items-center justify-between">
          <span>Africa/Cairo (UTC+2)</span>
          <span className="text-emerald-400 font-bold flex items-center gap-1">
            <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" /> {t.liveIndicator}
          </span>
        </div>
      </div>
    </aside>
  );

  return (
    <>
      {/* Desktop Static Sidebar */}
      <div className="hidden lg:flex h-full shrink-0">
        {sidebarContent}
      </div>

      {/* Mobile / Tablet Slide-over Drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden no-print" role="dialog" aria-modal="true">
          <div
            className="fixed inset-0 bg-black/60 backdrop-blur-xs"
            onClick={onClose}
            aria-hidden="true"
          />
          <div className="relative z-10 h-full">
            {sidebarContent}
          </div>
        </div>
      )}
    </>
  );
};
