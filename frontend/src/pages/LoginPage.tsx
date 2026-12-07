import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Mail, Eye, EyeOff, Globe, AlertCircle, ShieldCheck, KeyRound, Sparkles } from 'lucide-react';
import { ThemeSwitcher } from '../components/ThemeSwitcher';

export const LoginPage: React.FC = () => {
  const { loginWithCredentials, language, setLanguage, t } = useApp();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(false);

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setIsLoading(true);
    // Slight delay for UX
    await new Promise(resolve => setTimeout(resolve, 400));
    const res = loginWithCredentials(email, password);
    setIsLoading(false);
    if (!res.success) {
      setError(res.error || 'فشل تسجيل الدخول');
    }
  };

  const handleFillDemo = (demoEmail: string) => {
    setEmail(demoEmail);
    setPassword('password123');
    setError(null);
  };

  const demoAccounts = import.meta.env.DEV ? [
    {
      email: 'admin@signatureluxor.com',
      label: language === 'ar' ? 'مدير النظام' : 'Admin',
      sublabel: language === 'ar' ? 'صلاحيات كاملة' : 'Full Access',
      color: 'text-purple-600 dark:text-purple-400',
      bg: 'bg-purple-50 dark:bg-purple-950/40',
      border: 'border-purple-200 dark:border-purple-800',
    },
    {
      email: 'manager@signatureluxor.com',
      label: language === 'ar' ? 'مدير العمليات' : 'Manager',
      sublabel: language === 'ar' ? 'عمليات + مالية' : 'Ops + Finance',
      color: 'text-blue-600 dark:text-blue-400',
      bg: 'bg-blue-50 dark:bg-blue-950/40',
      border: 'border-blue-200 dark:border-blue-800',
    },
    {
      email: 'reception@signatureluxor.com',
      label: language === 'ar' ? 'الاستقبال' : 'Reception',
      sublabel: language === 'ar' ? 'تسجيل الوصول' : 'Front Desk',
      color: 'text-amber-600 dark:text-amber-400',
      bg: 'bg-amber-50 dark:bg-amber-950/40',
      border: 'border-amber-200 dark:border-amber-800',
    },
  ] : [];

  return (
    <div className="min-h-screen w-screen bg-slate-100 dark:bg-[#070A10] flex flex-col font-sans select-none transition-colors duration-300">
      
      {/* ===== TOP BAR ===== */}
      <header className="px-6 py-4 flex items-center justify-between shrink-0">
        {/* Left: Controls */}
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setLanguage(language === 'en' ? 'ar' : 'en')}
            className="flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 shadow-xs hover:border-[#C69A39] transition-all"
          >
            <Globe className="w-3.5 h-3.5 text-[#C69A39]" />
            <span>{language === 'en' ? 'العربية' : 'English'}</span>
          </button>

          <ThemeSwitcher compact />
        </div>

        {/* Right: Brand */}
        <div className="flex items-center gap-2.5">
          <span className="hidden sm:block font-extrabold text-sm text-slate-800 dark:text-slate-100">
            {language === 'ar' ? 'سيجنتشر هاوس الأقصر' : 'Signature House Luxor'}
          </span>
          <div className="w-9 h-9 rounded-xl bg-white dark:bg-slate-900 p-1 border border-slate-200 dark:border-slate-700 shadow-xs flex items-center justify-center">
            <img src="/logo.jpg" alt="Logo" className="w-full h-full object-contain" onError={(e) => { (e.target as HTMLImageElement).style.display = 'none'; }} />
          </div>
        </div>
      </header>

      {/* ===== MAIN LOGIN CARD ===== */}
      <main className="flex-1 flex items-center justify-center p-4 pb-8">
        <div className="w-full max-w-3xl bg-white dark:bg-[#0D1117] rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800/80 overflow-hidden flex flex-col md:flex-row transition-colors">

          {/* ========== LEFT: Form ========== */}
          <div className="flex-1 p-7 sm:p-10 flex flex-col justify-between">
            <div>
              {/* Logo + Title */}
              <div className="flex items-center gap-3 mb-7">
                <div className="w-12 h-12 rounded-2xl bg-white dark:bg-slate-900 p-1.5 border border-[#C69A39]/30 shadow-sm flex items-center justify-center shrink-0">
                  <img src="/logo.jpg" alt="Signature House" className="w-full h-full object-contain" onError={(e) => {
                    const el = e.target as HTMLImageElement;
                    el.style.display = 'none';
                    el.parentElement!.innerHTML = '<span class="text-[#C69A39] font-black text-lg">S</span>';
                  }} />
                </div>
                <div>
                  <h2 className="text-xl font-black text-slate-900 dark:text-white tracking-tight leading-tight">
                    {t.welcomeBack}
                  </h2>
                  <p className="text-xs text-slate-400 mt-0.5 font-medium">
                    {t.smartPmsSubtitle}
                  </p>
                </div>
              </div>

              {/* Error Alert */}
              {error && (
                <div className="mb-5 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs flex items-center gap-2 font-semibold">
                  <AlertCircle className="w-4 h-4 shrink-0" />
                  <span>{error}</span>
                </div>
              )}

              {/* Form */}
              <form onSubmit={handleLogin} className="space-y-4">
                {/* Email */}
                <div>
                  <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 rtl:text-right ltr:text-left">
                    {t.workEmailLabel}
                  </label>
                  <div className="relative">
                    <input
                      type="email"
                      required
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      placeholder="name@signatureluxor.com"
                      className="w-full h-11 px-4 pr-10 rtl:pr-4 rtl:pl-10 text-xs bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl outline-none focus:border-[#C69A39] focus:ring-2 focus:ring-[#C69A39]/10 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600 transition-all"
                    />
                    <Mail className="w-4 h-4 absolute right-3.5 rtl:right-auto rtl:left-3.5 top-3.5 text-slate-400" />
                  </div>
                </div>

                {/* Password */}
                <div>
                  <div className="flex items-center justify-between mb-1.5 rtl:flex-row-reverse">
                    <label className="text-xs font-bold text-slate-700 dark:text-slate-300">
                      {t.passwordLabel}
                    </label>
                    <span className="text-[11px] font-semibold text-[#C69A39] hover:text-[#A47B25] cursor-pointer transition-colors">
                      {t.forgotPassword}
                    </span>
                  </div>
                  <div className="relative">
                    <input
                      type={showPassword ? 'text' : 'password'}
                      required
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      placeholder="••••••••••"
                      className="w-full h-11 px-4 pr-10 rtl:pr-4 rtl:pl-10 text-xs bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl outline-none focus:border-[#C69A39] focus:ring-2 focus:ring-[#C69A39]/10 text-slate-900 dark:text-white font-mono placeholder-slate-400 dark:placeholder-slate-600 transition-all"
                    />
                    <button
                      type="button"
                      onClick={() => setShowPassword(v => !v)}
                      className="absolute right-3.5 rtl:right-auto rtl:left-3.5 top-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors"
                    >
                      {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                    </button>
                  </div>
                </div>

                {/* Remember Me */}
                <div className="flex items-center gap-2 rtl:flex-row-reverse">
                  <input
                    type="checkbox"
                    id="remember"
                    checked={rememberMe}
                    onChange={(e) => setRememberMe(e.target.checked)}
                    className="w-4 h-4 rounded border-slate-300 text-[#C69A39] focus:ring-[#C69A39] cursor-pointer"
                  />
                  <label htmlFor="remember" className="text-xs text-slate-500 dark:text-slate-400 cursor-pointer font-medium">
                    {t.rememberMe}
                  </label>
                </div>

                {/* Submit Button */}
                <button
                  type="submit"
                  disabled={isLoading}
                  className="w-full h-11 mt-1 gold-gradient-bg text-black font-black text-xs rounded-xl shadow-md transition-all flex items-center justify-center gap-2 hover:opacity-90 active:scale-[0.99] disabled:opacity-70"
                >
                  {isLoading ? (
                    <svg className="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <circle cx="12" cy="12" r="10" strokeOpacity="0.3" />
                      <path d="M12 2a10 10 0 0 1 10 10" />
                    </svg>
                  ) : (
                    <KeyRound className="w-4 h-4" />
                  )}
                  <span>{isLoading ? t.verifying : t.signInBtn}</span>
                </button>
              </form>
            </div>

            {/* Quick Demo Buttons */}
            <div className="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
              <div className="flex items-center gap-1.5 mb-3">
                <Sparkles className="w-3.5 h-3.5 text-[#C69A39]" />
                <span className="text-[11px] text-slate-400 font-medium">
                  {t.quickDemoAccess}
                </span>
              </div>
              <div className="grid grid-cols-3 gap-2">
                {demoAccounts.map(acc => (
                  <button
                    key={acc.email}
                    type="button"
                    onClick={() => handleFillDemo(acc.email)}
                    className={`p-2 rounded-xl border ${acc.bg} ${acc.border} text-center transition-all hover:scale-[1.02] active:scale-100`}
                  >
                    <div className={`text-[11px] font-black ${acc.color}`}>{acc.label}</div>
                    <div className="text-[10px] text-slate-400 mt-0.5">{acc.sublabel}</div>
                  </button>
                ))}
              </div>
            </div>
          </div>

          {/* ========== RIGHT: Welcome Panel ========== */}
          <div className="md:w-[46%] bg-gradient-to-br from-[#FBF6EE] via-[#F5F7FA] to-[#EDF0F5] dark:from-[#0A0E18] dark:via-[#0F1623] dark:to-[#0A0E18] p-7 sm:p-10 flex flex-col justify-between border-t md:border-t-0 md:border-l rtl:md:border-l-0 rtl:md:border-r border-slate-200/80 dark:border-slate-800/60 relative overflow-hidden">
            
            {/* Top Version Pill */}
            <div>
              <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#C69A39]/12 text-[#A47B25] dark:text-[#DFB75A] border border-[#C69A39]/25">
                <ShieldCheck className="w-3 h-3" />
                v1.0.0 Stable
              </span>
            </div>

            {/* Central Content */}
            <div className="my-auto py-6">
              <div className="mb-3">
                <span className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">
                  {language === 'ar' ? 'بوابة الوصول الآمن' : 'Secure Access Portal'}
                </span>
              </div>
              <h2 className="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white leading-tight">
                {language === 'ar' ? 'أهلاً بك في' : 'Welcome to'}
              </h2>
              <div className="text-xl sm:text-2xl font-black text-[#B08A2E] dark:text-[#DFB75A] mt-1 leading-tight">
                {language === 'ar' ? 'سيجنتشر هاوس' : 'Signature House'}
              </div>
              <div className="text-xl sm:text-2xl font-black text-[#C69A39] dark:text-[#E5C378]">
                {language === 'ar' ? 'الأقصر' : 'Luxor'}
              </div>

              <p className="text-xs text-slate-500 dark:text-slate-400 mt-5 leading-6 max-w-xs">
                {language === 'ar'
                  ? 'نقود عمليات الضيافة الفندقية وإدارة الـ 25 وحدة بكفاءة أعلى عبر منصة موحدة لإدارة الحجوزات والتحصيل المالي.'
                  : 'Powering hospitality operations for 25 luxury units with unified reservations, payments, and double-booking prevention.'}
              </p>

              {/* Stats */}
              <div className="mt-6 grid grid-cols-3 gap-2">
                {[
                  { val: '25', label: language === 'ar' ? 'وحدة فندقية' : 'Luxury Units' },
                  { val: '3', label: language === 'ar' ? 'طوابق' : 'Floors' },
                  { val: '24/7', label: language === 'ar' ? 'مراقبة' : 'Monitoring' },
                ].map((s, i) => (
                  <div key={i} className="bg-white/60 dark:bg-slate-900/40 rounded-xl p-2.5 border border-slate-200/60 dark:border-slate-800/60 text-center">
                    <div className="text-base font-black text-[#C69A39] dark:text-[#DFB75A]">{s.val}</div>
                    <div className="text-[10px] text-slate-500 dark:text-slate-400 font-medium mt-0.5 leading-tight">{s.label}</div>
                  </div>
                ))}
              </div>
            </div>

            {/* Footer */}
            <div className="flex justify-between items-center text-[11px] text-slate-400 pt-4 border-t border-slate-200/60 dark:border-slate-700/40">
              <span>{t.allRightsReserved}</span>
              <span>Signature House Luxor © 2026</span>
            </div>
          </div>

        </div>
      </main>

      {/* Bottom Footer */}
      <footer className="px-6 py-3 text-center text-[11px] text-slate-400 shrink-0">
        <span>{t.loginFooterUnits}</span>
      </footer>
    </div>
  );
};
