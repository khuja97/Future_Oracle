import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Link, useParams, useNavigate } from 'react-router-dom';
import SEO from '../components/SEO';
import axios from 'axios';
import { motion, AnimatePresence } from 'framer-motion';
import { ChevronDown, ChevronUp, Lock, CheckCircle2, XCircle, Globe, LogOut, LogIn, Loader2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import Logo from '../components/Logo';

export default function DashboardPage() {
    const { t, i18n } = useTranslation();
    const { user, logout } = useAuth();
    const [expandedGameId, setExpandedGameId] = useState<number | null>(null);
    const [showLogoutModal, setShowLogoutModal] = useState(false);
    const { matchId } = useParams();
    const navigate = useNavigate();

    const toggleLanguage = () => {
        i18n.changeLanguage(i18n.language.startsWith('ru') ? 'en' : 'ru');
    };

    const handleConfirmLogout = async () => {
        await logout();
        window.location.reload();
    };

    const { data, isLoading } = useQuery({
        queryKey: ['games'],
        queryFn: async () => {
            const response = await axios.get('/api/games');
            return response.data;
        }
    });

    const [expandedDates, setExpandedDates] = useState<string[]>([]);

    const { groupedGames, dates } = React.useMemo(() => {
        const rawGames = data?.data || [];
        const grouped: Record<string, any[]> = {};
        
        rawGames.forEach((game: any) => {
            if (!game.game?.scheduled_at) return;
            const dateObj = new Date(game.game.scheduled_at);
            const year = dateObj.getFullYear();
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const day = String(dateObj.getDate()).padStart(2, '0');
            const dateStr = `${year}-${month}-${day}`;
            
            if (!grouped[dateStr]) grouped[dateStr] = [];
            grouped[dateStr].push(game);
        });

        return {
            groupedGames: grouped,
            dates: Object.keys(grouped).sort()
        };
    }, [data?.data]);

    React.useEffect(() => {
        if (!data?.data) return;
        
        if (matchId) {
            const mId = Number(matchId);
            const gameData = data.data.find((g: any) => g.id === mId);
            if (gameData && !gameData.is_locked) {
                setExpandedGameId(mId);
                if (gameData.game?.scheduled_at) {
                    const dateObj = new Date(gameData.game.scheduled_at);
                    const year = dateObj.getFullYear();
                    const month = String(dateObj.getMonth() + 1).padStart(2, '0');
                    const day = String(dateObj.getDate()).padStart(2, '0');
                    const dateStr = `${year}-${month}-${day}`;
                    setExpandedDates(prev => prev.includes(dateStr) ? prev : [...prev, dateStr]);
                }
                setTimeout(() => {
                    document.getElementById(`game-${mId}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 150);
            }
        } else if (dates.length > 0 && expandedDates.length === 0) {
            setExpandedDates([dates[0]]);
        }
    }, [matchId, data?.data, dates]);

    const toggleDate = (dateStr: string) => {
        setExpandedDates(prev => 
            prev.includes(dateStr) ? prev.filter(d => d !== dateStr) : [...prev, dateStr]
        );
    };

    const formatDate = (dateStr: string) => {
        const [year, month, day] = dateStr.split('-');
        const dateObj = new Date(Number(year), Number(month) - 1, Number(day));
        const today = new Date();
        if (dateObj.toDateString() === today.toDateString()) {
            return t('common.today', 'Сегодня');
        }
        return dateObj.toLocaleDateString(i18n.language === 'ru' ? 'ru-RU' : 'en-US', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    };
    const meta = data?.meta || { total_evaluated: 0, correct: 0, accuracy: 0, last_sync: null, total_upcoming: 0 };

    const getRelativeTime = (dateString: string | null) => {
        if (!dateString) return 'Never';
        const diffMins = Math.floor((Date.now() - new Date(dateString).getTime()) / 60000);
        if (diffMins <= 0) return t('common.justNow');
        if (diffMins < 60) return `${diffMins} ${t('common.minAgo')}`;
        const diffHours = Math.floor(diffMins / 60);
        if (diffHours < 24) return `${diffHours} ${t('common.hoursAgo')}`;
        return `${Math.floor(diffHours / 24)} ${t('common.daysAgo')}`;
    };

    if (isLoading) {
        return (
            <div className="flex flex-col items-center justify-center mt-32">
                <Loader2 className="w-10 h-10 text-blue-500 animate-spin mb-4" />
                <div className="text-slate-400 font-medium">{t('common.loading')}</div>
            </div>
        );
    }

    const toggleGame = (id: number, isLocked: boolean) => {
        if (isLocked) return;
        if (expandedGameId === id) {
            setExpandedGameId(null);
            navigate('/', { replace: true });
        } else {
            setExpandedGameId(id);
            navigate(`/match/${id}`, { replace: true });
        }
    };

    const getTeamLogoUrl = (abbr: string) => {
        // Fallbacks for known abbreviation mismatches
        const mapping: Record<string, string> = {
            'NOP': 'no',
            'UTA': 'utah',
            'SAS': 'sa',
            'GSW': 'gs',
            'NYK': 'ny',
        };
        const safeAbbr = mapping[abbr] || abbr.toLowerCase();
        return `https://a.espncdn.com/i/teamlogos/nba/500/${safeAbbr}.png`;
    };

    let pageTitle = t('seo.homeTitle', "Future Oracle");
    if (matchId && data?.data) {
        const mId = Number(matchId);
        const gameData = data.data.find((g: any) => g.id === mId);
        if (gameData && gameData.game) {
            const homeAbbr = gameData.game.home_team?.abbreviation || 'Home';
            const awayAbbr = gameData.game.away_team?.abbreviation || 'Away';
            pageTitle = t('seo.matchPrediction', "{{home}} vs {{away}} Prediction | Future Oracle", { home: homeAbbr, away: awayAbbr });
        }
    }

    return (
        <div className="max-w-4xl mx-auto pb-20">
            <SEO title={pageTitle} />
            {/* Header Area */}
            <div className="sticky top-0 z-40 bg-slate-900/90 backdrop-blur-md pt-8 pb-4 mb-4 flex items-center justify-between -mx-4 px-4 sm:mx-0 sm:px-0 border-b border-slate-800/50 sm:border-b-0 sm:rounded-b-2xl">
                <div 
                    className="flex items-center gap-3 cursor-pointer"
                    onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
                >
                    <Logo size={36} />
                    <h1 className="text-2xl font-bold">{t('header.title')}</h1>
                </div>
                <div className="flex items-center gap-4 text-sm">
                    {user ? (
                        <button onClick={() => setShowLogoutModal(true)} className="flex items-center gap-1 bg-red-900/40 hover:bg-red-900/60 px-3 py-1 rounded-full border border-red-900/50 transition-colors cursor-pointer text-red-400">
                            <LogOut size={14} />
                            <span className="font-bold hidden sm:inline">{t('auth.logout')}</span>
                        </button>
                    ) : (
                        <Link to="/login" className="flex items-center gap-1 bg-blue-900/40 hover:bg-blue-900/60 px-3 py-1 rounded-full border border-blue-900/50 transition-colors cursor-pointer text-blue-400">
                            <LogIn size={14} />
                            <span className="font-bold hidden sm:inline">{t('auth.login')}</span>
                        </Link>
                    )}
                    
                    <button onClick={toggleLanguage} className="flex items-center gap-1 bg-slate-800 hover:bg-slate-700 px-3 py-1 rounded-full border border-slate-700 transition-colors cursor-pointer">
                        <Globe size={14} className="text-slate-400" />
                        <span className="font-bold text-white uppercase">{i18n.language?.substring(0, 2) || 'EN'}</span>
                    </button>
                    <div className="bg-slate-800/80 px-3 py-1 rounded-full border border-slate-700 hidden sm:block">
                        {t('header.accuracy')}: <span className="font-bold text-white">{meta.accuracy}%</span>
                    </div>
                    <div className="text-slate-400 hidden sm:block">{t('header.lastSync')}: {getRelativeTime(meta.last_sync)}</div>
                </div>
            </div>

            {/* Summary Bar */}
            <div className="flex gap-4 mb-8">
                <div className="flex-1 glass-card p-3 flex justify-center items-center gap-2">
                    <span className="text-slate-400 text-sm">{t('stats.total')}:</span>
                    <span className="font-bold text-white">{meta.total_upcoming}</span>
                </div>
                <div className="flex-1 glass-card p-3 flex justify-center items-center gap-2">
                    <span className="text-slate-400 text-sm">{t('stats.correct')}:</span>
                    <span className="font-bold text-white">{meta.correct}</span>
                </div>
                <div className="flex-1 glass-card p-3 flex justify-center items-center gap-2">
                    <span className="text-slate-400 text-sm">{t('stats.accuracy')}:</span>
                    <span className="font-bold text-white">{meta.accuracy}%</span>
                </div>
            </div>

            {/* Game List */}
            <div className="space-y-6">
                {dates.map((dateStr) => {
                    const isDateExpanded = expandedDates.includes(dateStr);
                    const dayGames = groupedGames[dateStr];

                    return (
                        <div key={dateStr} className="mb-2">
                            {/* Date Header */}
                            <button 
                                onClick={() => toggleDate(dateStr)}
                                className="w-full flex items-center justify-between p-4 bg-slate-800/80 border border-slate-700 rounded-xl mb-4 hover:bg-slate-700/80 transition-colors"
                            >
                                <h2 className="text-xl font-bold text-white">{formatDate(dateStr)}</h2>
                                {isDateExpanded ? <ChevronUp className="text-slate-400" /> : <ChevronDown className="text-slate-400" />}
                            </button>
                            
                            {/* Date Games */}
                            <AnimatePresence>
                                {isDateExpanded && (
                                    <motion.div
                                        initial={{ opacity: 0, y: -10 }}
                                        animate={{ opacity: 1, y: 0 }}
                                        exit={{ opacity: 0, y: -10 }}
                                        transition={{ duration: 0.15, ease: "easeOut" }}
                                        className="space-y-4"
                                    >
                                        {dayGames.map((game: any) => {
                    const isExpanded = expandedGameId === game.id;
                    const homeAbbr = game.game.home_team?.abbreviation || 'UNK';
                    const awayAbbr = game.game.away_team?.abbreviation || 'UNK';
                    const isLocked = game.is_locked;

                    const direction = game.direction?.toUpperCase();
                    const isOver = direction === 'OVER';
                    const pillColor = isOver ? 'bg-success-500 text-white' : 'bg-danger-500 text-white';

                    return (
                        <div id={`game-${game.id}`} key={game.id} className={`glass-card overflow-hidden transition-all duration-300 ${isExpanded ? 'border-slate-500' : 'hover-glow'}`}>
                            {/* Collapsed Header */}
                            <div
                                className={`p-4 flex items-center justify-between cursor-pointer ${isLocked ? 'cursor-default' : ''}`}
                                onClick={() => toggleGame(game.id, isLocked)}
                            >
                                <div className="flex items-center gap-4 w-1/3">
                                    <div className="flex items-center gap-2">
                                        <img src={getTeamLogoUrl(homeAbbr)} alt={homeAbbr} className="w-8 h-8 object-contain" />
                                        <span className="font-bold text-lg">{homeAbbr}</span>
                                    </div>
                                    <span className="text-slate-500 text-sm font-semibold">VS</span>
                                    <div className="flex items-center gap-2">
                                        <img src={getTeamLogoUrl(awayAbbr)} alt={awayAbbr} className="w-8 h-8 object-contain" />
                                        <span className="font-bold text-lg">{awayAbbr}</span>
                                    </div>
                                </div>

                                <div className="text-slate-400 text-sm w-1/3 text-center">
                                    {new Date(game.game.scheduled_at).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' })}
                                </div>

                                <div className="flex items-center justify-end gap-4 w-1/3">
                                    {isLocked ? (
                                        <Link to="/login" className="bg-slate-800 hover:bg-slate-700 transition-colors px-4 py-1.5 rounded-full border border-slate-700 flex items-center gap-2 shadow-inner" onClick={(e) => e.stopPropagation()}>
                                            <Lock size={14} className="text-slate-400" />
                                            <span className="text-sm font-bold">{t('auth.loginToUnlock')}</span>
                                        </Link>
                                    ) : (
                                        <>
                                            <div className={`px-4 py-1 rounded-full font-bold text-sm shadow-lg ${pillColor}`}>
                                                {direction === 'OVER' ? t('prediction.over') : t('prediction.under')} {game.predicted_total}
                                            </div>

                                            {/* Circular Progress */}
                                            <div className="relative w-10 h-10 flex items-center justify-center">
                                                <svg className="w-full h-full transform -rotate-90" viewBox="0 0 36 36">
                                                    <circle cx="18" cy="18" r="16" fill="none" className="stroke-slate-800" strokeWidth="4"></circle>
                                                    <circle cx="18" cy="18" r="16" fill="none" className={isOver ? 'stroke-success-500' : 'stroke-danger-500'} strokeWidth="4" strokeDasharray="100" strokeDashoffset={100 - game.confidence}></circle>
                                                </svg>
                                                <span className="absolute text-xs font-bold">{Math.round(game.confidence)}%</span>
                                            </div>

                                            <ChevronDown size={20} className={`text-slate-500 transition-transform duration-300 ${isExpanded ? 'rotate-180' : ''}`} />
                                        </>
                                    )}
                                </div>
                            </div>

                            {/* Expanded Body */}
                            <AnimatePresence>
                                {isExpanded && !isLocked && (
                                    <motion.div
                                        initial={{ height: 0, opacity: 0 }}
                                        animate={{ height: 'auto', opacity: 1 }}
                                        exit={{ height: 0, opacity: 0 }}
                                        transition={{ type: "spring", stiffness: 400, damping: 30, opacity: { duration: 0.2 } }}
                                        className="border-t border-slate-800 bg-[#0f141a] overflow-hidden"
                                    >
                                        <div className="p-6 space-y-6">
                                            {/* Big Numbers Row */}
                                            <div className="glass-panel p-6 flex justify-between items-center">
                                                <div className={`text-6xl font-black italic tracking-tighter ${isOver ? 'text-success-500 glow-text-green' : 'text-danger-500 glow-text-red'}`}>
                                                    {direction === 'OVER' ? t('prediction.over') : t('prediction.under')}
                                                </div>
                                                <div className="text-center">
                                                    <div className="text-slate-400 text-sm mb-1">{t('prediction.predictedTotal')}:</div>
                                                    <div className="text-3xl font-bold text-white">{game.predicted_total}</div>
                                                </div>
                                                <div className="text-center">
                                                    <div className="text-slate-400 text-sm mb-1">{t('prediction.mainLine')}:</div>
                                                    <div className="text-3xl font-bold text-white">{game.main_line}</div>
                                                </div>
                                                <div>
                                                    <div className={`px-4 py-1.5 rounded-full border text-sm font-bold shadow-lg
                                                        ${game.risk_level === 'low' ? 'bg-success-500/20 border-success-500/50 text-success-400' :
                                                            game.risk_level === 'medium' ? 'bg-warning-500/20 border-warning-500/50 text-warning-400' :
                                                                'bg-danger-500/20 border-danger-500/50 text-danger-400'}`}>
                                                        {game.risk_level.charAt(0).toUpperCase() + game.risk_level.slice(1)} Risk
                                                    </div>
                                                </div>
                                            </div>

                                            {/* Confidence Progress */}
                                            <div className="glass-panel p-4">
                                                <div className="flex justify-between items-center mb-2">
                                                    <span className="font-semibold">{t('prediction.confidence')}</span>
                                                    <span className="font-bold text-slate-300">{game.confidence}%</span>
                                                </div>
                                                <div className="h-2 w-full bg-slate-800 rounded-full overflow-hidden">
                                                    <div className="h-full progress-gradient-green rounded-full" style={{ width: `${game.confidence}%` }}></div>
                                                </div>
                                            </div>

                                            {/* Available Lines Table */}
                                            <div className="glass-panel p-4">
                                                <h3 className="font-semibold mb-3">{t('prediction.availableLines')}</h3>
                                                <div className="space-y-2">
                                                    {game.game?.odds && game.game.odds.length > 0 ? (
                                                        game.game.odds.map((odd: any) => {
                                                            const margin = (game.predicted_total - odd.total_line).toFixed(1);
                                                            const isMarginPositive = parseFloat(margin) > 0;
                                                            return (
                                                                <div key={odd.id} className="flex justify-between text-sm items-center">
                                                                    <span className="text-success-500 font-bold w-1/4">
                                                                        {direction === 'OVER' ? t('prediction.over') : t('prediction.under')} {odd.total_line}
                                                                    </span>
                                                                    <span className="text-slate-600">|</span>
                                                                    <span className="text-slate-300 w-1/4 text-center">
                                                                        {t('prediction.odds')} {direction === 'OVER' ? odd.over_odds : odd.under_odds}
                                                                    </span>
                                                                    <span className="text-slate-600">|</span>
                                                                    <span className="text-slate-300 w-1/4 text-right">
                                                                        {t('prediction.margin')} {isMarginPositive ? '+' : ''}{margin}
                                                                    </span>
                                                                </div>
                                                            );
                                                        })
                                                    ) : (
                                                        <div className="text-slate-400 text-sm italic">Линии пока недоступны</div>
                                                    )}
                                                </div>
                                            </div>

                                            {/* Arguments */}
                                            <div className="grid grid-cols-2 gap-4">
                                                <div className="bg-[#11231b] border border-success-500/30 rounded-lg p-4">
                                                    <h3 className="font-semibold mb-3 text-white">{t('prediction.argumentsFor')}</h3>
                                                    <ul className="space-y-2 text-sm text-slate-300">
                                                        {game.arguments_for && game.arguments_for.length > 0 ? (
                                                            game.arguments_for.map((arg: string, i: number) => (
                                                                <li key={i} className="flex gap-2 items-start">
                                                                    <CheckCircle2 size={16} className="text-success-500 shrink-0 mt-0.5" />
                                                                    {t(arg)}
                                                                </li>
                                                            ))
                                                        ) : (
                                                            <li className="text-slate-500 italic">{t('prediction.args.noArguments')}</li>
                                                        )}
                                                    </ul>
                                                </div>
                                                <div className="bg-[#2a1317] border border-danger-500/30 rounded-lg p-4">
                                                    <h3 className="font-semibold mb-3 text-white">{t('prediction.argumentsAgainst')}</h3>
                                                    <ul className="space-y-2 text-sm text-slate-300">
                                                        {game.arguments_against && game.arguments_against.length > 0 ? (
                                                            game.arguments_against.map((arg: string, i: number) => (
                                                                <li key={i} className="flex gap-2 items-start">
                                                                    <XCircle size={16} className="text-danger-500 shrink-0 mt-0.5" />
                                                                    {t(arg)}
                                                                </li>
                                                            ))
                                                        ) : (
                                                            <li className="text-slate-500 italic">{t('prediction.args.noArguments')}</li>
                                                        )}
                                                    </ul>
                                                </div>
                                            </div>

                                            {/* Algorithm Breakdown */}
                                            <div className="glass-panel p-4">
                                                <h3 className="font-semibold mb-3">{t('prediction.algorithmBreakdown')}</h3>
                                                <div className="space-y-1.5 text-sm text-slate-400">
                                                    <p>Step 1: Kt = {game.factor_scores?.injury_adjustment?.home_kt_sum !== undefined ? 1 - game.factor_scores.injury_adjustment.home_kt_sum : 1.0} (injury factor)</p>
                                                    <p>Step 2: PPP home = {game.factor_scores?.ppp?.home} | PPP away = {game.factor_scores?.ppp?.away}</p>
                                                    <p>Step 3: Pace match = {game.factor_scores?.match_pace}</p>
                                                    <p>Step 4: Base totals home = {game.factor_scores?.base_totals?.home} | away = {game.factor_scores?.base_totals?.away}</p>
                                                    <p>Step 5: Form adj = {game.factor_scores?.form_adjustment?.home}</p>
                                                    <p className="text-white mt-2 pt-2 border-t border-slate-700/50">Step 6: Final = {game.factor_scores?.final_total || game.predicted_total}</p>
                                                </div>
                                            </div>

                                        </div>
                                    </motion.div>
                                )}
                            </AnimatePresence>
                        </div>
                                        );
                                        })}
                                    </motion.div>
                                )}
                            </AnimatePresence>
                        </div>
                    );
                })}
            </div>

            {/* Logout Modal */}
            <AnimatePresence>
                {showLogoutModal && (
                    <motion.div 
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm"
                    >
                        <motion.div
                            initial={{ scale: 0.95, opacity: 0 }}
                            animate={{ scale: 1, opacity: 1 }}
                            exit={{ scale: 0.95, opacity: 0 }}
                            className="bg-slate-800 border border-slate-700 rounded-2xl p-6 max-w-sm w-full shadow-2xl"
                        >
                            <h3 className="text-xl font-bold text-white mb-2">{t('auth.logoutConfirmTitle', 'Выход')}</h3>
                            <p className="text-slate-400 mb-6">{t('auth.logoutConfirmText', 'Вы действительно хотите выйти из аккаунта?')}</p>
                            <div className="flex justify-end gap-3">
                                <button 
                                    onClick={() => setShowLogoutModal(false)}
                                    className="px-4 py-2 rounded-lg font-medium text-slate-300 hover:bg-slate-700 transition-colors"
                                >
                                    {t('common.cancel', 'Отмена')}
                                </button>
                                <button 
                                    onClick={handleConfirmLogout}
                                    className="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition-colors"
                                >
                                    {t('auth.logout')}
                                </button>
                            </div>
                        </motion.div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
