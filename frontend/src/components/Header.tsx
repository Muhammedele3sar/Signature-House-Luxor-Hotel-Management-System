import React, { useState, useRef, useEffect } from 'react';
import { useApp } from '../context/AppContext';
import {
  Search,
  Languages,
  Bell,
  LogOut,
  ShieldCheck,
  ChevronDown,
  Sparkles,
  Menu
} from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { ThemeSwitcher } from './ThemeSwitcher';

interface HeaderProps {
  onOpenMobileMenu?: () => void;
}

export const Header: React.FC<HeaderProps> = ({ onOpenMobileMenu }) => {
  const { language, setLanguage, currentUser, currentRole, logout, hasPermission, systemSettings, t } = useApp();
  const navigate = useNavigate();

  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const timer = setInterval(() => setNow(new Date()), 1000);
    return () => clearInterval(timer);
  }, []);

  const [searchQuery, setSearchQuery] = useState('');
  const [showUserMenu, setShowUserMenu] = useState(false);
  const [showNotifications, setShowNotifications] = useState(false);
  const [unreadCount, setUnreadCount] = useState(3);

  const userMenuRef = useRef<HTMLDivElement>(null);
  const notifMenuRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (userMenuRef.current && !userMenuRef.current.contains(e.target as Node)) {
        setShowUserMenu(false);
      }
      if (notifMenuRef.current && !notifMenuRef.current.contains(e.target as Node)) {
        setShowNotifications(false);
      }
    };
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setShowUserMenu(false);
        setShowNotifications(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    document.addEventListener('keydown', handleKeyDown);
    return () => {
      document.removeEventListener('mousedown', handleClickOutside);
      document.removeEventListener('keydown', handleKeyDown);
    };
  }, []);

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (searchQuery.trim()) {
      navigate(`/reservations?q=${encodeURIComponent(searchQuery.trim())}`);
    }
  };

  const getRoleLabel = (role: string) => {
    if (language === 'ar') {
      switch (role) {
        case 'ADMIN': return 'مدير النظام';
        case 'MANAGER': return 'مدير العمليات';
        case 'RECEPTIONIST': return 'موظف الاستقبال';
        default: return 'مدير النظام';
      }
    }
    switch (role) {
      case 'ADMIN': return 'Administrator';
      case 'MANAGER': return 'Operations Manager';
      case 'RECEPTIONIST': return 'Receptionist';
      default: return 'Administrator';
    }
  };

  const getAvatarLetter = () => {
    if (currentUser?.name) return currentUser.name[0].toUpperCase();
    switch (currentRole) {
      case 'ADMIN': return 'A';
      case 'MANAGER': return 'M';
      case 'RECEPTIONIST': return 'R';
      default: return 'A';
    }
  };

  const notifications = [
    { id: 1, title: 'حجز جديد وارد #SHL-0102', time: 'منذ 5 دقائق', desc: 'تأكيد حجز الوحدة 102 — أحمد السيد', dot: 'bg-info' },
    { id: 2, title: 'موعد تسجيل مغادرة اليوم', time: 'منذ 30 دقيقة', desc: 'الوحدة 301 — جان بيير جاهز للمغادرة', dot: 'bg-warning' },
    { id: 3, title: 'دفعة نقدية جديدة', time: 'منذ ساعة', desc: 'تم تحصيل 3,600 ج.م في الخزينة', dot: 'bg-success' },
  ];

  return (
    <header className="h-16 bg-card border-b border-border px-4 sm:px-6 flex items-center justify-between gap-3 no-print transition-colors duration-200 shrink-0 relative z-30 shadow-xs">

      {/* ===== LEFT: Mobile Menu Button + Search Bar ===== */}
      <div className="flex items-center gap-2.5 flex-1 min-w-0">
        {onOpenMobileMenu && (
          <button
            type="button"
            onClick={onOpenMobileMenu}
            aria-label={language === 'ar' ? 'فتح القائمة' : 'Open navigation menu'}
            className="lg:hidden p-2 rounded-xl text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-colors shrink-0"
          >
            <Menu className="w-5 h-5" />
          </button>
        )}

        <form onSubmit={handleSearchSubmit} className="relative w-full max-w-xs md:max-w-sm">
          <Search className="w-3.5 h-3.5 absolute left-3 rtl:left-auto rtl:right-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
          <input
            type="search"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            aria-label={t.searchSystemPlaceholder}
            placeholder={t.searchSystemPlaceholder}
            className="w-full h-9 pl-9 pr-4 rtl:pr-9 rtl:pl-4 text-xs rounded-xl bg-surface-secondary border border-border focus:border-primary outline-none text-foreground placeholder:text-muted-foreground transition-all"
          />
        </form>
      </div>

      {/* ===== RIGHT: Controls ===== */}
      <div className="flex items-center gap-2 shrink-0">

        {/* Language Toggle */}
        <button
          type="button"
          onClick={() => setLanguage(language === 'en' ? 'ar' : 'en')}
          aria-label={language === 'ar' ? 'Switch to English' : 'التحويل للعربية'}
          className="p-2 rounded-xl text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-all"
          title={language === 'ar' ? 'Switch to English' : 'التحويل للعربية'}
        >
          <Languages className="w-4 h-4" />
        </button>

        {/* 3-Mode Theme Switcher (Light / Dark / System) */}
        <ThemeSwitcher compact />

        {/* Divider */}
        <div className="hidden sm:block w-px h-6 bg-border mx-0.5" />

        {/* Notification Bell */}
        <div className="relative" ref={notifMenuRef}>
          <button
            type="button"
            onClick={() => { setShowNotifications(v => !v); setUnreadCount(0); }}
            aria-expanded={showNotifications}
            aria-haspopup="true"
            aria-label={language === 'ar' ? 'الإشعارات' : 'Notifications'}
            className="p-2 rounded-xl text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-all relative"
            title={language === 'ar' ? 'الإشعارات' : 'Notifications'}
          >
            <Bell className="w-4 h-4" />
            {unreadCount > 0 && (
              <span className="absolute top-1 right-1 rtl:right-auto rtl:left-1 min-w-[16px] h-4 rounded-full bg-danger text-white text-[9px] font-black flex items-center justify-center px-1 leading-none shadow-xs tabular-nums">
                {unreadCount}
              </span>
            )}
          </button>

          {showNotifications && (
            <div className="absolute top-11 right-0 rtl:right-auto rtl:left-0 w-80 bg-popover text-popover-foreground rounded-2xl shadow-2xl border border-border overflow-hidden z-50">
              <div className="flex items-center justify-between px-4 py-3 border-b border-border bg-surface-secondary">
                <span className="font-bold text-xs text-foreground flex items-center gap-1.5">
                  <Sparkles className="w-3.5 h-3.5 text-primary" />
                  {t.notifTitle}
                </span>
                <span className="text-[10px] text-muted-foreground">{t.notifToday}</span>
              </div>
              <div className="divide-y divide-border/60">
                {notifications.map(n => (
                  <div key={n.id} className="px-4 py-3 hover:bg-surface-secondary/60 transition-colors cursor-pointer">
                    <div className="flex items-start gap-2.5">
                      <span className={`w-1.5 h-1.5 rounded-full mt-1.5 shrink-0 ${n.dot}`} />
                      <div className="flex-1 min-w-0">
                        <div className="flex justify-between items-start gap-1">
                          <span className="text-xs font-bold text-foreground leading-tight truncate">{n.title}</span>
                          <span className="text-[10px] text-muted-foreground shrink-0 whitespace-nowrap">{n.time}</span>
                        </div>
                        <div className="text-[11px] text-muted-foreground mt-0.5 leading-relaxed">{n.desc}</div>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
              <div className="px-4 py-2.5 border-t border-border bg-surface-secondary/40">
                <button
                  type="button"
                  onClick={() => { setShowNotifications(false); navigate('/reservations'); }}
                  className="w-full text-center text-[11px] font-bold text-primary hover:underline transition-colors"
                >
                  {t.notifViewAll}
                </button>
              </div>
            </div>
          )}
        </div>

        {systemSettings.showHeaderDateTime !== false && (
          <div className="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface-secondary border border-border text-xs font-semibold text-foreground tabular-nums">
            <span>
              {now.toLocaleDateString(language === 'ar' ? 'ar-EG' : 'en-GB', {
                weekday: 'short',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
              })}
            </span>
            <span className="text-muted-foreground">•</span>
            <span className="text-primary font-bold">
              {now.toLocaleTimeString(language === 'ar' ? 'ar-EG' : 'en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
              })}
            </span>
          </div>
        )}

        {/* Divider */}
        <div className="hidden sm:block w-px h-6 bg-border mx-0.5" />

        {/* User Avatar Pill */}
        <div className="relative" ref={userMenuRef}>
          <button
            type="button"
            onClick={() => setShowUserMenu(v => !v)}
            aria-expanded={showUserMenu}
            aria-haspopup="menu"
            className="flex items-center gap-2 py-1 px-1.5 rounded-xl hover:bg-surface-secondary transition-all"
          >
            <div className="w-8 h-8 rounded-full bg-info text-white flex items-center justify-center font-black text-sm shadow-xs shrink-0">
              {getAvatarLetter()}
            </div>
            <div className="hidden md:flex flex-col items-start leading-tight">
              <span className="text-xs font-bold text-foreground truncate max-w-[100px]">
                {currentUser?.name?.split(' ')[0] || 'Admin'}
              </span>
              <span className="text-[10px] text-muted-foreground truncate max-w-[100px]">
                {getRoleLabel(currentRole)}
              </span>
            </div>
            <ChevronDown className={`w-3 h-3 text-muted-foreground transition-transform ${showUserMenu ? 'rotate-180' : ''}`} />
          </button>

          {showUserMenu && (
            <div
              role="menu"
              className="absolute top-11 right-0 rtl:right-auto rtl:left-0 w-56 bg-popover text-popover-foreground rounded-2xl shadow-2xl border border-border overflow-hidden z-50"
            >
              <div className="p-3.5 border-b border-border bg-surface-secondary">
                <div className="flex items-center gap-2.5">
                  <div className="w-9 h-9 rounded-full bg-info text-white flex items-center justify-center font-black text-sm shrink-0">
                    {getAvatarLetter()}
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-bold text-foreground truncate">{currentUser?.name || 'Admin'}</div>
                    <div className="text-[11px] text-muted-foreground truncate">{currentUser?.email || 'admin@signatureluxor.com'}</div>
                  </div>
                </div>
                <div className="mt-2">
                  <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-info/10 text-info border border-info/20">
                    <ShieldCheck className="w-3 h-3" />
                    {getRoleLabel(currentRole)}
                  </span>
                </div>
              </div>

              <div className="p-1.5 space-y-0.5">
                {hasPermission('settings') && (
                  <button
                    type="button"
                    role="menuitem"
                    onClick={() => { setShowUserMenu(false); navigate('/settings'); }}
                    className="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-foreground hover:bg-surface-secondary transition-colors text-xs font-semibold"
                  >
                    <ShieldCheck className="w-4 h-4 text-info" />
                    <span>{t.accountSettings}</span>
                  </button>
                )}

                {hasPermission('users') && (
                  <button
                    type="button"
                    role="menuitem"
                    onClick={() => { setShowUserMenu(false); navigate('/users'); }}
                    className="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-foreground hover:bg-surface-secondary transition-colors text-xs font-semibold"
                  >
                    <Bell className="w-4 h-4 text-primary" />
                    <span>{t.staffManagement}</span>
                  </button>
                )}

                <div className="border-t border-border pt-1 mt-1">
                  <button
                    type="button"
                    role="menuitem"
                    onClick={() => { setShowUserMenu(false); logout(); }}
                    className="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-danger hover:bg-danger/10 transition-colors text-xs font-bold"
                  >
                    <LogOut className="w-4 h-4" />
                    <span>{t.logout}</span>
                  </button>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </header>
  );
};
