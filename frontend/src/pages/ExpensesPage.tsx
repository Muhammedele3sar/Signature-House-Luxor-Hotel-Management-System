import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Plus, Eye, Pencil, Trash2, Printer, X, FileSpreadsheet } from 'lucide-react';
import { Expense } from '../types';
import { exportToExcelCSV, exportToPDFPrint } from '../utils/exportUtils';

export const ExpensesPage: React.FC = () => {
  const { expenses, addExpense, updateExpense, deleteExpense, t, language } = useApp();
  const [showModal, setShowModal] = useState(false);
  const [editingExpenseId, setEditingExpenseId] = useState<string | null>(null);
  const [viewingExpense, setViewingExpense] = useState<Expense | null>(null);
  const [deletingExpense, setDeletingExpense] = useState<Expense | null>(null);

  const emptyForm = {
    title: '',
    category: 'supplies' as Expense['category'],
    amount: 500,
    receiptRef: '',
    recordedBy: 'Manager',
    date: '2026-11-25',
  };

  const [formData, setFormData] = useState(emptyForm);

  const totalExpenses = expenses.reduce((acc, e) => acc + e.amount, 0);

  const openCreateModal = () => {
    setEditingExpenseId(null);
    setFormData(emptyForm);
    setShowModal(true);
  };

  const openEditModal = (exp: Expense) => {
    setEditingExpenseId(exp.id);
    setFormData({
      title: exp.title,
      category: exp.category,
      amount: exp.amount,
      receiptRef: exp.receiptRef || '',
      recordedBy: exp.recordedBy,
      date: exp.date,
    });
    setShowModal(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (editingExpenseId) {
      updateExpense(editingExpenseId, {
        title: formData.title,
        category: formData.category,
        amount: formData.amount,
        date: formData.date,
        recordedBy: formData.recordedBy,
        receiptRef: formData.receiptRef || undefined,
      });
    } else {
      addExpense({
        title: formData.title,
        category: formData.category,
        amount: formData.amount,
        currency: 'EGP',
        date: formData.date,
        recordedBy: formData.recordedBy,
        receiptRef: formData.receiptRef || undefined,
      });
    }
    setShowModal(false);
    setFormData(emptyForm);
  };

  return (
    <div className="space-y-6">
      <div className={`space-y-6 ${viewingExpense ? 'no-print' : ''}`}>
        <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div>
            <h2 className="text-xl font-bold text-foreground tracking-tight">
              {language === 'ar' ? 'المصروفات التشغيلية (Operational Expenses)' : 'Operational Expense Management'}
            </h2>
            <p className="text-xs text-muted-foreground mt-1">
              {language === 'ar'
                ? 'تسجيل وتعديل وحذف وطباعة سندات الصرف وتكاليف الصيانة والمرافق.'
                : 'Track, edit, delete, and print property expense vouchers.'}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 no-print">
            <button
              type="button"
              onClick={() =>
                exportToExcelCSV(
                  'Expenses',
                  ['Title', 'Category', 'Date', 'Receipt Ref', 'Authorized By', 'Amount'],
                  expenses.map(ex => [
                    ex.title,
                    ex.category,
                    ex.date,
                    ex.receiptRef || '',
                    ex.recordedBy,
                    ex.amount,
                  ])
                )
              }
              className="flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-border bg-surface-secondary hover:bg-surface-secondary/80 text-foreground text-xs font-bold transition-colors"
            >
              <FileSpreadsheet className="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
              <span>Excel</span>
            </button>
            <button
              type="button"
              onClick={exportToPDFPrint}
              className="flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-border bg-surface-secondary hover:bg-surface-secondary/80 text-foreground text-xs font-bold transition-colors"
            >
              <Printer className="w-4 h-4 text-primary" />
              <span>PDF</span>
            </button>
            <button
              type="button"
              onClick={openCreateModal}
              className="pms-btn-primary flex items-center gap-2 px-4 py-2.5 text-xs"
            >
              <Plus className="w-4 h-4" />
              <span>{language === 'ar' ? 'تسجيل مصروف جديد' : 'Record New Expense'}</span>
            </button>
          </div>
        </div>

        {/* Summary */}
        <div className="bg-surface-secondary border border-border rounded-2xl p-5 flex items-center justify-between transition-colors">
          <div>
            <div className="text-xs text-muted-foreground font-bold uppercase">Total Recorded Expenses</div>
            <div className="text-xl font-black text-foreground mt-0.5 tabular-nums">{totalExpenses.toLocaleString()} {t.currencyEGP}</div>
          </div>
          <div className="text-xs text-muted-foreground font-semibold tabular-nums">
            {expenses.length} operating invoices recorded
          </div>
        </div>

        {/* Expenses Table */}
        <div className="pms-card overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left rtl:text-right">
              <thead className="bg-surface-secondary border-b border-border text-foreground font-bold">
                <tr>
                  <th className="py-3 px-4">{language === 'ar' ? 'البيان' : 'Title / Description'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'الفئة' : 'Category'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'رقم الإيصال' : 'Receipt Ref'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'التاريخ' : 'Date'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'بواسطة' : 'Authorized By'}</th>
                  <th className="py-3 px-4 text-right rtl:text-left">{language === 'ar' ? 'المبلغ' : 'Amount'}</th>
                  <th className="py-3 px-4 text-center">{language === 'ar' ? 'الإجراءات' : 'Actions'}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border/70">
                {expenses.map(e => (
                  <tr key={e.id} className="hover:bg-surface-secondary/50 transition-colors">
                    <td className="py-3 px-4 font-semibold text-foreground">{e.title}</td>
                    <td className="py-3 px-4">
                      <span className="px-2 py-0.5 rounded font-bold bg-primary/15 text-primary border border-primary/30 text-[10px] uppercase">
                        {e.category}
                      </span>
                    </td>
                    <td className="py-3 px-4 font-mono text-muted-foreground">{e.receiptRef || '—'}</td>
                    <td className="py-3 px-4 text-muted-foreground tabular-nums">{e.date}</td>
                    <td className="py-3 px-4 text-muted-foreground">{e.recordedBy}</td>
                    <td className="py-3 px-4 text-right rtl:text-left font-bold text-danger tabular-nums">
                      -{e.amount.toLocaleString()} {t.currencyEGP}
                    </td>
                    <td className="py-3 px-4">
                      <div className="flex items-center justify-center gap-1">
                        <button
                          type="button"
                          onClick={() => setViewingExpense(e)}
                          className="p-1.5 rounded-lg text-muted-foreground hover:text-primary hover:bg-primary/10 transition-colors"
                          title={language === 'ar' ? 'عرض وطباعة' : 'View & Print'}
                        >
                          <Eye className="w-4 h-4" />
                        </button>
                        <button
                          type="button"
                          onClick={() => openEditModal(e)}
                          className="p-1.5 rounded-lg text-muted-foreground hover:text-info hover:bg-info/10 transition-colors"
                          title={language === 'ar' ? 'تعديل' : 'Edit'}
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        <button
                          type="button"
                          onClick={() => setDeletingExpense(e)}
                          className="p-1.5 rounded-lg text-muted-foreground hover:text-danger hover:bg-danger/10 transition-colors"
                          title={language === 'ar' ? 'حذف' : 'Delete'}
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {/* View & Print Expense Voucher Modal */}
      {viewingExpense && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 print:static print:bg-white print:p-0" role="dialog" aria-modal="true">
          <div className="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full p-6 sm:p-8 print-container">
            <div className="flex items-center justify-between pb-4 mb-5 border-b border-slate-200 no-print">
              <span className="text-xs font-bold text-slate-500">
                {language === 'ar' ? 'سند صرف مصروف تشغيلي' : 'Operational Expense Voucher'}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => window.print()}
                  className="flex items-center gap-1.5 px-4 py-2 rounded-xl gold-gradient-bg text-[#0B0F17] text-xs font-extrabold shadow-sm"
                >
                  <Printer className="w-4 h-4" />
                  <span>{language === 'ar' ? 'طباعة السند' : 'Print Voucher'}</span>
                </button>
                <button type="button" onClick={() => setViewingExpense(null)} className="p-2 rounded-xl text-slate-500 hover:bg-slate-100">
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            <div className="flex justify-between items-center border-b border-[#C69A39]/40 pb-4 mb-5">
              <div className="flex items-center gap-3">
                <img src="/logo.jpg" alt="Logo" className="w-12 h-12 object-contain rounded-lg border border-slate-200 p-0.5" />
                <div>
                  <h2 className="text-lg font-black text-slate-900">SIGNATURE HOUSE LUXOR</h2>
                  <div className="text-[11px] font-bold text-[#A47B25]">EXPENSE VOUCHER / سند صرف</div>
                </div>
              </div>
              <div className="text-right rtl:text-left text-xs">
                <div className="font-mono font-bold">{viewingExpense.receiptRef || viewingExpense.id.toUpperCase()}</div>
                <div className="text-slate-500 tabular-nums">{viewingExpense.date}</div>
              </div>
            </div>

            <div className="space-y-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200 mb-6">
              <div className="flex justify-between"><span className="text-slate-500">Description:</span><span className="font-bold text-slate-900">{viewingExpense.title}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">Category:</span><span className="uppercase font-semibold">{viewingExpense.category}</span></div>
              <div className="flex justify-between"><span className="text-slate-500">Authorized By:</span><span className="font-semibold">{viewingExpense.recordedBy}</span></div>
              <div className="flex justify-between pt-3 border-t border-slate-300 text-sm font-black text-rose-700">
                <span>Total Amount:</span>
                <span className="tabular-nums">{viewingExpense.amount.toLocaleString()} EGP</span>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Create / Edit Expense Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-md w-full p-6 shadow-2xl">
            <h3 className="text-base font-bold text-foreground mb-4">
              {editingExpenseId
                ? (language === 'ar' ? 'تعديل المصروف' : 'Edit Expense Invoice')
                : (language === 'ar' ? 'تسجيل مصروف جديد' : 'Record Expense Invoice')}
            </h3>
            <form onSubmit={handleSubmit} className="space-y-3.5 text-xs">
              <div>
                <label className="block text-foreground font-bold mb-1">Title / Expense Item *</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. Electric water heater valve replacement"
                  value={formData.title}
                  onChange={(e) => setFormData({ ...formData, title: e.target.value })}
                  className="pms-input p-2.5"
                />
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">Category</label>
                  <select
                    value={formData.category}
                    onChange={(e) => setFormData({ ...formData, category: e.target.value as Expense['category'] })}
                    className="pms-input p-2.5"
                  >
                    <option value="maintenance">Maintenance & Repairs</option>
                    <option value="laundry">Laundry & Linen</option>
                    <option value="utilities">Utilities (Water/Power)</option>
                    <option value="supplies">Guest Supplies & Coffee</option>
                    <option value="staff">Staff Hospitality Payroll</option>
                    <option value="other">Other Operations</option>
                  </select>
                </div>
                <div>
                  <label className="block text-foreground font-bold mb-1">Amount (EGP) *</label>
                  <input
                    type="number"
                    required
                    value={formData.amount}
                    onChange={(e) => setFormData({ ...formData, amount: Number(e.target.value) })}
                    className="pms-input p-2.5"
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">Receipt Reference #</label>
                  <input
                    type="text"
                    placeholder="INV-9921"
                    value={formData.receiptRef}
                    onChange={(e) => setFormData({ ...formData, receiptRef: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
                <div>
                  <label className="block text-foreground font-bold mb-1">Expense Date</label>
                  <input
                    type="date"
                    required
                    value={formData.date}
                    onChange={(e) => setFormData({ ...formData, date: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
              </div>
              <div className="flex justify-end gap-2 pt-3 border-t border-border">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 font-bold text-muted-foreground hover:text-foreground rounded-xl"
                >
                  {language === 'ar' ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  className="pms-btn-primary px-4 py-2"
                >
                  {editingExpenseId ? (language === 'ar' ? 'حفظ التعديلات' : 'Save Changes') : (language === 'ar' ? 'حفظ المصروف' : 'Save Expense')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Delete Confirmation Modal */}
      {deletingExpense && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-sm w-full p-6 shadow-2xl space-y-4">
            <h3 className="text-base font-bold text-foreground">
              {language === 'ar' ? 'تأكيد حذف المصروف' : 'Confirm Delete Expense'}
            </h3>
            <p className="text-xs text-muted-foreground">
              {language === 'ar'
                ? `هل تريد حذف المصروف "${deletingExpense.title}" (${deletingExpense.amount} ج.م)؟`
                : `Delete expense "${deletingExpense.title}" (${deletingExpense.amount} EGP)?`}
            </p>
            <div className="flex justify-end gap-2">
              <button type="button" onClick={() => setDeletingExpense(null)} className="px-4 py-2 text-xs font-bold text-muted-foreground rounded-xl">
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={() => {
                  deleteExpense(deletingExpense.id);
                  setDeletingExpense(null);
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
