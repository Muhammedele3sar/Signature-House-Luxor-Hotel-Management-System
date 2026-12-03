import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { Network, Globe, CheckCircle, Clock, AlertTriangle } from 'lucide-react';

export const ChannelsPage: React.FC = () => {
  const { t } = useApp();
  const [apiKey] = useState('shl_live_sec_99a8b712c4d5e6f7a8b9');
  const [copied, setCopied] = useState(false);

  const copyToClipboard = () => {
    navigator.clipboard.writeText(apiKey);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  return (
    <div className="space-y-6">
      {/* Hero */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs transition-colors">
        <h2 className="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
          {t.channelsTitle}
        </h2>
        <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
          {t.channelsSubtitle}
        </p>
      </div>

      {/* 2 Channel Architecture Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Channel 1: Official Website API */}
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col justify-between transition-colors">
          <div>
            <div className="flex items-center justify-between mb-4">
              <div className="flex items-center gap-2.5">
                <div className="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900 flex items-center justify-center text-blue-700 dark:text-blue-400">
                  <Globe className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-bold text-slate-900 dark:text-white text-sm">{t.websiteIntegrationTitle}</h3>
                  <span className="text-[11px] text-slate-500 dark:text-slate-400">{t.websiteIntegrationSub}</span>
                </div>
              </div>
              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                <CheckCircle className="w-3.5 h-3.5" />
                {t.apiReadyBadge}
              </span>
            </div>

            <p className="text-xs text-slate-600 dark:text-slate-300 mb-4 leading-relaxed">
              {t.websiteIntegrationDesc}
            </p>

            <div className="space-y-2.5 text-xs bg-slate-50 dark:bg-slate-900/60 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 font-mono">
              <div className="text-slate-500 dark:text-slate-400 font-sans font-bold">{t.exposedEndpointsLabel}</div>
              <div className="text-slate-800 dark:text-slate-200 font-medium">GET /api/v1/public/availability</div>
              <div className="text-slate-800 dark:text-slate-200 font-medium">POST /api/v1/public/reservations</div>
              <div className="text-slate-800 dark:text-slate-200 font-medium">GET /api/v1/public/booking-status</div>
            </div>

            <div className="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800">
              <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{t.websiteApiKeyLabel}</label>
              <div className="flex gap-2">
                <input
                  type="text"
                  readOnly
                  value={apiKey}
                  className="w-full text-xs font-mono p-2.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-700 dark:text-slate-300"
                />
                <button
                  onClick={copyToClipboard}
                  className="px-4 py-2 text-xs font-bold bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white rounded-xl transition-colors shrink-0"
                >
                  {copied ? t.copiedBtn : t.copyBtn}
                </button>
              </div>
            </div>
          </div>

          <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
            {t.websiteNote}
          </div>
        </div>

        {/* Channel 2: Booking.com Connector */}
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col justify-between transition-colors">
          <div>
            <div className="flex items-center justify-between mb-4">
              <div className="flex items-center gap-2.5">
                <div className="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 flex items-center justify-center text-[#A47B25] dark:text-[#DFB75A]">
                  <Network className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-bold text-slate-900 dark:text-white text-sm">{t.bookingComConnectorTitle}</h3>
                  <span className="text-[11px] text-slate-500 dark:text-slate-400">{t.bookingComConnectorSub}</span>
                </div>
              </div>
              <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-[#A47B25] dark:text-[#DFB75A] border border-amber-200 dark:border-amber-900">
                <Clock className="w-3.5 h-3.5" />
                {t.pendingConfigBadge}
              </span>
            </div>

            <p className="text-xs text-slate-600 dark:text-slate-300 mb-4 leading-relaxed">
              {t.bookingComConnectorDesc}
            </p>

            <div className="space-y-2 text-xs bg-slate-50 dark:bg-slate-900/60 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800">
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.archAdapterLabel}</span>
                <span className="font-mono font-semibold text-slate-800 dark:text-slate-200">BookingDotComAdapter.php</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.duplicateGuardLabel}</span>
                <span className="text-emerald-600 dark:text-emerald-400 font-semibold">{t.activeHashLabel}</span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500 dark:text-slate-400">{t.liveSyncModeLabel}</span>
                <span className="text-[#A47B25] dark:text-[#DFB75A] font-semibold">{t.standbyPartnerLabel}</span>
              </div>
            </div>

            <div className="mt-4 p-3.5 bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60 rounded-xl text-xs text-amber-900 dark:text-amber-300 flex items-start gap-2">
              <AlertTriangle className="w-4 h-4 text-[#C69A39] shrink-0 mt-0.5" />
              <div>
                <strong>{t.securityPolicyTitle}</strong> {t.securityPolicyDesc}
              </div>
            </div>
          </div>

          <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
            {t.bookingComNote}
          </div>
        </div>
      </div>
    </div>
  );
};
