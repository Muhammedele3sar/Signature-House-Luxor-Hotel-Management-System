import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Printer, Calendar, Sparkles } from 'lucide-react';

export const DailyChartPage: React.FC = () => {
  const { rooms, reservations, t } = useApp();
  const [selectedDate, setSelectedDate] = useState('2026-11-25');
  const staffOnDuty = 'Mohamed (Front Desk)';

  const handlePrint = () => {
    window.print();
  };

  const chartRows = rooms.map(room => {
    const activeRes = reservations.find(res => {
      if (res.roomId !== room.id || res.status === 'cancelled') return false;
      const start = new Date(res.checkIn).getTime();
      const end = new Date(res.checkOut).getTime();
      const current = new Date(selectedDate).getTime();
      return current >= start && current < end;
    });

    return {
      room,
      reservation: activeRes,
    };
  });

  const bookedUnitsCount = chartRows.filter(r => r.reservation).length;
  const availableUnitsCount = 25 - bookedUnitsCount;
  const occupancyRate = Math.round((bookedUnitsCount / 25) * 100);

  return (
    <div className="space-y-6">
      {/* Screen Controls */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 no-print transition-colors">
        <div>
          <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#C69A39]/15 text-[#A47B25] dark:text-[#DFB75A] border border-[#C69A39]/30 mb-2">
            <Sparkles className="w-3 h-3 text-[#C69A39]" />
            <span>{t.officialDocBadge}</span>
          </div>
          <h2 className="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            {t.dailyChartTitle}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {t.dailyChartSubtitle}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <div className="flex items-center gap-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2 text-xs">
            <Calendar className="w-4 h-4 text-[#C69A39]" />
            <input
              type="date"
              value={selectedDate}
              onChange={(e) => setSelectedDate(e.target.value)}
              className="bg-transparent font-bold text-slate-900 dark:text-white outline-none"
            />
          </div>

          <button
            onClick={handlePrint}
            className="flex items-center gap-2 px-5 py-2.5 gold-gradient-bg text-black text-xs font-extrabold rounded-xl shadow-[0_4px_16px_rgba(198,154,57,0.35)] hover:opacity-95 transition-all"
          >
            <Printer className="w-4 h-4" />
            <span>{t.printChart}</span>
          </button>
        </div>
      </div>

      {/* Printable Sheet Canvas */}
      <div className="bg-white rounded-2xl p-6 sm:p-8 shadow-2xl text-slate-900 print-container">
        {/* Printable Header with Official Logo */}
        <div className="border-b border-[#C69A39]/40 pb-5 mb-6 flex justify-between items-center">
          <div className="flex items-center gap-4">
            <div className="w-16 h-16 rounded-xl border border-slate-300 p-1 flex items-center justify-center bg-white shadow-xs">
              <img src="/logo.jpg" alt="Logo" className="w-full h-full object-contain" />
            </div>
            <div>
              <h1 className="text-2xl font-black tracking-tight text-slate-900">
                SIGNATURE HOUSE LUXOR
              </h1>
              <div className="text-xs font-bold text-[#A47B25] uppercase tracking-widest mt-0.5">
                {t.dailyChartPrintSubtitle}
              </div>
            </div>
          </div>
          <div className="text-right rtl:text-left text-xs">
            <div><span className="font-bold">{t.operationalDateLabel}</span> {selectedDate}</div>
            <div><span className="font-bold">{t.staffMemberLabel}</span> {staffOnDuty}</div>
          </div>
        </div>

        {/* Daily Summary Box */}
        <div className="grid grid-cols-4 gap-4 p-4 bg-slate-100 rounded-xl border border-slate-300 mb-6 text-xs text-center font-medium">
          <div>
            <div className="text-slate-500 font-semibold">{t.metricTotalUnits}</div>
            <div className="text-lg font-black text-slate-900">25 {t.unitLabel}</div>
          </div>
          <div>
            <div className="text-slate-500 font-semibold">{t.bookedUnitsLabel}</div>
            <div className="text-lg font-black text-[#A47B25]">{bookedUnitsCount}</div>
          </div>
          <div>
            <div className="text-slate-500 font-semibold">{t.metricAvailableUnits}</div>
            <div className="text-lg font-black text-emerald-700">{availableUnitsCount}</div>
          </div>
          <div>
            <div className="text-slate-500 font-semibold">{t.metricOccupancyRate}</div>
            <div className="text-lg font-black text-slate-900">{occupancyRate}%</div>
          </div>
        </div>

        {/* 25-Unit Table */}
        <div className="overflow-x-auto print:overflow-visible">
          <table className="w-full text-xs border-collapse">
            <thead>
              <tr className="border-b-2 border-slate-800 text-slate-900 bg-slate-200/80">
                <th className="py-2.5 px-3 text-left rtl:text-right font-black">{t.thUnitNo}</th>
                <th className="py-2.5 px-3 text-left rtl:text-right font-bold">{t.thFloor}</th>
                <th className="py-2.5 px-3 text-left rtl:text-right font-bold">{t.thTypeBeds}</th>
                <th className="py-2.5 px-3 text-left rtl:text-right font-bold">{t.thGuestName}</th>
                <th className="py-2.5 px-3 text-center font-bold">{t.thCheckIn}</th>
                <th className="py-2.5 px-3 text-center font-bold">{t.thCheckOut}</th>
                <th className="py-2.5 px-3 text-right rtl:text-left font-bold">{t.thRatePaid}</th>
                <th className="py-2.5 px-3 text-left rtl:text-right font-bold">{t.thRemarks}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-200">
              {chartRows.map(({ room, reservation }, idx) => {
                const isOccupied = !!reservation;
                const isNewFloor = idx === 0 || chartRows[idx - 1].room.floor !== room.floor;

                return (
                  <React.Fragment key={room.id}>
                    {isNewFloor && (
                      <tr className="bg-slate-300/70 font-black text-[11px] text-slate-900">
                        <td colSpan={8} className="py-1 px-3 uppercase tracking-wider">
                          {room.floorLabel}
                        </td>
                      </tr>
                    )}
                    <tr className={`hover:bg-slate-50 transition-colors ${isOccupied ? 'bg-amber-50/40' : ''}`}>
                      <td className="py-2 px-3 font-black text-slate-900">{room.roomNumber}</td>
                      <td className="py-2 px-3 text-slate-600">{room.floor}</td>
                      <td className="py-2 px-3 text-slate-800">
                        <div className="font-semibold">{room.type}</div>
                        <div className="text-[10px] text-slate-500">{room.beds}</div>
                      </td>
                      <td className="py-2 px-3 font-bold text-slate-900">
                        {reservation ? reservation.guestName : (
                          <span className="text-emerald-700 font-semibold italic">{t.availableLabel}</span>
                        )}
                      </td>
                      <td className="py-2 px-3 text-center text-slate-700 font-medium">{reservation?.checkIn || '—'}</td>
                      <td className="py-2 px-3 text-center text-slate-700 font-medium">{reservation?.checkOut || '—'}</td>
                      <td className="py-2 px-3 text-right rtl:text-left font-bold text-slate-900">
                        {reservation ? `${reservation.amountPaid} / ${reservation.totalAmount} ${t.currencyEGP}` : `${room.baseRateEGP} ${t.currencyEGP}`}
                      </td>
                      <td className="py-2 px-3 text-slate-600 text-[11px] max-w-xs truncate">
                        {reservation?.remarks || '—'}
                      </td>
                    </tr>
                  </React.Fragment>
                );
              })}
            </tbody>
          </table>
        </div>

        {/* Official Footer */}
        <div className="mt-8 pt-6 border-t border-slate-300 flex justify-between items-end text-xs text-slate-500">
          <div>
            <div className="font-bold text-slate-700">{t.brandName} — {t.pmsSubtitle}</div>
            <div className="text-[10px]">{t.chartFooterNote}</div>
          </div>
          <div className="text-right rtl:text-left">
            <div className="mb-6 font-bold text-slate-800">{t.receptionSignatureLabel}</div>
            <div className="border-b-2 border-slate-400 w-52 inline-block"></div>
          </div>
        </div>
      </div>
    </div>
  );
};
