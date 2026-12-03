import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { 
  Plus, DollarSign, Eye, Pencil, Trash2, Printer, X, FileSpreadsheet,
  Banknote, CreditCard, Send, Smartphone, Landmark, Terminal, Globe
} from 'lucide-react';
import { Payment, PaymentMethod } from '../types';
import { exportToExcelCSV } from '../utils/exportUtils';

export const PAYMENT_METHODS_CONFIG: {
  id: PaymentMethod;
  labelAr: string;
  labelEn: string;
  icon: React.ComponentType<{ className?: string }>;
  color: string;
  badgeBg: string;
  badgeBorder: string;
}[] = [
  {
    id: 'cash',
    labelAr: 'نقدي (كاش بالاستقبال)',
    labelEn: 'Cash (Front Desk)',
    icon: Banknote,
    color: 'text-emerald-600 dark:text-emerald-400',
    badgeBg: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    badgeBorder: 'border-emerald-500/20',
  },
  {
    id: 'instapay',
    labelAr: 'إنستاباي (InstaPay)',
    labelEn: 'InstaPay (Instant Transfer)',
    icon: Send,
    color: 'text-violet-600 dark:text-violet-400',
    badgeBg: 'bg-violet-500/10 text-violet-700 dark:text-violet-300',
    badgeBorder: 'border-violet-500/20',
  },
  {
    id: 'vodafone_cash',
    labelAr: 'فودافون كاش ومحافظ إلكترونية',
    labelEn: 'Vodafone Cash / E-Wallets',
    icon: Smartphone,
    color: 'text-rose-600 dark:text-rose-400',
    badgeBg: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
    badgeBorder: 'border-rose-500/20',
  },
  {
    id: 'credit_card',
    labelAr: 'بطاقة ائتمان / فيزا / ماستركارد',
    labelEn: 'Credit / Debit Card',
    icon: CreditCard,
    color: 'text-blue-600 dark:text-blue-400',
    badgeBg: 'bg-blue-500/10 text-blue-700 dark:text-blue-300',
    badgeBorder: 'border-blue-500/20',
  },
  {
    id: 'pos_machine',
    labelAr: 'ماكينة نقاط البيع POS بالاستقبال',
    labelEn: 'Front Desk POS Terminal',
    icon: Terminal,
    color: 'text-amber-600 dark:text-amber-400',
    badgeBg: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    badgeBorder: 'border-amber-500/20',
  },
  {
    id: 'bank_transfer',
    labelAr: 'تحويل بنكي مباشر (حساب الفندق)',
    labelEn: 'Direct Bank Wire Transfer',
    icon: Landmark,
    color: 'text-cyan-600 dark:text-cyan-400',
    badgeBg: 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300',
    badgeBorder: 'border-cyan-500/20',
  },
  {
    id: 'online',
    labelAr: 'دفع إلكتروني أونلاين Gateway',
    labelEn: 'Online Payment Gateway',
    icon: Globe,
    color: 'text-indigo-600 dark:text-indigo-400',
    badgeBg: 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
    badgeBorder: 'border-indigo-500/20',
  },
];

export const PaymentsPage: React.FC = () => {
  const { payments, reservations, recordPayment, updatePayment, deletePayment, t, language } = useApp();
  const [showModal, setShowModal] = useState(false);
  const [editingPaymentId, setEditingPaymentId] = useState<string | null>(null);
  const [viewingPayment, setViewingPayment] = useState<Payment | null>(null);
  const [deletingPayment, setDeletingPayment] = useState<Payment | null>(null);

  const [formData, setFormData] = useState({
    reservationId: reservations[0]?.id || '',
    amount: 1000,
    method: 'cash' as PaymentMethod,
    transactionRef: '',
    notes: '',
    recordedBy: 'Mohamed (Reception)',
  });

  const totalCollected = payments.reduce((acc, p) => acc + p.amount, 0);

  const openCreateModal = () => {
    setEditingPaymentId(null);
    setFormData({
      reservationId: reservations[0]?.id || '',
      amount: 1000,
      method: 'cash',
      transactionRef: '',
      notes: '',
      recordedBy: 'Mohamed (Reception)',
    });
    setShowModal(true);
  };

  const openEditModal = (p: Payment) => {
    setEditingPaymentId(p.id);
    setFormData({
      reservationId: p.reservationId,
      amount: p.amount,
      method: p.method,
      transactionRef: p.transactionRef || '',
      notes: p.notes || '',
      recordedBy: p.recordedBy,
    });
    setShowModal(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (editingPaymentId) {
      updatePayment(editingPaymentId, {
        amount: formData.amount,
        method: formData.method,
        transactionRef: formData.transactionRef.trim() || undefined,
        notes: formData.notes.trim() || undefined,
        recordedBy: formData.recordedBy,
      });
      setShowModal(false);
      return;
    }

    const res = reservations.find(r => r.id === formData.reservationId);
    if (!res) return;

    recordPayment({
      reservationId: res.id,
      referenceNo: res.referenceNo,
      guestName: res.guestName,
      roomNumber: res.roomNumber,
      amount: formData.amount,
      currency: 'EGP',
      method: formData.method,
      transactionRef: formData.transactionRef.trim() || undefined,
      notes: formData.notes.trim() || undefined,
      recordedBy: formData.recordedBy,
    });

    setShowModal(false);
  };

  const getMethodBadge = (method: PaymentMethod) => {
    const config = PAYMENT_METHODS_CONFIG.find(c => c.id === method) || PAYMENT_METHODS_CONFIG[0];
    const Icon = config.icon;
    return (
      <span className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border ${config.badgeBg} ${config.badgeBorder}`}>
        <Icon className="w-3.5 h-3.5 shrink-0" />
        <span>{language === 'ar' ? config.labelAr : config.labelEn}</span>
      </span>
    );
  };

  return (
    <div className="space-y-6">
      <div className={`space-y-6 ${viewingPayment ? 'no-print' : ''}`}>
        <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div>
            <h2 className="text-xl font-bold text-foreground tracking-tight">
              {language === 'ar' ? 'سجل المدفوعات والخزينة (Financial Ledger)' : 'Payments & Financial Ledger'}
            </h2>
            <p className="text-xs text-muted-foreground mt-1">
              {language === 'ar'
                ? 'تسجيل ومتابعة المتحصلات وتعدد طرق الدفع (كاش، إنستاباي، فودافون كاش، بطاقات فيزا، POS، وتحويلات بنكية).'
                : 'Audit trail of collections across multiple gateways (Cash, InstaPay, Vodafone Cash, Credit Cards, POS, and Bank Transfers).'}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 no-print">
            <button
              type="button"
              onClick={() =>
                exportToExcelCSV(
                  'Payments',
                  ['Ref #', 'Guest', 'Room', 'Method', 'Transaction Ref', 'Date', 'Collected By', 'Amount'],
                  payments.map(p => [
                    p.referenceNo,
                    p.guestName,
                    p.roomNumber,
                    p.method,
                    p.transactionRef || '-',
                    p.date,
                    p.recordedBy,
                    p.amount
                  ])
                )
              }
              className="pms-btn-secondary px-3.5 py-2 text-xs flex items-center gap-1.5"
            >
              <FileSpreadsheet className="w-4 h-4 text-emerald-600" />
              <span>{language === 'ar' ? 'تصدير إكسيل' : 'Export Excel'}</span>
            </button>

            <button
              type="button"
              onClick={openCreateModal}
              className="pms-btn-primary px-4 py-2 text-xs flex items-center gap-1.5 font-bold"
            >
              <Plus className="w-4 h-4" />
              <span>{language === 'ar' ? 'تسجيل دفعة جديدة' : 'Record Payment'}</span>
            </button>
          </div>
        </div>

        {/* Quick Stats Grid */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 no-print">
          <div className="pms-card p-4 flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
              <DollarSign className="w-5 h-5" />
            </div>
            <div>
              <div className="text-[11px] text-muted-foreground font-semibold">
                {language === 'ar' ? 'إجمالي المحصل الفعلي' : 'Total Collected'}
              </div>
              <div className="text-lg font-black text-foreground tabular-nums">
                {totalCollected.toLocaleString()} {t.currencyEGP}
              </div>
            </div>
          </div>

          <div className="pms-card p-4 flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400">
              <Send className="w-5 h-5" />
            </div>
            <div>
              <div className="text-[11px] text-muted-foreground font-semibold">
                {language === 'ar' ? 'مدفوعات إنستاباي ومحافظ' : 'InstaPay & Wallets'}
              </div>
              <div className="text-lg font-black text-foreground tabular-nums">
                {payments
                  .filter(p => p.method === 'instapay' || p.method === 'vodafone_cash')
                  .reduce((s, p) => s + p.amount, 0)
                  .toLocaleString()} {t.currencyEGP}
              </div>
            </div>
          </div>

          <div className="pms-card p-4 flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
              <CreditCard className="w-5 h-5" />
            </div>
            <div>
              <div className="text-[11px] text-muted-foreground font-semibold">
                {language === 'ar' ? 'مدفوعات الفيزا و POS' : 'Cards & POS'}
              </div>
              <div className="text-lg font-black text-foreground tabular-nums">
                {payments
                  .filter(p => p.method === 'credit_card' || p.method === 'pos_machine')
                  .reduce((s, p) => s + p.amount, 0)
                  .toLocaleString()} {t.currencyEGP}
              </div>
            </div>
          </div>

          <div className="pms-card p-4 flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
              <Banknote className="w-5 h-5" />
            </div>
            <div>
              <div className="text-[11px] text-muted-foreground font-semibold">
                {language === 'ar' ? 'النقدية بالاستقبال (كاش)' : 'Cash In Drawer'}
              </div>
              <div className="text-lg font-black text-foreground tabular-nums">
                {payments
                  .filter(p => p.method === 'cash')
                  .reduce((s, p) => s + p.amount, 0)
                  .toLocaleString()} {t.currencyEGP}
              </div>
            </div>
          </div>
        </div>

        {/* Ledger Table */}
        <div className="pms-card overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left rtl:text-right">
              <thead className="bg-surface-secondary border-b border-border text-foreground font-bold">
                <tr>
                  <th className="py-3 px-4">{language === 'ar' ? 'رقم الإيصال' : 'Receipt Ref'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'رقم الحجز' : 'Booking Ref'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'النزيل والوحدة' : 'Guest & Unit'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'طريقة الدفع' : 'Payment Method'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'المرجع البنكي / التحويل' : 'Ref / Txn ID'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'التاريخ' : 'Date'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'المُحصّل' : 'Collected By'}</th>
                  <th className="py-3 px-4 text-right rtl:text-left">{language === 'ar' ? 'المبلغ' : 'Amount'}</th>
                  <th className="py-3 px-4 text-center">{language === 'ar' ? 'الإجراءات' : 'Actions'}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border/70">
                {payments.length === 0 ? (
                  <tr>
                    <td colSpan={9} className="py-8 text-center text-muted-foreground font-medium">
                      {language === 'ar' ? 'لا توجد دفعات مسجلة حالياً.' : 'No payment records found.'}
                    </td>
                  </tr>
                ) : (
                  payments.map(p => (
                    <tr key={p.id} className="hover:bg-surface-secondary/50 transition-colors">
                      <td className="py-3 px-4 font-mono font-medium text-muted-foreground">{p.id.toUpperCase()}</td>
                      <td className="py-3 px-4 font-mono font-bold text-primary">{p.referenceNo}</td>
                      <td className="py-3 px-4">
                        <div className="font-semibold text-foreground">{p.guestName}</div>
                        <div className="text-[11px] text-muted-foreground tabular-nums">Unit {p.roomNumber}</div>
                      </td>
                      <td className="py-3 px-4">
                        {getMethodBadge(p.method)}
                      </td>
                      <td className="py-3 px-4 font-mono text-[11px] text-muted-foreground">
                        {p.transactionRef ? (
                          <span className="px-1.5 py-0.5 rounded bg-muted font-bold text-foreground">
                            {p.transactionRef}
                          </span>
                        ) : (
                          <span className="text-muted-foreground/50">—</span>
                        )}
                      </td>
                      <td className="py-3 px-4 text-muted-foreground tabular-nums">{p.date}</td>
                      <td className="py-3 px-4 text-muted-foreground">{p.recordedBy}</td>
                      <td className="py-3 px-4 text-right rtl:text-left font-bold text-success text-sm tabular-nums">
                        +{p.amount.toLocaleString()} {t.currencyEGP}
                      </td>
                      <td className="py-3 px-4">
                        <div className="flex items-center justify-center gap-1">
                          <button
                            type="button"
                            onClick={() => setViewingPayment(p)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-primary hover:bg-primary/10 transition-colors"
                            title={language === 'ar' ? 'عرض وطباعة الإيصال' : 'View & Print Receipt'}
                          >
                            <Eye className="w-4 h-4" />
                          </button>
                          <button
                            type="button"
                            onClick={() => openEditModal(p)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-info hover:bg-info/10 transition-colors"
                            title={language === 'ar' ? 'تعديل الدفعة' : 'Edit Payment'}
                          >
                            <Pencil className="w-4 h-4" />
                          </button>
                          <button
                            type="button"
                            onClick={() => setDeletingPayment(p)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-danger hover:bg-danger/10 transition-colors"
                            title={language === 'ar' ? 'حذف الدفعة' : 'Delete Payment'}
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {/* View & Print Receipt Modal */}
      {viewingPayment && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 print:static print:bg-white print:p-0" role="dialog" aria-modal="true">
          <div className="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full p-6 sm:p-8 print-container">
            <div className="flex items-center justify-between pb-4 mb-5 border-b border-slate-200 no-print">
              <span className="text-xs font-bold text-slate-500">
                {language === 'ar' ? 'إيصال استلام رسمي معتمد' : 'Official Payment Receipt'}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => window.print()}
                  className="flex items-center gap-1.5 px-4 py-2 rounded-xl gold-gradient-bg text-[#0B0F17] text-xs font-extrabold shadow-sm"
                >
                  <Printer className="w-4 h-4" />
                  <span>{language === 'ar' ? 'طباعة الإيصال' : 'Print Receipt'}</span>
                </button>
                <button
                  type="button"
                  onClick={() => setViewingPayment(null)}
                  className="p-2 rounded-xl text-slate-500 hover:bg-slate-100"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            <div className="flex justify-between items-center border-b border-[#C69A39]/40 pb-4 mb-5">
              <div className="flex items-center gap-3">
                <img src="/logo.jpg" alt="Logo" className="w-12 h-12 object-contain rounded-lg border border-slate-200 p-0.5" />
                <div>
                  <h2 className="text-lg font-black text-slate-900">SIGNATURE HOUSE LUXOR</h2>
                  <div className="text-[11px] font-bold text-[#A47B25]">PAYMENT RECEIPT / إيصال تحصيل رسمي</div>
                </div>
              </div>
              <div className="text-right rtl:text-left text-xs">
                <div className="font-mono font-bold">{viewingPayment.id.toUpperCase()}</div>
                <div className="text-slate-500 tabular-nums">{viewingPayment.date}</div>
              </div>
            </div>

            <div className="space-y-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200 mb-6">
              <div className="flex justify-between">
                <span className="text-slate-500">Guest Name / اسم النزيل:</span>
                <span className="font-bold text-slate-900">{viewingPayment.guestName}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Booking Reference / رقم الحجز:</span>
                <span className="font-mono font-bold text-[#A47B25]">{viewingPayment.referenceNo}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Room / Unit / الوحدة:</span>
                <span className="font-bold tabular-nums">Unit {viewingPayment.roomNumber}</span>
              </div>
              <div className="flex justify-between items-center">
                <span className="text-slate-500">Payment Method / طريقة الدفع:</span>
                <span className="font-bold text-slate-900">
                  {PAYMENT_METHODS_CONFIG.find(c => c.id === viewingPayment.method)?.labelAr || viewingPayment.method}
                </span>
              </div>
              {viewingPayment.transactionRef && (
                <div className="flex justify-between items-center">
                  <span className="text-slate-500">Txn / Auth Ref / رقم العملية:</span>
                  <span className="font-mono font-bold text-slate-900">{viewingPayment.transactionRef}</span>
                </div>
              )}
              {viewingPayment.notes && (
                <div className="flex justify-between items-start">
                  <span className="text-slate-500">Notes / ملاحظات:</span>
                  <span className="text-slate-700 max-w-[240px] text-right">{viewingPayment.notes}</span>
                </div>
              )}
              <div className="flex justify-between">
                <span className="text-slate-500">Collected By / استلم بواسطة:</span>
                <span className="font-semibold">{viewingPayment.recordedBy}</span>
              </div>
              <div className="flex justify-between pt-3 border-t border-slate-300 text-sm font-black text-emerald-700">
                <span>Amount Received / المبلغ المستلم:</span>
                <span className="tabular-nums">{viewingPayment.amount.toLocaleString()} EGP</span>
              </div>
            </div>

            <div className="flex justify-between items-end pt-4 text-[11px] text-slate-500">
              <span>Signature House Luxor • Official Guest Receipt</span>
              <div className="text-right">
                <div className="mb-4 font-bold text-slate-700">Cashier Signature / توقيع أمين الخزينة</div>
                <div className="w-36 border-b border-slate-400" />
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Create / Edit Payment Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div className="flex items-center justify-between pb-3 border-b border-border">
              <h3 className="text-base font-bold text-foreground">
                {editingPaymentId
                  ? (language === 'ar' ? 'تعديل بيانات الدفعة المالية' : 'Edit Payment Record')
                  : (language === 'ar' ? 'تسجيل دفعة نقدية أو إلكترونية' : 'Record Guest Payment')}
              </h3>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-1 rounded-lg text-muted-foreground hover:bg-muted"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="space-y-4 text-xs">
              {!editingPaymentId && (
                <div>
                  <label className="block text-foreground font-bold mb-1.5">
                    {language === 'ar' ? 'اختر الحجز المرتبط بالدفعة *' : 'Select Reservation *'}
                  </label>
                  <select
                    value={formData.reservationId}
                    onChange={(e) => setFormData({ ...formData, reservationId: e.target.value })}
                    className="pms-input p-2.5 font-medium"
                    required
                  >
                    {reservations.map(res => (
                      <option key={res.id} value={res.id}>
                        {res.referenceNo} — {res.guestName} (Unit {res.roomNumber}) [Due: {res.balanceDue} EGP]
                      </option>
                    ))}
                  </select>
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1.5">
                    {language === 'ar' ? 'المبلغ المحصل (ج.م) *' : 'Amount (EGP) *'}
                  </label>
                  <input
                    type="number"
                    required
                    min={1}
                    value={formData.amount}
                    onChange={(e) => setFormData({ ...formData, amount: Number(e.target.value) })}
                    className="pms-input p-2.5 font-bold text-sm tabular-nums text-emerald-600 dark:text-emerald-400"
                  />
                </div>

                <div>
                  <label className="block text-foreground font-bold mb-1.5">
                    {language === 'ar' ? 'طريقة السداد المعتمدة *' : 'Payment Method *'}
                  </label>
                  <select
                    value={formData.method}
                    onChange={(e) => setFormData({ ...formData, method: e.target.value as PaymentMethod })}
                    className="pms-input p-2.5 font-bold"
                  >
                    {PAYMENT_METHODS_CONFIG.map(m => (
                      <option key={m.id} value={m.id}>
                        {language === 'ar' ? m.labelAr : m.labelEn}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {/* Transaction Ref & Notes for non-cash methods */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div>
                  <label className="block text-foreground font-bold mb-1.5">
                    {language === 'ar' ? 'رقم العملية / المرجع البنكي (اختياري)' : 'Transaction Ref / Auth Code'}
                  </label>
                  <input
                    type="text"
                    value={formData.transactionRef}
                    onChange={(e) => setFormData({ ...formData, transactionRef: e.target.value })}
                    placeholder={
                      formData.method === 'instapay'
                        ? 'e.g. IP-9382104'
                        : formData.method === 'vodafone_cash'
                        ? 'e.g. VF-582910'
                        : 'e.g. POS-78192'
                    }
                    className="pms-input p-2.5 font-mono text-xs"
                  />
                </div>

                <div>
                  <label className="block text-foreground font-bold mb-1.5">
                    {language === 'ar' ? 'الموظف المسؤول عن التحصيل' : 'Collected By'}
                  </label>
                  <input
                    type="text"
                    value={formData.recordedBy}
                    onChange={(e) => setFormData({ ...formData, recordedBy: e.target.value })}
                    className="pms-input p-2.5"
                    required
                  />
                </div>
              </div>

              <div>
                <label className="block text-foreground font-bold mb-1.5">
                  {language === 'ar' ? 'ملاحظات إضافية على الإيصال' : 'Payment Notes'}
                </label>
                <input
                  type="text"
                  value={formData.notes}
                  onChange={(e) => setFormData({ ...formData, notes: e.target.value })}
                  placeholder={language === 'ar' ? 'دفعة حجز مسبق، تأمين مسترد، ...' : 'Advance deposit, settlement, ...'}
                  className="pms-input p-2.5 text-xs"
                />
              </div>

              <div className="flex justify-end gap-2 pt-3 border-t border-border">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 font-bold text-muted-foreground hover:text-foreground rounded-xl text-xs"
                >
                  {language === 'ar' ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  className="px-5 py-2 font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl shadow-sm text-xs"
                >
                  {editingPaymentId
                    ? (language === 'ar' ? 'حفظ التعديل' : 'Save Changes')
                    : (language === 'ar' ? 'تسجيل وسند التحصيل' : 'Post Payment')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Delete Confirmation Modal */}
      {deletingPayment && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-sm w-full p-6 shadow-2xl space-y-4">
            <h3 className="text-base font-bold text-foreground">
              {language === 'ar' ? 'تأكيد حذف الدفعة' : 'Confirm Delete Payment'}
            </h3>
            <p className="text-xs text-muted-foreground">
              {language === 'ar'
                ? `هل تريد حذف إيصال الدفع (${deletingPayment.amount.toLocaleString()} ج.م) الخاص بـ ${deletingPayment.guestName}؟ سيتم تحديث رصيد الحجز تلقائياً.`
                : `Delete payment of ${deletingPayment.amount.toLocaleString()} EGP for ${deletingPayment.guestName}? Reservation balance will be recalculated.`}
            </p>
            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setDeletingPayment(null)}
                className="px-4 py-2 text-xs font-bold text-muted-foreground hover:text-foreground rounded-xl"
              >
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={() => {
                  deletePayment(deletingPayment.id);
                  setDeletingPayment(null);
                }}
                className="px-4 py-2 text-xs font-bold bg-danger text-white rounded-xl hover:opacity-90"
              >
                {language === 'ar' ? 'حذف' : 'Delete'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
