import React, { useState, useEffect } from 'react';
import { useApp } from '../../context/AppContext';

export const AiTypingIndicator: React.FC<{ toolLabel?: string }> = ({ toolLabel }) => {
  const { language } = useApp();
  const isAr = language === 'ar';
  const [dots, setDots] = useState('');

  useEffect(() => {
    const interval = setInterval(() => {
      setDots(d => d.length >= 3 ? '' : d + '.');
    }, 400);
    return () => clearInterval(interval);
  }, []);

  return (
    <div className="flex gap-3 items-center mb-5">
      <div className="w-8 h-8 rounded-full flex items-center justify-center shrink-0 bg-gradient-to-br from-[#C69A39] to-[#E5C378] text-[#0B0F17] text-xs font-black shadow-sm">
        ✦
      </div>
      <div className="bg-card border border-border rounded-2xl rounded-tl-sm px-4 py-3 shadow-xs">
        {toolLabel ? (
          <div className="flex items-center gap-2">
            <span className="w-2 h-2 rounded-full bg-primary animate-pulse" />
            <span className="text-xs text-muted-foreground font-medium">
              {toolLabel}{dots}
            </span>
          </div>
        ) : (
          <div className="flex items-center gap-1">
            <span className="text-xs text-muted-foreground font-medium">
              {isAr ? 'SIGNATURE AI يفكر' : 'SIGNATURE AI is thinking'}
            </span>
            <div className="flex gap-0.5 ml-1">
              {[0, 1, 2].map(i => (
                <div
                  key={i}
                  className="w-1.5 h-1.5 rounded-full bg-primary animate-bounce"
                  style={{ animationDelay: `${i * 0.15}s` }}
                />
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};
