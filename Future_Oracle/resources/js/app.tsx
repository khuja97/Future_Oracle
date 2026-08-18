import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider } from './contexts/AuthContext';
import DashboardPage from './pages/DashboardPage';
import LoginPage from './pages/LoginPage';
import './i18n/config';

import ScrollToTop from './components/ScrollToTop';

// Настройка Axios по умолчанию для работы Sanctum
import axios from 'axios';
axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const queryClient = new QueryClient({
    defaultOptions: { queries: { refetchOnWindowFocus: false, retry: 1 } },
});

function App() {
    return (
        <QueryClientProvider client={queryClient}>
            <AuthProvider>
                <BrowserRouter>
                    <ScrollToTop />
                    <div className="min-h-screen">
                        <main className="container mx-auto px-4 py-8">
                            <Routes>
                                <Route path="/" element={<DashboardPage />} />
                                <Route path="/login" element={<LoginPage />} />
                            </Routes>
                        </main>
                    </div>
                </BrowserRouter>
            </AuthProvider>
        </QueryClientProvider>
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
