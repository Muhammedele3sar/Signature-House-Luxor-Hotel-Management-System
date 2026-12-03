import React from 'react';
import { useApp } from '../context/AppContext';
import { LogIn, LogOut, UserCheck } from 'lucide-react';
import { Link } from 'react-router-dom';

export const FrontDeskPage: React.FC = () => {
  const { reservations, updateReservationStatus, t } = useApp();

  const todayStr = '2026-11-25';
  const arrivals = reservations.filter(r => r.checkIn === todayStr && r.status === 'confirmed');
  const departures = reservations.filter(r => r.checkOut === todayStr && r.status === 'checked_in');
  const inHouse = reservations.filter(r => r.status === 'checked_in');

  return (
    <div className="space-y-6">
      {/* Front Desk Hero */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-colors">
        <div>
          <h2 className="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
            {t.frontDeskTitle}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {t.frontDeskSubtitle}
          </p>
        </div>

        <Link
          to="/reservations"
          className="px-4 py-2.5 gold-gradient-bg text-black text-xs font-extrabold rounded-xl transition-all shadow-xs hover:opacity-90"
        >
          + {t.newReservation}
        </Link>
      </div>

      {/* 3 Operational Columns */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Column 1: Today's Arrivals */}
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col overflow-hidden transition-colors">
          <div className="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-blue-50/40 dark:bg-blue-950/20">
            <h3 className="font-bold text-slate-900 dark:text-white text-xs flex items-center gap-2">
              <LogIn className="w-4 h-4 text-blue-600 dark:text-blue-400" />
              <span>{t.metricTodayArrivals} ({arrivals.length})</span>
            </h3>
            <span className="text-[10px] text-blue-700 dark:text-blue-400 font-bold uppercase">{t.pendingCheckIn}</span>
          </div>

          <div className="p-4 space-y-3 flex-1 overflow-y-auto">
            {arrivals.length === 0 ? (
              <div className="text-center py-8 text-xs text-slate-400">
                {t.noArrivalsToday}
              </div>
            ) : (
              arrivals.map(res => (
                <div key={res.id} className="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 space-y-2">
                  <div className="flex justify-between items-start">
                    <div>
                      <div className="font-bold text-slate-900 dark:text-white text-xs">{res.guestName}</div>
                      <div className="text-[11px] text-slate-500 dark:text-slate-400">{t.unitLabel} {res.roomNumber} • {res.guestsCount} {t.guests}</div>
                    </div>
                    <span className="text-[11px] font-mono font-bold text-[#C69A39]">{res.referenceNo}</span>
                  </div>
                  <div className="text-[11px] text-slate-600 dark:text-slate-300 flex justify-between">
                    <span>{t.rateLabel} {res.totalAmount} {t.currencyEGP}</span>
                    <span className={res.balanceDue > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-emerald-600 dark:text-emerald-400'}>
                      {t.dueLabel} {res.balanceDue} {t.currencyEGP}
                    </span>
                  </div>
                  <button
                    onClick={() => updateReservationStatus(res.id, 'checked_in')}
                    className="w-full mt-2 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition-colors"
                  >
                    {t.completeCheckInBtn}
                  </button>
                </div>
              ))
            )}
          </div>
        </div>

        {/* Column 2: In-House Guests */}
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col overflow-hidden transition-colors">
          <div className="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-indigo-50/40 dark:bg-indigo-950/20">
            <h3 className="font-bold text-slate-900 dark:text-white text-xs flex items-center gap-2">
              <UserCheck className="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
              <span>{t.metricStayingGuests} ({inHouse.length})</span>
            </h3>
            <span className="text-[10px] text-indigo-700 dark:text-indigo-400 font-bold uppercase">{t.activeStays}</span>
          </div>

          <div className="p-4 space-y-3 flex-1 overflow-y-auto">
            {inHouse.map(res => (
              <div key={res.id} className="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 space-y-2">
                <div className="flex justify-between items-start">
                  <div>
                    <div className="font-bold text-slate-900 dark:text-white text-xs">{res.guestName}</div>
                    <div className="text-[11px] text-slate-500 dark:text-slate-400">{t.unitLabel} {res.roomNumber} • {t.checkoutLabel} {res.checkOut}</div>
                  </div>
                  <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 dark:bg-indigo-950/60 text-indigo-800 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                    {t.inHouseBadge}
                  </span>
                </div>
                {res.remarks && (
                  <div className="text-[11px] text-slate-500 dark:text-slate-400 italic bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-100 dark:border-slate-800">
                    "{res.remarks}"
                  </div>
                )}
                <div className="text-[11px] text-slate-600 dark:text-slate-300 flex justify-between pt-1">
                  <span>{t.balanceLabel}</span>
                  <span className={res.balanceDue > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-emerald-600 dark:text-emerald-400 font-semibold'}>
                    {res.balanceDue > 0 ? `${res.balanceDue} ${t.currencyEGP} ${t.pendingLabel}` : t.allSettled}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Column 3: Today's Departures */}
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col overflow-hidden transition-colors">
          <div className="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-purple-50/40 dark:bg-purple-950/20">
            <h3 className="font-bold text-slate-900 dark:text-white text-xs flex items-center gap-2">
              <LogOut className="w-4 h-4 text-purple-600 dark:text-purple-400" />
              <span>{t.metricTodayDepartures} ({departures.length})</span>
            </h3>
            <span className="text-[10px] text-purple-700 dark:text-purple-400 font-bold uppercase">{t.pendingCheckOut}</span>
          </div>

          <div className="p-4 space-y-3 flex-1 overflow-y-auto">
            {departures.length === 0 ? (
              <div className="text-center py-8 text-xs text-slate-400">
                {t.noCheckOutsToday}
              </div>
            ) : (
              departures.map(res => (
                <div key={res.id} className="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 space-y-2">
                  <div className="flex justify-between items-start">
                    <div>
                      <div className="font-bold text-slate-900 dark:text-white text-xs">{res.guestName}</div>
                      <div className="text-[11px] text-slate-500 dark:text-slate-400">{t.unitLabel} {res.roomNumber}</div>
                    </div>
                    <span className="text-[11px] font-mono text-slate-500 dark:text-slate-400">{res.referenceNo}</span>
                  </div>
                  <div className="text-[11px] text-slate-600 dark:text-slate-300 flex justify-between">
                    <span>{t.balanceRemainingLabel}</span>
                    <span className={res.balanceDue > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-emerald-600 dark:text-emerald-400'}>
                      {res.balanceDue} {t.currencyEGP}
                    </span>
                  </div>
                  <button
                    onClick={() => updateReservationStatus(res.id, 'checked_out')}
                    className="w-full mt-2 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition-colors"
                  >
                    {t.confirmCheckOutBtn}
                  </button>
                </div>
              ))
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
