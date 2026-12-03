import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Search, Plus, Phone, Mail, Award, Eye, Pencil, Trash2, X, Send, FileSpreadsheet, Printer } from 'lucide-react';
import { Guest } from '../types';
import { exportToExcelCSV, exportToPDFPrint } from '../utils/exportUtils';

export const GuestsPage: React.FC = () => {
  const { guests, addGuest, updateGuest, deleteGuest, reservations, language } = useApp();
  const [search, setSearch] = useState('');
  const [showModal, setShowModal] = useState(false);
  const [editingGuestId, setEditingGuestId] = useState<string | null>(null);
  const [viewingGuest, setViewingGuest] = useState<Guest | null>(null);
  const [deletingGuest, setDeletingGuest] = useState<Guest | null>(null);

  const emptyForm = {
    fullName: '',
    phone: '',
    email: '',
    nationality: '',
    idType: 'passport' as 'passport' | 'national_id',
    idNumber: '',
    notes: '',
  };

  const [formData, setFormData] = useState(emptyForm);

  const filtered = guests.filter(g =>
    g.fullName.toLowerCase().includes(search.toLowerCase()) ||
    g.phone.includes(search) ||
    (g.email && g.email.toLowerCase().includes(search.toLowerCase()))
  );

  const openCreateModal = () => {
    setEditingGuestId(null);
    setFormData(emptyForm);
    setShowModal(true);
  };

  const openEditModal = (guest: Guest) => {
    setEditingGuestId(guest.id);
    setFormData({
      fullName: guest.fullName,
      phone: guest.phone,
      email: guest.email || '',
      nationality: guest.nationality || '',
      idType: guest.idType || 'passport',
      idNumber: guest.idNumber || '',
      notes: guest.notes || '',
    });
    setShowModal(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (editingGuestId) {
      updateGuest(editingGuestId, formData);
    } else {
      addGuest(formData);
    }
    setShowModal(false);
    setFormData(emptyForm);
  };

  return (
    <div className="space-y-6">
      <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h2 className="text-xl font-bold text-foreground tracking-tight">
            {language === 'ar' ? 'سجل النزلاء (Guest Directory & CRM)' : 'Guest Directory & CRM'}
          </h2>
          <p className="text-xs text-muted-foreground mt-1">
            {language === 'ar'
              ? 'ملفات النزلاء، وثائق الهوية، مع إمكانية العرض والتعديل والحذف.'
              : 'Guest contact profiles, identity verification details, and stay histories.'}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2 no-print">
          <button
            type="button"
            onClick={() =>
              exportToExcelCSV(
                'Guests',
                ['Name', 'Phone', 'Email', 'Nationality', 'ID Type', 'ID Number', 'Total Stays'],
                filtered.map(g => [
                  g.fullName,
                  g.phone,
                  g.email || '',
                  g.nationality || '',
                  g.idType || '',
                  g.idNumber || '',
                  g.totalStays,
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
            <span>{language === 'ar' ? 'تسجيل نزيل جديد' : 'Register New Guest'}</span>
          </button>
        </div>
      </div>

      {/* Search */}
      <div className="pms-card p-4 flex items-center">
        <div className="relative flex-1">
          <Search className="w-4 h-4 absolute left-3 top-2.5 text-muted-foreground rtl:right-3 rtl:left-auto" />
          <input
            type="text"
            placeholder={language === 'ar' ? 'بحث بالاسم أو الهاتف أو البريد...' : 'Search guests by name, phone, or email...'}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="pms-input text-xs pl-9 pr-3 rtl:pr-9 rtl:pl-3 py-2"
          />
        </div>
      </div>

      {/* Guest Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        {filtered.map(guest => {
          const guestReservations = reservations.filter(r => r.guestId === guest.id);

          return (
            <div key={guest.id} className="pms-card p-5 flex flex-col justify-between hover:border-primary/40">
              <div>
                <div className="flex justify-between items-start mb-3">
                  <div className="w-10 h-10 rounded-full bg-primary/15 text-primary border border-primary/30 flex items-center justify-center font-bold text-sm">
                    {guest.fullName.split(' ').map(n => n[0]).join('')}
                  </div>
                  <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-primary/15 text-primary border border-primary/30 tabular-nums">
                    <Award className="w-3 h-3" />
                    {guest.totalStays} Stays
                  </span>
                </div>

                <h3 className="font-bold text-foreground text-sm">{guest.fullName}</h3>
                <div className="text-xs text-muted-foreground mb-4">{guest.nationality || 'International Guest'}</div>

                <div className="space-y-1.5 text-xs text-muted-foreground border-t border-border pt-3">
                  <div className="flex items-center gap-2">
                    <Phone className="w-3.5 h-3.5" />
                    <span className="tabular-nums">{guest.phone}</span>
                  </div>
                  {guest.email && (
                    <div className="flex items-center gap-2">
                      <Mail className="w-3.5 h-3.5" />
                      <span>{guest.email}</span>
                    </div>
                  )}
                  {guest.idNumber && (
                    <div className="text-[11px] pt-1">
                      {guest.idType?.toUpperCase()}: <span className="font-mono text-foreground">{guest.idNumber}</span>
                    </div>
                  )}
                </div>
              </div>

              <div className="mt-4 pt-3 border-t border-border text-xs flex justify-between items-center text-muted-foreground">
                <div>
                  <span>{language === 'ar' ? 'آخر حجز:' : 'Recent:'} </span>
                  <span className="font-semibold text-foreground tabular-nums">
                    {guestReservations[0]?.checkIn || '—'}
                  </span>
                </div>
                <div className="flex items-center gap-1">
                  {guest.email && (
                    <a
                      href={`mailto:${guest.email}?subject=${encodeURIComponent(`Signature House Luxor - Invoice ${guestReservations[0]?.referenceNo || ''}`)}&body=${encodeURIComponent(
                        guestReservations[0]
                          ? `Dear ${guest.fullName},\n\nThank you for staying at Signature House Luxor.\nReservation Ref: ${guestReservations[0].referenceNo}\nRoom: ${guestReservations[0].roomNumber}\nCheck-In: ${guestReservations[0].checkIn}\nCheck-Out: ${guestReservations[0].checkOut}\nTotal: ${guestReservations[0].totalAmount} EGP\nPaid: ${guestReservations[0].amountPaid} EGP\nBalance Due: ${guestReservations[0].balanceDue} EGP\n\nBest regards,\nSignature House Luxor`
                          : `Dear ${guest.fullName},\n\nThank you for choosing Signature House Luxor.`
                      )}`}
                      className="p-1.5 rounded-lg text-muted-foreground hover:text-emerald-600 hover:bg-emerald-500/10 transition-colors"
                      title={language === 'ar' ? 'إرسال الفاتورة على البريد الإلكتروني' : 'Send Invoice via Email'}
                    >
                      <Send className="w-4 h-4" />
                    </a>
                  )}
                  <button
                    type="button"
                    onClick={() => setViewingGuest(guest)}
                    className="p-1.5 rounded-lg text-muted-foreground hover:text-primary hover:bg-primary/10 transition-colors"
                    title={language === 'ar' ? 'عرض' : 'View'}
                  >
                    <Eye className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => openEditModal(guest)}
                    className="p-1.5 rounded-lg text-muted-foreground hover:text-info hover:bg-info/10 transition-colors"
                    title={language === 'ar' ? 'تعديل' : 'Edit'}
                  >
                    <Pencil className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => setDeletingGuest(guest)}
                    className="p-1.5 rounded-lg text-muted-foreground hover:text-danger hover:bg-danger/10 transition-colors"
                    title={language === 'ar' ? 'حذف' : 'Delete'}
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {/* View Guest Modal */}
      {viewingGuest && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-md w-full p-6 shadow-2xl space-y-4">
            <div className="flex items-center justify-between border-b border-border pb-3">
              <h3 className="text-base font-bold text-foreground">{viewingGuest.fullName}</h3>
              <button type="button" onClick={() => setViewingGuest(null)} className="p-1.5 rounded-lg text-muted-foreground hover:text-foreground">
                <X className="w-4 h-4" />
              </button>
            </div>
            <div className="space-y-2.5 text-xs">
              <div className="flex justify-between"><span className="text-muted-foreground">Phone:</span><span className="font-bold tabular-nums">{viewingGuest.phone}</span></div>
              <div className="flex justify-between"><span className="text-muted-foreground">Email:</span><span>{viewingGuest.email || '—'}</span></div>
              <div className="flex justify-between"><span className="text-muted-foreground">Nationality:</span><span>{viewingGuest.nationality || '—'}</span></div>
              <div className="flex justify-between"><span className="text-muted-foreground">ID / Passport:</span><span className="font-mono">{viewingGuest.idNumber || '—'}</span></div>
              <div className="flex justify-between"><span className="text-muted-foreground">Total Stays:</span><span className="font-bold text-primary tabular-nums">{viewingGuest.totalStays}</span></div>
              {viewingGuest.notes && (
                <div className="p-2.5 rounded-xl bg-surface-secondary border border-border text-muted-foreground">
                  {viewingGuest.notes}
                </div>
              )}
            </div>
            <div className="flex justify-end pt-2">
              <button type="button" onClick={() => setViewingGuest(null)} className="px-4 py-2 text-xs font-bold bg-surface-secondary rounded-xl text-foreground">
                {language === 'ar' ? 'إغلاق' : 'Close'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Create / Edit Guest Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-md w-full p-6 shadow-2xl">
            <h3 className="text-base font-bold text-foreground mb-4">
              {editingGuestId
                ? (language === 'ar' ? 'تعديل بيانات النزيل' : 'Edit Guest Profile')
                : (language === 'ar' ? 'تسجيل نزيل جديد' : 'Register Guest Profile')}
            </h3>
            <form onSubmit={handleSubmit} className="space-y-3.5 text-xs">
              <div>
                <label className="block text-foreground font-bold mb-1">Full Name *</label>
                <input
                  type="text"
                  required
                  value={formData.fullName}
                  onChange={(e) => setFormData({ ...formData, fullName: e.target.value })}
                  className="pms-input p-2.5"
                />
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">Phone Number *</label>
                  <input
                    type="text"
                    required
                    value={formData.phone}
                    onChange={(e) => setFormData({ ...formData, phone: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
                <div>
                  <label className="block text-foreground font-bold mb-1">Email</label>
                  <input
                    type="email"
                    value={formData.email}
                    onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">Nationality</label>
                  <input
                    type="text"
                    value={formData.nationality}
                    onChange={(e) => setFormData({ ...formData, nationality: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
                <div>
                  <label className="block text-foreground font-bold mb-1">ID / Passport #</label>
                  <input
                    type="text"
                    value={formData.idNumber}
                    onChange={(e) => setFormData({ ...formData, idNumber: e.target.value })}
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
                  {editingGuestId ? (language === 'ar' ? 'حفظ التعديلات' : 'Save Changes') : (language === 'ar' ? 'حفظ الملف' : 'Save Profile')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Delete Confirmation Modal */}
      {deletingGuest && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-sm w-full p-6 shadow-2xl space-y-4">
            <h3 className="text-base font-bold text-foreground">
              {language === 'ar' ? 'تأكيد حذف النزيل' : 'Confirm Delete Guest'}
            </h3>
            <p className="text-xs text-muted-foreground">
              {language === 'ar'
                ? `هل أنت متأكد من حذف ملف النزيل ${deletingGuest.fullName}؟`
                : `Are you sure you want to delete ${deletingGuest.fullName}?`}
            </p>
            <div className="flex justify-end gap-2">
              <button type="button" onClick={() => setDeletingGuest(null)} className="px-4 py-2 text-xs font-bold text-muted-foreground rounded-xl">
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={() => {
                  deleteGuest(deletingGuest.id);
                  setDeletingGuest(null);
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
