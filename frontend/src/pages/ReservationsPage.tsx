import React, { useState, useMemo, useCallback, useRef } from 'react';
import { useApp } from '../context/AppContext';
import { useSearchParams } from 'react-router-dom';
import { Plus, Search, AlertTriangle, Eye, Pencil, Trash2, Printer, X, FileSpreadsheet, CreditCard, Banknote, Send, Smartphone, Landmark, Terminal, Globe, CheckCircle2, Upload } from 'lucide-react';
import { Reservation, PaymentMethod } from '../types';
import { exportToExcelCSV, exportToPDFPrint } from '../utils/exportUtils';
import { PAYMENT_METHODS_CONFIG } from './PaymentsPage';

// ── Stable form type (outside component to avoid re-creation on every render) ─
interface ReservationForm {
  guestName: string;
  guestPhone: string;
  roomId: string;
  checkIn: string;
  checkOut: string;
  nightsCount: number;
  currency: 'EGP' | 'USD';
  bookingType: 'individual' | 'group';
  companyOrGroupName: string;
  source: Reservation['source'];
  nightlyRate: number;
  paymentMethod: PaymentMethod;
  discount: number;
  amountPaid: number;
  remarks: string;
  guestIdPhoto: string;
  guestIdPhotos: string[];
}

function makeEmptyForm(firstRoomId: string, firstRoomRate: number): ReservationForm {
  const today = new Date();
  return {
    guestName: '',
    guestPhone: '',
    roomId: firstRoomId,
    checkIn: today.toISOString().split('T')[0],
    checkOut: new Date(today.getTime() + 86400000 * 2).toISOString().split('T')[0],
    nightsCount: 2,
    currency: 'EGP',
    bookingType: 'individual',
    companyOrGroupName: '',
    source: 'reception',
    nightlyRate: firstRoomRate,
    paymentMethod: 'cash',
    discount: 0,
    amountPaid: 0,
    remarks: '',
    guestIdPhoto: '',
    guestIdPhotos: [],
  };
}

export const ReservationsPage: React.FC = () => {
  const {
    reservations,
    rooms,
    addReservation,
    updateReservation,
    deleteReservation,
    updateReservationStatus,
    systemSettings,
    t,
    language,
    isDateRangeAvailable,
  } = useApp();

  const [searchParams] = useSearchParams();
  const urlQuery = searchParams.get('q') || '';
  const [prevUrlQuery, setPrevUrlQuery] = useState(urlQuery);
  const [search, setSearch] = useState(urlQuery);
  const [statusFilter, setStatusFilter] = useState<string>('ALL');
  const [bookingTypeFilter, setBookingTypeFilter] = useState<'ALL' | 'individual' | 'group'>('ALL');

  const [showModal, setShowModal] = useState(false);
  const [editingResId, setEditingResId] = useState<string | null>(null);
  const [viewingRes, setViewingRes] = useState<Reservation | null>(null);
  const [deletingRes, setDeletingRes] = useState<Reservation | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [previewPhotoModal, setPreviewPhotoModal] = useState<string | null>(null);
  const idFileInputRef = useRef<HTMLInputElement>(null);

  // Stable empty form — created once using useRef so it never re-triggers renders
  const emptyFormRef = useRef<ReservationForm>(makeEmptyForm(rooms[0]?.id || '', rooms[0]?.baseRateEGP || 1200));
  const getEmptyForm = useCallback(
    () => makeEmptyForm(rooms[0]?.id || '', rooms[0]?.baseRateEGP || 1200),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [] // intentionally stable — form defaults don't need to react to room list changes
  );

  const [formData, setFormData] = useState<ReservationForm>(() => emptyFormRef.current);

  const filtered = reservations.filter(res => {
    const matchesSearch = res.guestName.toLowerCase().includes(search.toLowerCase()) ||
      res.roomNumber.includes(search) ||
      res.referenceNo.toLowerCase().includes(search.toLowerCase()) ||
      (res.companyOrGroupName && res.companyOrGroupName.toLowerCase().includes(search.toLowerCase()));
    const matchesStatus = statusFilter === 'ALL' || res.status === statusFilter;
    const resType = res.bookingType || 'individual';
    const matchesType = bookingTypeFilter === 'ALL' || resType === bookingTypeFilter;
    return matchesSearch && matchesStatus && matchesType;
  });

  const openCreateModal = () => {
    setEditingResId(null);
    setErrorMessage(null);
    setFormData(getEmptyForm());
    setShowModal(true);
  };

  const openEditModal = (res: Reservation) => {
    setEditingResId(res.id);
    setErrorMessage(null);
    const nights = getNights(res.checkIn, res.checkOut);
    const existingPhotos = (res as any).guestIdPhotos && (res as any).guestIdPhotos.length > 0
      ? (res as any).guestIdPhotos
      : ((res as any).guestIdPhoto ? [(res as any).guestIdPhoto] : []);

    setFormData({
      guestName: res.guestName,
      guestPhone: res.guestPhone,
      roomId: res.roomId,
      checkIn: res.checkIn,
      checkOut: res.checkOut,
      nightsCount: res.nightsCount || nights,
      currency: (res.currency as 'EGP' | 'USD') || 'EGP',
      bookingType: res.bookingType || 'individual',
      companyOrGroupName: res.companyOrGroupName || '',
      source: res.source,
      nightlyRate: res.nightlyRate,
      paymentMethod: res.paymentMethod || 'cash',
      discount: res.discount,
      amountPaid: res.amountPaid,
      remarks: res.remarks || '',
      guestIdPhoto: existingPhotos[0] || '',
      guestIdPhotos: existingPhotos,
    });
    setShowModal(true);
  };

  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMessage(null);

    const room = rooms.find(r => r.id === formData.roomId);
    if (!room) return;

    const nights = Math.max(1, Number(formData.nightsCount) || 1);
    const nightlyRate = Number(formData.nightlyRate) || 0;
    const subtotal = nights * nightlyRate;
    const vatAmount = systemSettings.vatEnabled ? Math.round((subtotal - formData.discount) * (systemSettings.vatRate / 100)) : 0;
    const totalAmount = subtotal + vatAmount;
    const balanceDue = Math.max(0, totalAmount - formData.discount - formData.amountPaid);
    const paymentStatus = balanceDue === 0 ? 'paid' : (formData.amountPaid > 0 ? 'partial' : 'pending');

    if (editingResId) {
      const result = updateReservation(editingResId, {
        guestName: formData.guestName,
        guestPhone: formData.guestPhone,
        roomId: room.id,
        roomNumber: room.roomNumber,
        checkIn: formData.checkIn,
        checkOut: formData.checkOut,
        nightsCount: nights,
        currency: formData.currency,
        bookingType: formData.bookingType,
        companyOrGroupName: formData.bookingType === 'group' ? formData.companyOrGroupName : undefined,
        source: formData.source,
        nightlyRate: nightlyRate,
        totalAmount,
        discount: formData.discount,
        amountPaid: formData.amountPaid,
        balanceDue,
        paymentMethod: formData.paymentMethod,
        paymentStatus,
        remarks: formData.remarks,
        guestIdPhoto: (formData.guestIdPhotos && formData.guestIdPhotos.length > 0) ? formData.guestIdPhotos[0] : (formData.guestIdPhoto || undefined),
        guestIdPhotos: formData.guestIdPhotos || [],
      } as any);

      if (!result.success) {
        setErrorMessage(result.error || 'Failed to update reservation.');
      } else {
        setShowModal(false);
      }
      return;
    }

    const result = addReservation({
      referenceNo: `SHL-${Date.now().toString().slice(-8)}`,
      guestId: `g-${Date.now()}`,
      guestName: formData.guestName,
      guestPhone: formData.guestPhone,
      roomId: room.id,
      roomNumber: room.roomNumber,
      checkIn: formData.checkIn,
      checkOut: formData.checkOut,
      nightsCount: nights,
      guestsCount: 2,
      currency: formData.currency,
      bookingType: formData.bookingType,
      companyOrGroupName: formData.bookingType === 'group' ? formData.companyOrGroupName : undefined,
      source: formData.source,
      status: 'confirmed',
      nightlyRate: nightlyRate,
      totalAmount,
      discount: formData.discount,
      amountPaid: formData.amountPaid,
      balanceDue,
      paymentMethod: formData.paymentMethod,
      paymentStatus,
      remarks: formData.remarks,
      guestIdPhoto: (formData.guestIdPhotos && formData.guestIdPhotos.length > 0) ? formData.guestIdPhotos[0] : (formData.guestIdPhoto || undefined),
      guestIdPhotos: formData.guestIdPhotos || [],
    } as any);

    if (!result.success) {
      setErrorMessage(result.error || 'Failed to create reservation.');
    } else {
      setShowModal(false);
    }
  };

  const getNights = (checkIn: string, checkOut: string) =>
    Math.max(1, Math.round((new Date(checkOut).getTime() - new Date(checkIn).getTime()) / (1000 * 60 * 60 * 24)));

  return (
    <div className="space-y-6">
      {/* Main Page Content (hidden during invoice print if viewingRes is open) */}
      <div className={`space-y-6 ${viewingRes ? 'no-print' : ''}`}>
        {/* Header & Controls */}
        <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div>
            <h2 className="text-xl font-bold text-foreground tracking-tight">
              {language === 'ar' ? 'إدارة الحجوزات والفواتير (Reservations)' : 'Reservation Management'}
            </h2>
            <p className="text-xs text-muted-foreground mt-1">
              {language === 'ar'
                ? 'إنشاء، عرض، تعديل، حذف، وطباعة فواتير الحجوزات مع منع التضارب التلقائي.'
                : 'Full booking lifecycle with view, edit, delete, and printable invoices.'}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2 no-print">
            <button
              type="button"
              onClick={() =>
                exportToExcelCSV(
                  'Reservations',
                  ['Ref #', 'Guest', 'Type', 'Group/Company', 'Room', 'Check-In', 'Check-Out', 'Total', 'Paid', 'Balance', 'Status'],
                  filtered.map(r => [
                    r.referenceNo,
                    r.guestName,
                    r.bookingType === 'group' ? 'Group' : 'Individual',
                    r.companyOrGroupName || '',
                    r.roomNumber,
                    r.checkIn,
                    r.checkOut,
                    r.totalAmount,
                    r.amountPaid,
                    r.balanceDue,
                    r.status,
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
              <span>{t.newReservation}</span>
            </button>
          </div>
        </div>

        {/* Segmented Tabs: All / Individuals / Groups */}
        <div className="inline-flex items-center gap-1 bg-surface-secondary p-1 rounded-xl border border-border text-xs no-print">
          {[
            { id: 'ALL' as const, label: language === 'ar' ? 'جميع الحجوزات' : 'All Reservations' },
            { id: 'individual' as const, label: language === 'ar' ? 'الأفراد (Individual)' : 'Individuals' },
            { id: 'group' as const, label: language === 'ar' ? 'الجروبات والشركات (Groups)' : 'Groups & Companies' },
          ].map(tab => (
            <button
              key={tab.id}
              type="button"
              onClick={() => setBookingTypeFilter(tab.id)}
              className={`px-4 py-2 rounded-lg font-bold transition-all ${bookingTypeFilter === tab.id
                  ? 'bg-card text-foreground shadow-xs border border-border/60'
                  : 'text-muted-foreground hover:text-foreground'
                }`}
            >
              {tab.label}
            </button>
          ))}
        </div>

        {/* Filter and Search Bar */}
        <div className="pms-card p-4 flex flex-wrap items-center justify-between gap-4">
          <div className="relative flex-1 min-w-[240px]">
            <Search className="w-4 h-4 absolute left-3 top-2.5 text-muted-foreground rtl:right-3 rtl:left-auto" />
            <input
              type="text"
              placeholder={t.searchPlaceholder}
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="pms-input text-xs pl-9 pr-3 rtl:pr-9 rtl:pl-3 py-2"
            />
          </div>

          <div className="flex items-center gap-2 text-xs">
            <span className="text-muted-foreground font-semibold">{language === 'ar' ? 'الحالة:' : 'Status:'}</span>
            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value)}
              className="pms-input px-3 py-2 font-semibold w-auto"
            >
              <option value="ALL">All Statuses</option>
              <option value="tentative">Tentative / Hold</option>
              <option value="confirmed">Confirmed</option>
              <option value="checked_in">Checked In</option>
              <option value="checked_out">Checked Out</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
        </div>

        {/* Reservations Table */}
        <div className="pms-card overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left rtl:text-right">
              <thead className="bg-surface-secondary border-b border-border text-foreground font-bold">
                <tr>
                  <th className="py-3 px-4">Ref #</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'النزيل' : 'Guest'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'الوحدة' : 'Room'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'التواريخ والليالي' : 'Dates & Nights'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'المصدر' : 'Source'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'الإجمالي والمدفوع' : 'Total & Paid'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'المتبقي' : 'Balance'}</th>
                  <th className="py-3 px-4">{language === 'ar' ? 'الحالة' : 'Status'}</th>
                  <th className="py-3 px-4 text-center">{language === 'ar' ? 'الإجراءات' : 'Actions'}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border/70">
                {filtered.map(res => {
                  const curr = res.currency === 'USD' ? '$' : t.currencyEGP;
                  const nights = res.nightsCount || getNights(res.checkIn, res.checkOut);
                  return (
                    <tr key={res.id} className="hover:bg-surface-secondary/50 transition-colors">
                      <td className="py-3 px-4 font-mono font-bold text-primary">{res.referenceNo}</td>
                      <td className="py-3 px-4">
                        <div className="font-semibold text-foreground">{res.guestName}</div>
                        <div className="text-[11px] text-muted-foreground tabular-nums">{res.guestPhone}</div>
                      </td>
                      <td className="py-3 px-4">
                        <span className="inline-flex px-2 py-0.5 rounded font-bold bg-surface-secondary text-foreground border border-border tabular-nums">
                          Unit {res.roomNumber}
                        </span>
                      </td>
                      <td className="py-3 px-4 text-muted-foreground tabular-nums">
                        <div className="text-foreground font-medium">{res.checkIn} → {res.checkOut}</div>
                        <div className="text-[11px] font-bold text-primary mt-0.5">
                          {nights} {language === 'ar' ? (nights > 10 ? 'ليلة' : 'ليالي') : (nights === 1 ? 'Night' : 'Nights')}
                          <span className="text-muted-foreground font-normal ml-1">({res.nightlyRate} {curr}/ليلة)</span>
                        </div>
                      </td>
                      <td className="py-3 px-4 uppercase text-[10px] font-bold text-muted-foreground">
                        <span className="px-2 py-1 rounded bg-surface-secondary border border-border">
                          {res.source.replace('_', ' ')}
                        </span>
                      </td>
                      <td className="py-3 px-4 font-medium text-foreground tabular-nums">
                        <div className="font-bold">{res.totalAmount.toLocaleString()} {curr}</div>
                        <div className="text-success text-[11px]">Paid: {res.amountPaid.toLocaleString()} {curr}</div>
                      </td>
                      <td className="py-3 px-4 font-bold text-danger tabular-nums">
                        {res.balanceDue > 0 ? `${res.balanceDue.toLocaleString()} ${curr}` : (
                          <span className="text-success font-semibold">Settled</span>
                        )}
                      </td>
                      <td className="py-3 px-4">
                        <span className={`px-2 py-0.5 rounded-full text-[11px] font-semibold ${res.status === 'checked_in' ? 'bg-indigo-100 dark:bg-indigo-950/50 text-indigo-800 dark:text-indigo-300' :
                            res.status === 'confirmed' ? 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300' :
                              res.status === 'tentative' ? 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300' :
                                'bg-surface-secondary text-muted-foreground'
                          }`}>
                          {res.status.toUpperCase()}
                        </span>
                      </td>
                      <td className="py-3 px-4">
                        <div className="flex items-center justify-center gap-1">
                          {res.status === 'confirmed' && (
                            <button
                              type="button"
                              onClick={() => updateReservationStatus(res.id, 'checked_in')}
                              className="px-2 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 font-semibold"
                              title="Check In"
                            >
                              Check-In
                            </button>
                          )}
                          {res.status === 'checked_in' && (
                            <button
                              type="button"
                              onClick={() => updateReservationStatus(res.id, 'checked_out')}
                              className="px-2 py-1 rounded-lg bg-surface-secondary text-foreground hover:bg-border font-semibold"
                              title="Check Out"
                            >
                              Check-Out
                            </button>
                          )}
                          <button
                            type="button"
                            onClick={() => setViewingRes(res)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-primary hover:bg-primary/10 transition-colors"
                            title={language === 'ar' ? 'عرض وطباعة الفاتورة' : 'View & Print Invoice'}
                          >
                            <Eye className="w-4 h-4" />
                          </button>
                          <button
                            type="button"
                            onClick={() => openEditModal(res)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-info hover:bg-info/10 transition-colors"
                            title={language === 'ar' ? 'تعديل الحجز' : 'Edit Reservation'}
                          >
                            <Pencil className="w-4 h-4" />
                          </button>
                          <button
                            type="button"
                            onClick={() => setDeletingRes(res)}
                            className="p-1.5 rounded-lg text-muted-foreground hover:text-danger hover:bg-danger/10 transition-colors"
                            title={language === 'ar' ? 'حذف الحجز' : 'Delete Reservation'}
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {/* View & Print Invoice Modal */}
      {viewingRes && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 print:static print:bg-white print:p-0" role="dialog" aria-modal="true">
          <div className="bg-white text-slate-900 rounded-2xl shadow-2xl border border-slate-200 max-w-2xl w-full p-6 sm:p-8 print-container">
            {/* Screen Action Bar */}
            <div className="flex items-center justify-between pb-4 mb-5 border-b border-slate-200 no-print">
              <span className="text-xs font-bold text-slate-500">
                {language === 'ar' ? 'معاينة الفاتورة الرسمية' : 'Official Invoice Preview'}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => window.print()}
                  className="flex items-center gap-1.5 px-4 py-2 rounded-xl gold-gradient-bg text-[#0B0F17] text-xs font-extrabold shadow-sm hover:opacity-95"
                >
                  <Printer className="w-4 h-4" />
                  <span>{language === 'ar' ? 'طباعة الفاتورة' : 'Print Invoice'}</span>
                </button>
                <button
                  type="button"
                  onClick={() => setViewingRes(null)}
                  className="p-2 rounded-xl text-slate-500 hover:bg-slate-100"
                  aria-label="Close"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            {/* Printable Invoice Header */}
            <div className="flex justify-between items-start border-b border-[#C69A39]/40 pb-5 mb-6">
              <div className="flex items-center gap-3.5">
                <div className="w-14 h-14 rounded-xl border border-slate-300 p-1 bg-white flex items-center justify-center">
                  <img src="/logo.jpg" alt="Signature House Luxor" className="w-full h-full object-contain" />
                </div>
                <div>
                  <h1 className="text-xl font-black text-slate-900 tracking-tight">SIGNATURE HOUSE LUXOR</h1>
                  <div className="text-[11px] font-bold text-[#A47B25] uppercase tracking-widest">
                    OFFICIAL GUEST INVOICE / فاتورة إقامة رسمية
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5">Luxor, Egypt • Africa/Cairo (UTC+2)</div>
                </div>
              </div>
              <div className="text-right rtl:text-left text-xs space-y-1">
                <div className="font-mono font-black text-sm text-slate-900">{viewingRes.referenceNo}</div>
                <div className="text-slate-500">Date: {viewingRes.updatedAt}</div>
                <div className="inline-block px-2 py-0.5 rounded bg-slate-100 border border-slate-300 font-bold uppercase text-[10px]">
                  {viewingRes.status.replace('_', ' ')}
                </div>
              </div>
            </div>

            {/* Guest & Stay Details */}
            <div className="grid grid-cols-2 gap-4 mb-6 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
              <div className="space-y-1.5">
                <div className="text-[10px] font-bold uppercase text-slate-400">Guest Information</div>
                <div className="font-bold text-slate-900 text-sm">{viewingRes.guestName}</div>
                <div className="text-slate-600 tabular-nums">{viewingRes.guestPhone}</div>
                <div className="text-slate-600">Guests: {viewingRes.guestsCount}</div>
              </div>
              <div className="space-y-1.5 text-right rtl:text-left">
                <div className="text-[10px] font-bold uppercase text-slate-400">Stay Details</div>
                <div className="font-bold text-slate-900 text-sm">Unit {viewingRes.roomNumber}</div>
                <div className="text-slate-600 tabular-nums">Check-In: {viewingRes.checkIn}</div>
                <div className="text-slate-600 tabular-nums">Check-Out: {viewingRes.checkOut}</div>
              </div>
            </div>

            {/* Financial Breakdown Table */}
            <table className="w-full text-xs border-collapse mb-6">
              <thead>
                <tr className="border-b border-[#C69A39]/35 bg-slate-50 text-slate-800">
                  <th className="py-2.5 px-3 text-left rtl:text-right font-bold">Description / البيان</th>
                  <th className="py-2.5 px-3 text-center font-bold">Nights</th>
                  <th className="py-2.5 px-3 text-right rtl:text-left font-bold">Nightly Rate</th>
                  <th className="py-2.5 px-3 text-right rtl:text-left font-bold">Total</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200">
                <tr>
                  <td className="py-3 px-3 font-semibold">Accommodation — Unit {viewingRes.roomNumber}</td>
                  <td className="py-3 px-3 text-center tabular-nums">{getNights(viewingRes.checkIn, viewingRes.checkOut)}</td>
                  <td className="py-3 px-3 text-right rtl:text-left tabular-nums">{viewingRes.nightlyRate.toLocaleString()} EGP</td>
                  <td className="py-3 px-3 text-right rtl:text-left font-bold tabular-nums">{viewingRes.totalAmount.toLocaleString()} EGP</td>
                </tr>
              </tbody>
            </table>

            {/* Totals Summary */}
            <div className="flex justify-end">
              <div className="w-full sm:w-64 space-y-2 text-xs border-t border-slate-200 pt-4">
                <div className="flex justify-between text-slate-600">
                  <span>Subtotal:</span>
                  <span className="font-semibold tabular-nums">{viewingRes.totalAmount.toLocaleString()} EGP</span>
                </div>
                {viewingRes.discount > 0 && (
                  <div className="flex justify-between text-slate-600">
                    <span>Discount:</span>
                    <span className="font-semibold tabular-nums">-{viewingRes.discount.toLocaleString()} EGP</span>
                  </div>
                )}
                <div className="flex justify-between text-emerald-700 font-bold">
                  <span>Amount Paid:</span>
                  <span className="tabular-nums">{viewingRes.amountPaid.toLocaleString()} {t.currencyEGP}</span>
                </div>
                {systemSettings.vatEnabled && (
                  <div className="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>{language === 'ar' ? `ضريبة القيمة المضافة (${systemSettings.vatRate}%)` : `VAT (${systemSettings.vatRate}%)`}:</span>
                    <span className="tabular-nums">{systemSettings.taxRegistrationNumber}</span>
                  </div>
                )}
                <div className="flex justify-between text-sm font-black text-slate-900 border-t border-[#C69A39]/50 pt-2.5">
                  <span>Balance Due:</span>
                  <span className="tabular-nums">{viewingRes.balanceDue.toLocaleString()} EGP</span>
                </div>
              </div>
            </div>

            {viewingRes.remarks && (
              <div className="mt-6 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600">
                <span className="font-bold text-slate-800">Notes: </span>
                {viewingRes.remarks}
              </div>
            )}

            <div className="mt-8 pt-4 border-t border-slate-200 text-center text-[10px] text-slate-500">
              Thank you for choosing Signature House Luxor • Generated electronically by SHL PMS
            </div>
          </div>
        </div>
      )}

      {/* Create / Edit Reservation Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black/70 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-xl w-full max-h-[90vh] flex flex-col p-0 shadow-2xl overflow-hidden rounded-2xl border border-border">
            {/* Modal Header */}
            <div className="px-6 py-4 border-b border-border flex items-center justify-between shrink-0 bg-surface-secondary/50">
              <h3 className="text-base font-bold text-foreground">
                {editingResId
                  ? (language === 'ar' ? 'تعديل بيانات الحجز' : 'Edit Reservation')
                  : (language === 'ar' ? 'تسجيل حجز جديد (فحص التضارب الفوري)' : 'Create New Reservation (Live Overlap Check)')}
              </h3>
              <button
                type="button"
                onClick={() => setShowModal(false)}
                className="p-1.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-colors"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            {/* Modal Scrollable Body */}
            <div className="px-6 py-5 overflow-y-auto max-h-[calc(90vh-130px)] flex-1 space-y-4 text-xs">
              {errorMessage && (
                <div className="p-3 rounded-xl bg-danger/10 border border-danger/30 text-danger text-xs flex items-center gap-2">
                  <AlertTriangle className="w-4 h-4 shrink-0" />
                  <span>{errorMessage}</span>
                </div>
              )}

              <form id="reservation-form" onSubmit={handleSave} className="space-y-4 text-xs">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'اسم النزيل بالكامل *' : 'Guest Full Name *'}
                    </label>
                    <input
                      type="text"
                      required
                      placeholder={language === 'ar' ? 'مثال: محمد السيد' : 'e.g. John Doe'}
                      value={formData.guestName}
                      onChange={(e) => setFormData({ ...formData, guestName: e.target.value })}
                      className="pms-input p-2.5"
                    />
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'رقم الهاتف / الواتساب *' : 'Phone Number *'}
                    </label>
                    <input
                      type="text"
                      required
                      placeholder={language === 'ar' ? 'مثال: 01012345678' : '+20 10 1234 5678'}
                      value={formData.guestPhone}
                      onChange={(e) => setFormData({ ...formData, guestPhone: e.target.value })}
                      className="pms-input p-2.5"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'اختر الغرفة / الجناح (25 وحدة) *' : 'Select Room (25 Units) *'}
                    </label>
                    <select
                      value={formData.roomId}
                      onChange={(e) => {
                        const sel = rooms.find(r => r.id === e.target.value);
                        setFormData({
                          ...formData,
                          roomId: e.target.value,
                          nightlyRate: sel ? sel.baseRateEGP : formData.nightlyRate
                        });
                      }}
                      className="pms-input p-2.5"
                    >
                      {rooms
                        .filter(r => editingResId ? true : isDateRangeAvailable(r.id, formData.checkIn, formData.checkOut))
                        .map(r => (
                        <option key={r.id} value={r.id}>
                          {language === 'ar' ? `الوحدة ${r.roomNumber} (${r.floorLabel}) — ${r.type}` : `Unit ${r.roomNumber} (${r.floorLabel}) — ${r.type}`}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'قناة الحجز' : 'Booking Channel'}
                    </label>
                    <select
                      value={formData.source}
                      onChange={(e) => setFormData({ ...formData, source: e.target.value as Reservation['source'] })}
                      className="pms-input p-2.5"
                    >
                      <option value="reception">{language === 'ar' ? 'مكتب الاستقبال (Reception)' : 'Reception / Front Desk'}</option>
                      <option value="official_website">{language === 'ar' ? 'الموقع الرسمي (Official Website)' : 'Official Website'}</option>
                      <option value="booking_com">Booking.com</option>
                      <option value="airbnb">Airbnb</option>
                      <option value="agoda">Agoda</option>
                    </select>
                  </div>
                </div>

                {/* ── Room Details Card ── */}
                {(() => {
                  const selRoom = rooms.find(r => r.id === formData.roomId);
                  if (!selRoom) return null;
                  return (
                    <div className="flex gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700">
                      {/* Thumbnail */}
                      <div className="w-20 h-20 rounded-lg overflow-hidden shrink-0 bg-slate-200 dark:bg-slate-800 flex items-center justify-center">
                        {selRoom.image ? (
                          <img src={selRoom.image} alt={selRoom.type} onError={(e) => { (e.target as HTMLImageElement).src = '/logo.jpg'; }} className="w-full h-full object-cover" />
                        ) : (
                          <span className="text-[9px] text-slate-400 font-semibold text-center px-1">
                            {language === 'ar' ? 'بدون صورة' : 'No Photo'}
                          </span>
                        )}
                      </div>
                      {/* Info */}
                      <div className="flex-1 min-w-0">
                        <div className="text-xs font-bold text-slate-800 dark:text-slate-100 mb-1">
                          {language === 'ar' ? `الوحدة ${selRoom.roomNumber} — ${selRoom.type}` : `Unit ${selRoom.roomNumber} — ${selRoom.type}`}
                        </div>
                        <div className="text-[11px] text-slate-500 dark:text-slate-400 mb-2">{selRoom.floorLabel} · {selRoom.beds}</div>
                        <div className="flex flex-wrap gap-1.5">
                          {selRoom.maxAdults > 0 && (
                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 text-[10px] font-semibold border border-blue-200 dark:border-blue-700">
                              👥 {selRoom.maxAdults} {language === 'ar' ? 'بالغين' : 'Adults'}
                            </span>
                          )}
                          {selRoom.maxChildren > 0 && (
                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 text-[10px] font-semibold border border-purple-200 dark:border-purple-700">
                              🧒 {selRoom.maxChildren} {language === 'ar' ? 'أطفال' : 'Children'}
                            </span>
                          )}
                          {selRoom.maxInfants > 0 && (
                            <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-pink-50 dark:bg-pink-900/30 text-pink-700 dark:text-pink-300 text-[10px] font-semibold border border-pink-200 dark:border-pink-700">
                              👶 {selRoom.maxInfants} {language === 'ar' ? 'رضع' : 'Infants'}
                            </span>
                          )}
                          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 text-[10px] font-bold border border-amber-200 dark:border-amber-700">
                            💰 {selRoom.baseRateEGP} EGP{selRoom.baseRateUSD ? ` / $${selRoom.baseRateUSD}` : ''} / {language === 'ar' ? 'ليلة' : 'night'}
                          </span>
                        </div>
                      </div>
                    </div>
                  );
                })()}

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'تاريخ الوصول *' : 'Check-In Date *'}
                    </label>
                    <input
                      type="date"
                      required
                      value={formData.checkIn}
                      onChange={(e) => setFormData({ ...formData, checkIn: e.target.value })}
                      className="pms-input p-2.5"
                    />
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'تاريخ المغادرة *' : 'Check-Out Date *'}
                    </label>
                    <input
                      type="date"
                      required
                      value={formData.checkOut}
                      onChange={(e) => setFormData({ ...formData, checkOut: e.target.value })}
                      className="pms-input p-2.5"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'العملة' : 'Currency'}
                    </label>
                    <select
                      value={formData.currency}
                      onChange={(e) => {
                        const newCurr = e.target.value as 'EGP' | 'USD';
                        const selRoom = rooms.find(r => r.id === formData.roomId);
                        const baseEGP = selRoom ? selRoom.baseRateEGP : 1200;
                        const rate = newCurr === 'USD' ? Math.round(baseEGP / 50) : baseEGP;
                        setFormData({ ...formData, currency: newCurr, nightlyRate: rate });
                      }}
                      className="pms-input p-2.5 font-bold text-primary"
                    >
                      <option value="EGP">EGP (جنيه مصري)</option>
                      <option value="USD">USD (دولار أمريكي)</option>
                    </select>
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'سعر الليلة' : 'Nightly Rate'}
                    </label>
                    <input
                      type="number"
                      value={formData.nightlyRate}
                      onChange={(e) => setFormData({ ...formData, nightlyRate: Number(e.target.value) })}
                      className="pms-input p-2.5 font-bold"
                    />
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'عدد الليالي' : 'Nights Count'}
                    </label>
                    <input
                      type="number"
                      min={1}
                      value={formData.nightsCount}
                      onChange={(e) => {
                        const n = Math.max(1, Number(e.target.value));
                        const inDate = new Date(formData.checkIn);
                        inDate.setDate(inDate.getDate() + n);
                        const outStr = inDate.toISOString().split('T')[0];
                        setFormData({ ...formData, nightsCount: n, checkOut: outStr });
                      }}
                      className="pms-input p-2.5 font-black text-primary"
                    />
                  </div>
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'العربون / المدفوع' : 'Deposit / Paid'}
                    </label>
                    <input
                      type="text"
                      inputMode="decimal"
                      value={formData.amountPaid === 0 ? '' : String(formData.amountPaid)}
                      placeholder="0"
                      onChange={(e) => {
                        const cleaned = e.target.value.replace(/[^0-9.]/g, '');
                        setFormData({ ...formData, amountPaid: cleaned === '' ? 0 : Number(cleaned) });
                      }}
                      className="pms-input p-2.5"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-foreground mb-1.5">
                      {language === 'ar' ? 'طريقة الدفع' : 'Payment Method'}
                    </label>
                    <select
                      value={formData.paymentMethod}
                      onChange={(e) => setFormData({ ...formData, paymentMethod: e.target.value as PaymentMethod })}
                      className="pms-input p-2.5"
                    >
                      <option value="cash">{language === 'ar' ? 'نقدي (Cash)' : 'Cash'}</option>
                      <option value="visa">{language === 'ar' ? 'فيزا / بطاقة بنكية (Visa)' : 'Visa / Card'}</option>
                      <option value="booking_com">{language === 'ar' ? 'دفع عبر Booking.com' : 'Booking.com Payment'}</option>
                      <option value="bank_transfer">{language === 'ar' ? 'تحويل بنكي' : 'Bank Transfer'}</option>
                      <option value="instapay">{language === 'ar' ? 'إنستاباي (InstaPay)' : 'InstaPay'}</option>
                      <option value="vodafone_cash">{language === 'ar' ? 'فودافون كاش' : 'Vodafone Cash'}</option>
                    </select>
                  </div>
                </div>

                {/* Live Price Calculator Summary Bar */}
                <div className="p-3 rounded-xl bg-surface-secondary border border-border flex items-center justify-between text-xs">
                  <span className="text-muted-foreground font-medium">
                    {language === 'ar' ? 'إجمالي الحساب المحسوب تلقائياً:' : 'Calculated Total:'}
                  </span>
                  <span className="font-extrabold text-primary text-sm">
                    {formData.nightsCount} {language === 'ar' ? 'ليالي' : 'nights'} × {formData.nightlyRate} = {(formData.nightsCount * formData.nightlyRate).toLocaleString()} {formData.currency === 'USD' ? 'USD ($)' : 'EGP (ج.م)'}
                  </span>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-foreground font-bold mb-1">
                      {language === 'ar' ? 'نوع الحجز (أفراد / جروب)' : 'Booking Type'}
                    </label>
                    <select
                      value={formData.bookingType}
                      onChange={(e) => setFormData({ ...formData, bookingType: e.target.value as 'individual' | 'group' })}
                      className="pms-input p-2.5"
                    >
                      <option value="individual">{language === 'ar' ? 'أفراد منفصلين (Individual)' : 'Individual'}</option>
                      <option value="group">{language === 'ar' ? 'جروب / شركة سياحة (Group)' : 'Group / Corporate'}</option>
                    </select>
                  </div>
                  {formData.bookingType === 'group' && (
                    <div>
                      <label className="block text-foreground font-bold mb-1">
                        {language === 'ar' ? 'اسم الشركة أو الجروب' : 'Company / Group Name'}
                      </label>
                      <input
                        type="text"
                        required
                        placeholder={language === 'ar' ? 'مثال: شركة الأقصر للسياحة' : 'e.g. Luxor Travel Co.'}
                        value={formData.companyOrGroupName}
                        onChange={(e) => setFormData({ ...formData, companyOrGroupName: e.target.value })}
                        className="pms-input p-2.5"
                      />
                    </div>
                  )}
                </div>

                <div>
                  <label className="block text-foreground font-bold mb-1">
                    {language === 'ar' ? 'ملاحظات وطلبات خاصة للنزيل' : 'Remarks & Guest Notes'}
                  </label>
                  <input
                    type="text"
                    placeholder={language === 'ar' ? 'مثال: طلب إطلالة على النيل، وصول متأخر، سرير إضافي...' : 'e.g. Nile view requested, late arrival'}
                    value={formData.remarks}
                    onChange={(e) => setFormData({ ...formData, remarks: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>

                {/* Guest ID / Passport Photos Upload (Multiple) */}
                <div>
                  <div className="flex items-center justify-between mb-1.5">
                    <label className="block text-foreground font-bold">
                      📎 {language === 'ar' ? 'وثائق الهوية وجواز السفر' : 'Guest ID / Passport Documents'} ({(formData.guestIdPhotos || []).length} {language === 'ar' ? 'صور مرفوعة' : 'photos'})
                    </label>
                    <span className="text-[10px] text-muted-foreground">
                      {language === 'ar' ? 'اختر صورة واحدة أو عدة صور ممسوحة' : 'Select one or multiple scans'}
                    </span>
                  </div>

                  {/* Previews grid if any photos uploaded */}
                  {(formData.guestIdPhotos && formData.guestIdPhotos.length > 0) ? (
                    <div className="grid grid-cols-3 sm:grid-cols-4 gap-2 mb-2">
                      {formData.guestIdPhotos.map((photoUrl, pIdx) => (
                        <div key={pIdx} className="relative h-24 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-900 border border-border group cursor-pointer">
                          <img
                            src={photoUrl}
                            alt={`ID-${pIdx}`}
                            className="w-full h-full object-cover transition-transform group-hover:scale-105"
                            onClick={() => setPreviewPhotoModal(photoUrl)}
                          />
                          <button
                            type="button"
                            onClick={(e) => {
                              e.stopPropagation();
                              const updatedList = (formData.guestIdPhotos || []).filter((_, i) => i !== pIdx);
                              setFormData({
                                ...formData,
                                guestIdPhoto: updatedList[0] || '',
                                guestIdPhotos: updatedList,
                              });
                            }}
                            className="absolute top-1 right-1 bg-black/70 hover:bg-rose-600 text-white rounded-full p-1 transition-colors z-10"
                            title={language === 'ar' ? 'حذف هذه الوثيقة' : 'Remove document'}
                          >
                            <X className="w-3 h-3" />
                          </button>
                        </div>
                      ))}
                    </div>
                  ) : null}

                  <label className="flex items-center justify-center gap-2 cursor-pointer w-full px-4 py-3 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl hover:border-[#C69A39] bg-surface-secondary/30 hover:bg-surface-secondary/70 transition-colors">
                    <Upload className="w-4 h-4 text-primary" />
                    <span className="text-foreground text-xs font-semibold">
                      {language === 'ar' ? '+ اضغط هنا لرفع صور الهوية / جواز السفر (يدعم عدة صور JPG, PNG)' : '+ Upload multiple ID / passport photos (JPG, PNG)'}
                    </span>
                    <input
                      ref={idFileInputRef}
                      type="file"
                      accept="image/*"
                      multiple
                      className="hidden"
                      onChange={(e) => {
                        const files = e.target.files;
                        if (!files || files.length === 0) return;
                        const fileList = Array.from(files);
                        let loaded = 0;
                        const newUrls: string[] = [];
                        fileList.forEach(file => {
                          const reader = new FileReader();
                          reader.onload = (ev) => {
                            const url = ev.target?.result as string;
                            if (url) newUrls.push(url);
                            loaded++;
                            if (loaded === fileList.length) {
                              setFormData(prev => {
                                const existing = prev.guestIdPhotos || (prev.guestIdPhoto ? [prev.guestIdPhoto] : []);
                                const merged = [...existing, ...newUrls];
                                return {
                                  ...prev,
                                  guestIdPhoto: merged[0] || '',
                                  guestIdPhotos: merged,
                                };
                              });
                            }
                          };
                          reader.readAsDataURL(file);
                        });
                        if (e.target) e.target.value = '';
                      }}
                    />
                  </label>
                </div>
              </form>
            </div>

            {/* Sticky Modal Footer Actions */}
            <div className="px-6 py-3.5 border-t border-border bg-surface-secondary/80 flex items-center justify-between shrink-0">
              <span className="text-[11px] font-bold text-foreground">
                {formData.nightsCount} {language === 'ar' ? 'ليالي' : 'nights'} · {(formData.nightsCount * formData.nightlyRate).toLocaleString()} {formData.currency === 'USD' ? '$' : 'EGP'}
              </span>
              <div className="flex items-center gap-2.5">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 font-bold text-muted-foreground hover:text-foreground rounded-xl transition-colors text-xs"
                >
                  {language === 'ar' ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  form="reservation-form"
                  className="pms-btn-primary px-5 py-2 text-xs font-bold shadow-md hover:opacity-95"
                >
                  {editingResId
                    ? (language === 'ar' ? 'حفظ التعديلات' : 'Save Changes')
                    : (language === 'ar' ? 'تأكيد الحجز' : 'Confirm & Reserve')}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Fullscreen Photo Lightbox Modal */}
      {previewPhotoModal && (
        <div
          className="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center p-4 z-50 no-print"
          onClick={() => setPreviewPhotoModal(null)}
        >
          <div className="relative max-w-4xl max-h-[90vh] flex flex-col items-center">
            <img
              src={previewPhotoModal}
              alt="Document Preview"
              className="max-w-full max-h-[85vh] object-contain rounded-xl shadow-2xl"
            />
            <button
              type="button"
              onClick={() => setPreviewPhotoModal(null)}
              className="absolute -top-3 -right-3 bg-white text-black hover:bg-rose-600 hover:text-white rounded-full p-2 shadow-lg transition-colors"
            >
              <X className="w-5 h-5" />
            </button>
          </div>
        </div>
      )}

      {/* Delete Confirmation Modal */}
      {deletingRes && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 no-print" role="dialog" aria-modal="true">
          <div className="pms-card max-w-sm w-full p-6 shadow-2xl space-y-4">
            <h3 className="text-base font-bold text-foreground">
              {language === 'ar' ? 'تأكيد حذف الحجز' : 'Confirm Delete Reservation'}
            </h3>
            <p className="text-xs text-muted-foreground leading-relaxed">
              {language === 'ar'
                ? `هل أنت متأكد من حذف حجز ${deletingRes.guestName} (${deletingRes.referenceNo})؟ لا يمكن التراجع عن هذه العملية.`
                : `Are you sure you want to delete reservation ${deletingRes.referenceNo} for ${deletingRes.guestName}?`}
            </p>
            <div className="flex justify-end gap-2 pt-2">
              <button
                type="button"
                onClick={() => setDeletingRes(null)}
                className="px-4 py-2 text-xs font-bold text-muted-foreground hover:text-foreground rounded-xl"
              >
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={() => {
                  deleteReservation(deletingRes.id);
                  setDeletingRes(null);
                }}
                className="px-4 py-2 text-xs font-bold bg-danger text-white rounded-xl hover:opacity-90"
              >
                {language === 'ar' ? 'حذف نهائي' : 'Delete'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
