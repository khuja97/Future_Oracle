import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider } from './contexts/AuthContext';
import DashboardPage from './pages/DashboardPage';
import LoginPage from './pages/LoginPage';
import { useTranslation } from 'react-i18next';
import './i18n/config';

import { HelmetProvider } from 'react-helmet-async';

import ScrollToTop from './components/ScrollToTop';

// Настройка Axios по умолчанию для работы Sanctum
import axios from 'axios';
axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const queryClient = new QueryClient({
    defaultOptions: { queries: { refetchOnWindowFocus: false, retry: 1 } },
});

function LanguageSync() {
    const { i18n } = useTranslation();
    
    React.useEffect(() => {
        document.documentElement.lang = i18n.language.substring(0, 2);
    }, [i18n.language]);
    
    return null;
}

function App() {
    return (
        <HelmetProvider>
            <QueryClientProvider client={queryClient}>
                <AuthProvider>
                    <LanguageSync />
                    <BrowserRouter>
                        <ScrollToTop />
                        <div className="min-h-screen">
                            <main className="container mx-auto px-4 pb-8">
                                <Routes>
                                    <Route path="/" element={<DashboardPage />} />
                                    <Route path="/match/:matchId" element={<DashboardPage />} />
                                    <Route path="/login" element={<LoginPage />} />
                                </Routes>
                            </main>
                        </div>
                    </BrowserRouter>
                </AuthProvider>
            </QueryClientProvider>
        </HelmetProvider>
    );
}

const container = document.getElementById('root');
if (container) {
    // Prevent createRoot warning during HMR
    if (!(window as any)._reactRoot) {
        (window as any)._reactRoot = createRoot(container);
    }
    (window as any)._reactRoot.render(<App />);
}
