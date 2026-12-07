import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { CurrencyCode } from '../types';
import { Building, Clock, DollarSign, Palette, Receipt, CheckCircle2, Bot, Sparkles, KeyRound, AlertTriangle, RotateCcw, ShieldAlert, Loader2 } from 'lucide-react';
import { ThemeSwitcher } from '../components/ThemeSwitcher';

const CURRENCIES: { code: CurrencyCode; labelAr: string; labelEn: string }[] = [
  { code: 'EGP', labelAr: 'الجنيه المصري (EGP)', labelEn: 'Egyptian Pound (EGP)' },
  { code: 'USD', labelAr: 'الدولار الأمريكي (USD)', labelEn: 'US Dollar (USD)' },
  { code: 'EUR', labelAr: 'اليورو الأوروبي (EUR)', labelEn: 'Euro (EUR)' },
  { code: 'GBP', labelAr: 'الجنيه الإسترليني (GBP)', labelEn: 'British Pound (GBP)' },
  { code: 'SAR', labelAr: 'الريال السعودي (SAR)', labelEn: 'Saudi Riyal (SAR)' },
];

export const SettingsPage: React.FC = () => {
  const { t, language, systemSettings, updateSystemSettings, resetSystemData } = useApp();
  const [draft, setDraft] = useState(systemSettings);
  const [savedToast, setSavedToast] = useState(false);
  const [showResetModal, setShowResetModal] = useState(false);
  const [confirmInput, setConfirmInput] = useState('');
  const [isResetting, setIsResetting] = useState(false);
  const [resetSuccess, setResetSuccess] = useState(false);

  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();
    updateSystemSettings(draft);
    setSavedToast(true);
    setTimeout(() => setSavedToast(false), 2500);
  };

  const handlePerformReset = async () => {
    if (confirmInput !== 'تصفير' && confirmInput.toLowerCase() !== 'reset') return;
    setIsResetting(true);
    try {
      await resetSystemData();
      setIsResetting(false);
      setShowResetModal(false);
      setConfirmInput('');
      setResetSuccess(true);
      setTimeout(() => setResetSuccess(false), 4000);
    } catch {
      setIsResetting(false);
    }
  };

  return (
    <div className="space-y-6 max-w-4xl">
      <div className="pms-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-foreground tracking-tight">
            {t.settingsTitle}
          </h2>
          <p className="text-xs text-muted-foreground mt-1">
            {t.settingsSubtitle}
          </p>
        </div>
        {savedToast && (
          <div className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold">
            <CheckCircle2 className="w-4 h-4" />
            <span>{language === 'ar' ? 'تم حفظ الإعدادات بنجاح' : 'Settings saved'}</span>
          </div>
        )}
      </div>

      <form onSubmit={handleSave} className="pms-card p-6 space-y-6 text-xs">
        {/* Theme & Appearance */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-border">
          <div>
            <h3 className="font-bold text-foreground text-sm flex items-center gap-2">
              <Palette className="w-4 h-4 text-primary" />
              <span>{t.systemAppearanceTitle}</span>
            </h3>
            <p className="text-muted-foreground mt-1">
              {t.systemAppearanceDesc}
            </p>
          </div>
          <ThemeSwitcher />
        </div>

        {/* Property Identity */}
        <div>
          <h3 className="font-bold text-foreground text-sm mb-3 flex items-center gap-2">
            <Building className="w-4 h-4 text-primary" />
            <span>{t.propertyInfoTitle}</span>
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-foreground font-bold mb-1">{t.propertyCommercialName}</label>
              <input
                type="text"
                value={draft.propertyName}
                onChange={(e) => setDraft({ ...draft, propertyName: e.target.value })}
                className="pms-input p-2.5 font-medium"
                required
              />
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">{t.physicalLocation}</label>
              <input
                type="text"
                value={draft.location}
                onChange={(e) => setDraft({ ...draft, location: e.target.value })}
                className="pms-input p-2.5"
                required
              />
            </div>
          </div>
        </div>

        {/* Multi-Currency & Exchange Rates */}
        <div className="pt-4 border-t border-border">
          <h3 className="font-bold text-foreground text-sm mb-3 flex items-center gap-2">
            <DollarSign className="w-4 h-4 text-primary" />
            <span>{t.currencyTimezoneTitle}</span>
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
              <label className="block text-foreground font-bold mb-1">{t.defaultCurrency}</label>
              <select
                value={draft.defaultCurrency}
                onChange={(e) => setDraft({ ...draft, defaultCurrency: e.target.value as CurrencyCode })}
                className="pms-input p-2.5 font-bold"
              >
                {CURRENCIES.map(c => (
                  <option key={c.code} value={c.code}>
                    {language === 'ar' ? c.labelAr : c.labelEn}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">{t.operationalTimezone}</label>
              <input
                type="text"
                readOnly
                value="Africa/Cairo (UTC+2)"
                className="pms-input p-2.5 font-mono opacity-80"
              />
            </div>
          </div>

          <div className="bg-surface-secondary/60 p-3.5 rounded-xl border border-border">
            <div className="font-bold text-foreground mb-2">
              {language === 'ar' ? 'أسعار الصرف مقابل الجنيه المصري (EGP):' : 'Exchange Rates (1 Unit = X EGP):'}
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
              {CURRENCIES.filter(c => c.code !== 'EGP').map(c => (
                <div key={c.code}>
                  <label className="block text-[11px] text-muted-foreground font-bold mb-1">{c.code}</label>
                  <input
                    type="number"
                    step="0.01"
                    min="0.1"
                    value={draft.exchangeRates[c.code]}
                    onChange={(e) =>
                      setDraft({
                        ...draft,
                        exchangeRates: { ...draft.exchangeRates, [c.code]: Number(e.target.value) || 1 }
                      })
                    }
                    className="pms-input p-2 font-mono text-xs"
                  />
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* VAT & Tax Registration */}
        <div className="pt-4 border-t border-border">
          <h3 className="font-bold text-foreground text-sm mb-3 flex items-center gap-2">
            <Receipt className="w-4 h-4 text-primary" />
            <span>{language === 'ar' ? 'ضريبة القيمة المضافة والسجل الضريبي' : 'VAT & Tax Registration'}</span>
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="flex items-center gap-3 p-3 rounded-xl bg-surface-secondary/60 border border-border">
              <input
                type="checkbox"
                id="vatEnabled"
                checked={draft.vatEnabled}
                onChange={(e) => setDraft({ ...draft, vatEnabled: e.target.checked })}
                className="w-4 h-4 rounded border-border text-primary focus:ring-primary cursor-pointer"
              />
              <label htmlFor="vatEnabled" className="font-bold text-foreground cursor-pointer">
                {language === 'ar' ? 'تفعيل ضريبة القيمة المضافة على الفاتورة' : 'Enable VAT on Invoices'}
              </label>
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">
                {language === 'ar' ? 'نسبة الضريبة (%)' : 'VAT Rate (%)'}
              </label>
              <input
                type="number"
                min="0"
                max="100"
                step="0.5"
                value={draft.vatRate}
                onChange={(e) => setDraft({ ...draft, vatRate: Number(e.target.value) || 0 })}
                className="pms-input p-2.5 font-mono"
              />
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">
                {language === 'ar' ? 'رقم السجل الضريبي' : 'Tax Registration No.'}
              </label>
              <input
                type="text"
                value={draft.taxRegistrationNumber}
                onChange={(e) => setDraft({ ...draft, taxRegistrationNumber: e.target.value })}
                placeholder="310-482-910"
                className="pms-input p-2.5 font-mono"
              />
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">
                {language === 'ar' ? 'رقم السجل التجاري' : 'Commercial Register No.'}
              </label>
              <input
                type="text"
                value={draft.commercialRegisterNumber}
                onChange={(e) => setDraft({ ...draft, commercialRegisterNumber: e.target.value })}
                placeholder="CR-48291-LXR"
                className="pms-input p-2.5 font-mono"
              />
            </div>
          </div>
        </div>

        {/* Check-In / Check-Out Policy */}
        <div className="pt-4 border-t border-border">
          <h3 className="font-bold text-foreground text-sm mb-3 flex items-center gap-2">
            <Clock className="w-4 h-4 text-primary" />
            <span>{t.timingsTitle}</span>
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-foreground font-bold mb-1">{t.standardCheckIn}</label>
              <input
                type="time"
                value={draft.checkInTime}
                onChange={(e) => setDraft({ ...draft, checkInTime: e.target.value })}
                className="pms-input p-2.5 tabular-nums"
              />
            </div>
            <div className="sm:col-span-2 flex items-center justify-between p-3 rounded-xl bg-surface-secondary border border-border">
              <div>
                <div className="text-xs font-bold text-foreground">
                  {language === 'ar' ? 'إظهار التاريخ والساعة الحية في الهيدر' : 'Show Live Date & Clock in Header'}
                </div>
                <div className="text-[11px] text-muted-foreground">
                  {language === 'ar' ? 'عرض تاريخ اليوم والوقت الحالي بشكل مباشر في الشريط العلوي' : 'Display current date and live clock in the top header bar'}
                </div>
              </div>
              <input
                type="checkbox"
                checked={draft.showHeaderDateTime !== false}
                onChange={(e) => setDraft({ ...draft, showHeaderDateTime: e.target.checked })}
                className="w-4 h-4 accent-primary cursor-pointer"
              />
            </div>
            <div>
              <label className="block text-foreground font-bold mb-1">{t.standardCheckOut}</label>
              <input
                type="time"
                value={draft.checkOutTime}
                onChange={(e) => setDraft({ ...draft, checkOutTime: e.target.value })}
                className="pms-input p-2.5 tabular-nums"
              />
            </div>
          </div>
        </div>

        {/* AI & Intelligence Engine Settings */}
        <div className="pt-4 border-t border-border">
          <div className="flex items-center justify-between mb-3">
            <h3 className="font-bold text-foreground text-sm flex items-center gap-2">
              <Bot className="w-4 h-4 text-primary" />
              <span>{language === 'ar' ? 'إعدادات الذكاء الاصطناعي التشغيلي (SIGNATURE AI)' : 'SIGNATURE AI Engine Settings'}</span>
            </h3>
            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-[#A47B25] dark:text-[#E5C378] border border-amber-500/20">
              <Sparkles className="w-3 h-3" />
              <span>{language === 'ar' ? 'محرك Groq فائق السرعة' : 'Powered by Groq High-Speed AI'}</span>
            </span>
          </div>

          <p className="text-xs text-muted-foreground mb-3 leading-relaxed">
            {language === 'ar'
              ? 'يعمل المساعد الذكي بمحرك Groq (نموذج Qwen 2.5 32B الفائق / Allam العربي) للتحليل والاستنتاج التوليدي السريع والفوري لكافة بيانات الفندق.'
              : 'The AI assistant uses the Groq LPU inference engine for ultra-fast, high-reasoning operational analytics across all PMS records.'}
          </p>

          <div className="space-y-2">
            <label className="block text-foreground font-bold mb-1 flex items-center gap-1.5">
              <KeyRound className="w-3.5 h-3.5 text-primary" />
              <span>{language === 'ar' ? 'مفتاح Groq API Key' : 'Groq API Key'}</span>
            </label>
            <input
              type="password"
              value={draft.groqApiKey || ''}
              onChange={(e) => setDraft({ ...draft, groqApiKey: e.target.value })}
              placeholder="gsk_..."
              className="pms-input p-2.5 font-mono text-xs w-full"
            />
            <span className="text-[10px] text-muted-foreground block">
              {language === 'ar'
                ? 'مفتاح Groq يمنح استجابة فورية فائقة الذكاء في أقل من ثانية واحدة.'
                : 'Groq API delivers instant reasoning and real-time operational advice in sub-seconds.'}
            </span>
          </div>
        </div>

        <div className="pt-4 border-t border-border flex justify-end">
          <button type="submit" className="pms-btn-primary px-6 py-2.5 text-xs font-extrabold">
            {t.saveChanges}
          </button>
        </div>
      </form>

      {/* Danger Zone: System Reset / تصفير السيستم */}
      <div className="pms-card p-6 border-red-500/30 bg-red-500/[0.02] space-y-4">
        <div className="flex items-start justify-between gap-4">
          <div className="space-y-1">
            <h3 className="font-bold text-red-600 dark:text-red-400 text-sm flex items-center gap-2">
              <ShieldAlert className="w-4 h-4 text-red-500" />
              <span>{language === 'ar' ? 'منطقة الخطر: تصفير السيستم (Factory Reset)' : 'Danger Zone: System Factory Reset'}</span>
            </h3>
            <p className="text-xs text-muted-foreground leading-relaxed max-w-2xl">
              {language === 'ar'
                ? 'يؤدي هذا الإجراء إلى مسح وتصفير كافة الحجوزات السابقة، سجلات النزلاء، المدفوعات المالية، المصروفات، ومحادثات الـ AI المسجلة، وإعادة حالة جميع الغرف الـ 25 إلى "نظيفة وجاهزة للاستلام"، مع الإبقاء الكامل على حسابات المستخدمين وإعدادات الفندق الأساسية.'
                : 'This action resets all reservations, guest histories, payment logs, expenses, and AI chat history, resetting all 25 rooms to "Clean & Ready", while preserving user accounts and property configurations.'}
            </p>
          </div>
          <button
            type="button"
            onClick={() => {
              setConfirmInput('');
              setShowResetModal(true);
            }}
            className="px-4 py-2 rounded-xl text-xs font-bold text-white bg-red-600 hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-600 shadow-sm transition-colors flex items-center gap-1.5 shrink-0"
          >
            <RotateCcw className="w-3.5 h-3.5" />
            <span>{language === 'ar' ? 'تصفير السيستم الآن' : 'Reset System Now'}</span>
          </button>
        </div>

        {resetSuccess && (
          <div className="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-500" />
            <span>{language === 'ar' ? 'تم تصفير بيانات السيستم بنجاح وأصبح النظام جاهزاً كأول يوم عمل!' : 'System data was successfully reset!'}</span>
          </div>
        )}
      </div>

      {/* Confirmation Modal */}
      {showResetModal && (
        <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200">
          <div className="bg-card border border-red-500/30 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <div className="flex items-center gap-3 text-red-600 dark:text-red-400">
              <div className="w-10 h-10 rounded-xl bg-red-500/10 flex items-center justify-center shrink-0">
                <AlertTriangle className="w-5 h-5 text-red-500" />
              </div>
              <div>
                <h4 className="font-bold text-sm text-foreground">
                  {language === 'ar' ? 'تأكيد تصفير بيانات النظام' : 'Confirm System Reset'}
                </h4>
                <p className="text-[11px] text-muted-foreground">
                  {language === 'ar' ? 'هذا الإجراء نهائي ولا يمكن التراجع عنه' : 'This action is permanent and cannot be undone'}
                </p>
              </div>
            </div>

            <div className="p-3 rounded-xl bg-red-500/10 border border-red-500/20 text-[11px] text-red-700 dark:text-red-300 space-y-1">
              <p className="font-bold">{language === 'ar' ? 'سيتم مسح الآتي فوراً:' : 'The following will be erased:'}</p>
              <ul className="list-disc list-inside space-y-0.5 opacity-90">
                <li>{language === 'ar' ? 'جميع الحجوزات الحالية والمستقبلية والملغاة' : 'All reservations'}</li>
                <li>{language === 'ar' ? 'بيانات النزلاء وسجلات إقاماتهم' : 'All guest records'}</li>
                <li>{language === 'ar' ? 'جميع سندات القبض والمدفوعات والمصروفات' : 'All payments and expenses'}</li>
                <li>{language === 'ar' ? 'سجلات محادثات SIGNATURE AI' : 'All AI chat history'}</li>
                <li>{language === 'ar' ? 'إعادة الـ 25 غرفة لوضع شاغرة ونظيفة' : 'Reset all 25 units to clean & vacant'}</li>
              </ul>
            </div>

            <div className="space-y-1.5">
              <label className="block text-xs font-bold text-foreground">
                {language === 'ar'
                  ? 'لتأكيد التصفير، اكتب كلمة "تصفير" في الحقل أدناه:'
                  : 'To confirm, type "reset" in the box below:'}
              </label>
              <input
                type="text"
                value={confirmInput}
                onChange={(e) => setConfirmInput(e.target.value)}
                placeholder={language === 'ar' ? 'تصفير' : 'reset'}
                className="pms-input p-2.5 text-center font-bold text-sm border-red-500/40 focus:border-red-500"
                autoFocus
              />
            </div>

            <div className="flex items-center justify-end gap-2 pt-2 border-t border-border">
              <button
                type="button"
                onClick={() => setShowResetModal(false)}
                disabled={isResetting}
                className="px-4 py-2 rounded-xl text-xs font-bold hover:bg-muted text-muted-foreground transition-colors"
              >
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={handlePerformReset}
                disabled={isResetting || (confirmInput !== 'تصفير' && confirmInput.toLowerCase() !== 'reset')}
                className="px-4 py-2 rounded-xl text-xs font-bold text-white bg-red-600 hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm transition-all flex items-center gap-1.5"
              >
                {isResetting ? (
                  <>
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                    <span>{language === 'ar' ? 'جاري التصفير...' : 'Resetting...'}</span>
                  </>
                ) : (
                  <>
                    <RotateCcw className="w-3.5 h-3.5" />
                    <span>{language === 'ar' ? 'تأكيد التصفير النهائي' : 'Confirm Factory Reset'}</span>
                  </>
                )}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
