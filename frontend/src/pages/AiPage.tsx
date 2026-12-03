import React, { useState, useEffect } from 'react';
import { AiProvider, useAi } from '../context/AiContext';
import { AiConversationSidebar } from '../components/ai/AiConversationSidebar';
import { AiChat } from '../components/ai/AiChat';

const AiPageContent: React.FC = () => {
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const { loadConversations } = useAi();

  useEffect(() => {
    loadConversations();
  }, [loadConversations]);

  return (
    <div className="flex h-[calc(100vh-4rem)] -m-4 sm:-m-6 md:-m-8 overflow-hidden bg-background">
      <AiConversationSidebar
        collapsed={sidebarCollapsed}
        onToggle={() => setSidebarCollapsed(v => !v)}
      />
      <AiChat />
    </div>
  );
};

export const AiPage: React.FC = () => {
  return (
    <AiProvider>
      <AiPageContent />
    </AiProvider>
  );
};
