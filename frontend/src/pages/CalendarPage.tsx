import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Reservation } from '../types';
import { ChevronLeft, ChevronRight, Calendar as CalendarIcon } from 'lucide-react';

export const CalendarPage: React.FC = () => {
  const { rooms, reservations, t, language } = useApp();
  const [selectedFloor, setSelectedFloor] = useState<number | 'ALL'>('ALL');
  const [selectedRes, setSelectedRes] = useState<Reservation | null>(null);
  const getTodayStr = () => new Date().toISOString().split('T')[0];
  const [startDateStr, setStartDateStr] = useState(getTodayStr);
  const [daysCount, setDaysCount] = useState<7 | 14 | 30>(14);

  const shiftDays = (delta: number) => {
    const d = new Date(startDateStr);
    d.setDate(d.getDate() + delta);
    setStartDateStr(d.toISOString().split('T')[0]);
  };

  const jumpToToday = () => {
    setStartDateStr(getTodayStr());
  };

  const baseStartDate = new Date(startDateStr);

  const dateHeaders = Array.from({ length: daysCount }, (_, i) => {
    const d = new Date(baseStartDate);
    d.setDate(baseStartDate.getDate() + i);
    return {
      dateStr: d.toISOString().split('T')[0],
      dayName: d.toLocaleDateString(language === 'ar' ? 'ar-EG' : 'en-US', { weekday: 'short' }),
      dayNumber: d.getDate(),
      monthName: d.toLocaleDateString(language === 'ar' ? 'ar-EG' : 'en-US', { month: 'short' }),
      isToday: d.toISOString().split('T')[0] === '2026-11-25',
    };
  });

  const filteredRooms = rooms.filter(r => selectedFloor === 'ALL' || r.floor === selectedFloor);

  const getStatusColor = (status: Reservation['status']) => {
    switch (status) {
      case 'checked_in': return 'bg-indigo-600 text-white';
      case 'confirmed': return 'bg-emerald-600 text-white';
      case 'tentative': return 'bg-amber-500 text-black';
      case 'checked_out': return 'bg-slate-400 dark:bg-slate-600 text-white';
      default: return 'bg-slate-500 text-white';
    }
  };

  return (
    <div className="space-y-6">
      {/* Calendar Header Controls */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-colors">
        <div>
          <h2 className="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
            {t.calendarTitle}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {t.calendarSubtitle}
          </p>
        </div>

        {/* Date Navigation & Floor Filter */}
        <div className="flex flex-wrap items-center gap-3">
          {/* Date Navigation */}
          <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs">
            <button
              type="button"
              onClick={() => shiftDays(-7)}
              className="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800 transition-colors"
              title={language === 'ar' ? 'الأسبوع السابق' : 'Previous 7 days'}
            >
              <ChevronLeft className="w-4 h-4 rtl:rotate-180" />
            </button>
            <button
              type="button"
              onClick={jumpToToday}
              className="px-2.5 py-1 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-800 transition-colors"
            >
              {language === 'ar' ? 'اليوم' : 'Today'}
            </button>
            <div className="flex items-center gap-1 px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
              <CalendarIcon className="w-3.5 h-3.5 text-[#C69A39]" />
              <input
                type="date"
                value={startDateStr}
                onChange={(e) => e.target.value && setStartDateStr(e.target.value)}
                className="bg-transparent text-xs font-bold text-slate-900 dark:text-white outline-none"
              />
            </div>
            <button
              type="button"
              onClick={() => shiftDays(7)}
              className="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800 transition-colors"
              title={language === 'ar' ? 'الأسبوع التالي' : 'Next 7 days'}
            >
              <ChevronRight className="w-4 h-4 rtl:rotate-180" />
            </button>
          </div>

          {/* Range Selector */}
          <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs">
            {([7, 14, 30] as const).map(cnt => (
              <button
                key={cnt}
                type="button"
                onClick={() => setDaysCount(cnt)}
                className={`px-2.5 py-1.5 rounded-lg font-bold transition-all ${
                  daysCount === cnt
                    ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'
                }`}
              >
                {cnt} {language === 'ar' ? 'يوم' : 'Days'}
              </button>
            ))}
          </div>

          {/* Floor Filter */}
          <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs">
            {[
              { id: 'ALL' as const, label: t.allFloors },
              { id: 1 as const, label: t.floor1 },
              { id: 2 as const, label: t.floor2 },
              { id: 3 as const, label: t.floor3 },
            ].map(tab => (
              <button
                key={String(tab.id)}
                onClick={() => setSelectedFloor(tab.id)}
                className={`px-3 py-1.5 rounded-lg font-bold transition-all ${
                  selectedFloor === tab.id
                    ? 'gold-gradient-bg text-black shadow-xs'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>
        </div>
      </div>

      {/* Visual Status Legend */}
      <div className="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600 dark:text-slate-300 bg-white dark:bg-[#0E131F] p-3.5 rounded-2xl border border-slate-200 dark:border-slate-800 transition-colors">
        <span className="text-slate-400 font-bold">{t.statusLegend}</span>
        <div className="flex items-center gap-1.5"><div className="w-3 h-3 rounded bg-indigo-600"></div><span>{t.statusCheckedIn}</span></div>
        <div className="flex items-center gap-1.5"><div className="w-3 h-3 rounded bg-emerald-600"></div><span>{t.statusConfirmed}</span></div>
        <div className="flex items-center gap-1.5"><div className="w-3 h-3 rounded bg-amber-500"></div><span>{t.statusTentative}</span></div>
        <div className="flex items-center gap-1.5"><div className="w-3 h-3 rounded bg-slate-400 dark:bg-slate-600"></div><span>{t.statusCheckedOut}</span></div>
        <div className="flex items-center gap-1.5"><div className="w-3 h-3 rounded bg-orange-400"></div><span>{t.statusMaintenance}</span></div>
      </div>

      {/* Grid Timeline Canvas */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-x-auto transition-colors">
        <div style={{ minWidth: `${160 + daysCount * 62}px` }}>
          {/* Header Row: Dates */}
          <div
            style={{ gridTemplateColumns: `160px repeat(${daysCount}, minmax(60px, 1fr))` }}
            className="grid border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/70 text-slate-700 dark:text-slate-300 font-semibold text-xs text-center sticky top-0 z-10"
          >
            <div className="p-3 text-left rtl:text-right border-r rtl:border-l border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 flex items-center justify-between">
              <span>{t.roomUnitHeader}</span>
              <span className="text-[10px] text-slate-400 font-normal">{t.total25}</span>
            </div>
            {dateHeaders.map((dh) => (
              <div
                key={dh.dateStr}
                className={`p-2 border-r rtl:border-l border-slate-200 dark:border-slate-800 ${
                  dh.isToday ? 'bg-[#C69A39]/15 text-[#A47B25] dark:text-[#DFB75A] font-bold' : ''
                }`}
              >
                <div className="text-[10px] uppercase text-slate-400">{dh.dayName}</div>
                <div className="text-sm">{dh.dayNumber}</div>
                <div className="text-[9px] text-slate-500 dark:text-slate-400">{dh.monthName}</div>
              </div>
            ))}
          </div>

          {/* Room Rows */}
          <div className="divide-y divide-slate-100 dark:divide-slate-800/70 text-xs">
            {filteredRooms.map((room) => {
              const roomReservations = reservations.filter(r => r.roomId === room.id && r.status !== 'cancelled');

              return (
                <div
                  key={room.id}
                  style={{ gridTemplateColumns: `160px repeat(${daysCount}, minmax(60px, 1fr))` }}
                  className="grid hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors h-14"
                >
                  {/* Room Column */}
                  <div className="p-2.5 border-r rtl:border-l border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 flex flex-col justify-center">
                    <div className="flex items-center justify-between">
                      <span className="font-bold text-slate-900 dark:text-white text-sm">{room.roomNumber}</span>
                      <span className="text-[10px] text-slate-400">{room.floorLabel.split(' ')[0]}</span>
                    </div>
                    <div className="text-[10px] text-slate-500 dark:text-slate-400 truncate">{room.type}</div>
                  </div>

                  {/* 14 Day Cells */}
                  {dateHeaders.map((dh) => {
                    const currentTimestamp = new Date(dh.dateStr).getTime();

                    const matchedRes = roomReservations.find(res => {
                      const start = new Date(res.checkIn).getTime();
                      const end = new Date(res.checkOut).getTime();
                      return currentTimestamp >= start && currentTimestamp < end;
                    });

                    const isStartDay = matchedRes && matchedRes.checkIn === dh.dateStr;

                    return (
                      <div
                        key={dh.dateStr}
                        className={`relative border-r rtl:border-l border-slate-100 dark:border-slate-800/60 flex items-center justify-center p-0.5 ${
                          dh.isToday ? 'bg-[#C69A39]/5' : ''
                        }`}
                      >
                        {matchedRes && isStartDay ? (
                          <div
                            onClick={() => setSelectedRes(matchedRes)}
                            className={`absolute left-0 right-0 z-10 px-2 py-1 mx-1 rounded text-[11px] font-semibold truncate shadow-xs cursor-pointer hover:opacity-90 transition-opacity ${getStatusColor(matchedRes.status)}`}
                            title={`${matchedRes.guestName} (${matchedRes.status})`}
                          >
                            {matchedRes.guestName}
                          </div>
                        ) : matchedRes ? (
                          <div
                            onClick={() => setSelectedRes(matchedRes)}
                            className={`w-full h-7 cursor-pointer ${getStatusColor(matchedRes.status)} opacity-85`}
                          />
                        ) : null}
                      </div>
                    );
                  })}
                </div>
              );
            })}
          </div>
        </div>
      </div>

      {/* Reservation Details Modal */}
      {selectedRes && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
          <div className="bg-white dark:bg-[#0E131F] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-6 transition-colors">
            <div className="flex justify-between items-start mb-4">
              <div>
                <span className="text-xs font-mono text-[#C69A39] font-bold">{selectedRes.referenceNo}</span>
                <h3 className="text-lg font-bold text-slate-900 dark:text-white">{selectedRes.guestName}</h3>
              </div>
              <span className={`px-2.5 py-1 rounded-full text-xs font-semibold ${getStatusColor(selectedRes.status)}`}>
                {selectedRes.status.toUpperCase()}
              </span>
            </div>

            <div className="space-y-3 text-xs border-y border-slate-100 dark:border-slate-800 py-4 mb-4">
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.roomUnitLabel}</span>
                <span className="font-bold text-slate-900 dark:text-white">{selectedRes.roomNumber}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.datesLabel}</span>
                <span className="font-semibold text-slate-800 dark:text-slate-200">{selectedRes.checkIn} {t.toLabel} {selectedRes.checkOut}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.bookingSourceLabel}</span>
                <span className="font-semibold text-slate-800 dark:text-slate-200 uppercase">{selectedRes.source}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.guestsCountLabel}</span>
                <span className="font-semibold text-slate-800 dark:text-slate-200">{selectedRes.guestsCount} {t.persons}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.totalRateLabel}</span>
                <span className="font-bold text-slate-900 dark:text-white">{selectedRes.totalAmount} {t.currencyEGP}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.amountPaidLabel}</span>
                <span className="font-semibold text-emerald-600 dark:text-emerald-400">{selectedRes.amountPaid} {t.currencyEGP}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.balanceDueLabel}</span>
                <span className="font-bold text-rose-600 dark:text-rose-400">{selectedRes.balanceDue} {t.currencyEGP}</span>
              </div>
              {selectedRes.remarks && (
                <div className="pt-2 border-t border-slate-100 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                  <span className="font-semibold text-slate-700 dark:text-slate-200">{t.remarksLabel} </span>
                  {selectedRes.remarks}
                </div>
              )}
            </div>

            <div className="flex justify-end">
              <button
                onClick={() => setSelectedRes(null)}
                className="px-4 py-2 text-xs font-bold bg-slate-900 dark:bg-slate-800 text-white rounded-xl hover:bg-slate-800 dark:hover:bg-slate-700 transition-colors"
              >
                {t.close}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
