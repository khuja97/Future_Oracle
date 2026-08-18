import React, { useState } from 'react';
import axios from 'axios';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { Mail, Lock, User, LogIn, UserPlus, X } from 'lucide-react';
import Logo from '../components/Logo';

export default function LoginPage() {
    const [isLoginMode, setIsLoginMode] = useState(true);
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [error, setError] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    
    const { login } = useAuth();
    const navigate = useNavigate();

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setError('');
        setIsLoading(true);
        
        try {
            await axios.get('/sanctum/csrf-cookie');
            
            if (isLoginMode) {
                const res = await axios.post('/api/auth/login', { email, password });
                login(res.data.user);
            } else {
                if (password !== passwordConfirmation) {
                    setError('Пароли не совпадают');
                    setIsLoading(false);
                    return;
                }
                const res = await axios.post('/api/auth/register', { 
                    name, 
                    email, 
                    password, 
                    password_confirmation: passwordConfirmation 
                });
                login(res.data.user);
            }
            navigate('/');
        } catch (err: any) {
            setError(err.response?.data?.message || 'Произошла ошибка при авторизации');
        } finally {
            setIsLoading(false);
        }
    };

    const handleGoogleLogin = async () => {
        try {
            const res = await axios.get('/api/auth/google/redirect');
            window.location.href = res.data.url;
        } catch (err) {
            setError('Ошибка инициализации Google OAuth');
        }
    };

    return (
        <div className="min-h-[80vh] flex items-center justify-center relative">
            <div className="w-full max-w-md glass-card p-8 relative overflow-hidden">
                {/* Close Button */}
                <Link to="/" className="absolute top-4 right-4 text-slate-400 hover:text-white transition-colors z-20">
                    <X size={24} />
                </Link>

                {/* Decorative background glow */}
                <div className="absolute -top-20 -right-20 w-40 h-40 bg-indigo-500/20 rounded-full blur-3xl"></div>
                <div className="absolute -bottom-20 -left-20 w-40 h-40 bg-emerald-500/20 rounded-full blur-3xl"></div>
                
                <div className="relative z-10">
                    <div className="text-center mb-8">
                        <Logo size={48} className="mb-2" />
                        <h2 className="text-2xl font-bold text-white mb-1">
                            {isLoginMode ? 'С возвращением!' : 'Создать аккаунт'}
                        </h2>
                        <p className="text-slate-400 text-sm">
                            {isLoginMode ? 'Войдите, чтобы разблокировать все прогнозы' : 'Присоединяйтесь к Future Oracle'}
                        </p>
                    </div>

                    {error && (
                        <div className="bg-danger-500/10 border border-danger-500/50 text-danger-400 p-3 rounded-lg mb-6 text-sm text-center">
                            {error}
                        </div>
                    )}
                    
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {!isLoginMode && (
                            <div className="relative">
                                <User className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                                <input 
                                    type="text" 
                                    placeholder="Ваше имя"
                                    value={name} 
                                    onChange={e => setName(e.target.value)} 
                                    className="w-full bg-[#11161d] border border-slate-700 rounded-lg py-2.5 pl-10 pr-4 text-white outline-none focus:border-indigo-500 transition-colors placeholder:text-slate-600" 
                                    required 
                                />
                            </div>
                        )}
                        
                        <div className="relative">
                            <Mail className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                            <input 
                                type="email" 
                                placeholder="Email"
                                value={email} 
                                onChange={e => setEmail(e.target.value)} 
                                className="w-full bg-[#11161d] border border-slate-700 rounded-lg py-2.5 pl-10 pr-4 text-white outline-none focus:border-indigo-500 transition-colors placeholder:text-slate-600" 
                                required 
                            />
                        </div>

                        <div className="relative">
                            <Lock className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                            <input 
                                type="password" 
                                placeholder="Пароль"
                                value={password} 
                                onChange={e => setPassword(e.target.value)} 
                                className="w-full bg-[#11161d] border border-slate-700 rounded-lg py-2.5 pl-10 pr-4 text-white outline-none focus:border-indigo-500 transition-colors placeholder:text-slate-600" 
                                required 
                            />
                        </div>

                        {!isLoginMode && (
                            <div className="relative">
                                <Lock className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                                <input 
                                    type="password" 
                                    placeholder="Подтвердите пароль"
                                    value={passwordConfirmation} 
                                    onChange={e => setPasswordConfirmation(e.target.value)} 
                                    className="w-full bg-[#11161d] border border-slate-700 rounded-lg py-2.5 pl-10 pr-4 text-white outline-none focus:border-indigo-500 transition-colors placeholder:text-slate-600" 
                                    required 
                                />
                            </div>
                        )}

                        <button 
                            type="submit" 
                            disabled={isLoading}
                            className="w-full bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-bold py-2.5 rounded-lg transition-colors flex items-center justify-center gap-2 mt-6"
                        >
                            {isLoading ? 'Загрузка...' : isLoginMode ? <><LogIn size={18} /> Войти</> : <><UserPlus size={18} /> Зарегистрироваться</>}
                        </button>
                    </form>

                    <div className="my-6 flex items-center text-slate-600">
                        <div className="flex-1 border-t border-slate-700/50"></div>
                        <span className="px-3 text-xs uppercase tracking-wider">Или</span>
                        <div className="flex-1 border-t border-slate-700/50"></div>
                    </div>

                    <button 
                        onClick={handleGoogleLogin} 
                        className="w-full bg-white text-slate-900 font-bold py-2.5 rounded-lg hover:bg-slate-200 transition-colors flex items-center justify-center gap-2"
                    >
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="Google" className="w-5 h-5" />
                        Продолжить с Google
                    </button>

                    <div className="mt-8 text-center text-sm text-slate-400">
                        {isLoginMode ? "Нет аккаунта? " : "Уже есть аккаунт? "}
                        <button 
                            onClick={() => {
                                setIsLoginMode(!isLoginMode);
                                setError('');
                            }}
                            className="text-indigo-400 hover:text-indigo-300 font-medium transition-colors"
                        >
                            {isLoginMode ? 'Зарегистрироваться' : 'Войти'}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
