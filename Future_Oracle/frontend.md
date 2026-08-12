# Future Oracle — Frontend Plan

## Стек

| Компонент | Технология |
|-----------|------------|
| Framework | **React** (Vite) |
| Routing | **React Router** (или TanStack Router) |
| Data Fetching | **TanStack Query** (React Query) + Axios/fetch |
| Styling | **TailwindCSS v4** |
| Анимации | **Framer Motion** |
| i18n | **react-i18next** (JSON-файлы переводов) |

---

## Общая концепция

- **Роутинг (React Router)** — базовая навигация: главная страница (список) и страница карточки матча (`/match/:id`) для SEO и возможности прямых ссылок.
- **Управление состоянием сервера** — обязательно использовать TanStack Query для всех API-запросов (кэширование, лоадинг, обработка ошибок, инвалидация). Обычные хуки (`useEffect`) для API запрещены.
- **Тёмная тема** — premium спортивный стиль
- **Glassmorphism** — карточки с полупрозрачным фоном и blur
- **Двуязычность** — RU / EN, автоопределение по браузеру + переключатель в header

---

## Цветовая палитра

| Назначение | Цвет | HEX |
|------------|------|-----|
| Фон страницы | Тёмный navy | `#0f172a` |
| Фон карточек | Slate | `#1e293b` |
| Фон раскрытой карточки | Чуть светлее | `#334155` |
| OVER (рост) | Зелёный | `#22c55e` |
| UNDER (падение) | Красный | `#ef4444` |
| Risk Low | Зелёный | `#22c55e` |
| Risk Medium | Жёлтый | `#eab308` |
| Risk High | Красный | `#ef4444` |
| Основной текст | Белый | `#f8fafc` |
| Вторичный текст | Серый | `#94a3b8` |
| Accent / ссылки | Голубой | `#38bdf8` |
| Borders glassmorphism | Полупрозрачный | `rgba(255,255,255,0.1)` |

---

## Структура страницы (сверху вниз)

### 1. Header
```
[🏀 Future Oracle]         [Accuracy: 67%]  [Last sync: 2 min ago]  [RU | EN]  [Войти / 👤 User]
```
- Логотип + название
- Общая точность системы (badge)
- Время последней синхронизации
- Переключатель языка RU/EN
- **Кнопка «Войти»** (гость) или **аватар + имя** (авторизованный)

### 2. Статистика системы (3 карточки в ряд)
```
[ Всего прогнозов: 142 ]  [ Правильных: 95 ]  [ Точность: 66.9% ]
```

### 3. Список матчей (вертикальный)

#### Свёрнутая карточка матча:
```
[LAL logo] LAL  vs  BOS [BOS logo]     Mar 15 • 20:30     [OVER 220.5]  (37%)  ▼
```
- Логотипы команд (CDN: `https://cdn.nba.com/logos/nba/{team_id}/primary/L/logo.svg`)
- Аббревиатуры команд
- Дата и время
- Badge направления (зелёный OVER / красный UNDER) + линия
- Circular confidence %
- Стрелка раскрытия

#### Paywall для гостей (после 3-го матча):
```
┌────────────────────────────────────────────────────┐
│  ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░  │
│  ░░░░░░░░░░  BLUR / РАЗМЫТИЕ  ░░░░░░░░░░░░░░░░░░  │
│  ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░  │
│            [🔒 Войдите, чтобы увидеть             │
│               все прогнозы]                        │
│            [Войти]  [Регистрация]                  │
└────────────────────────────────────────────────────┘
```
- Остальные матчи размыты (CSS `filter: blur(8px)`) 
- Поверх — CTA с кнопками входа/регистрации
- Клик → открывает AuthModal

#### Раскрытая карточка (Framer Motion — AnimatePresence):
```
┌──────────────────────────────────────────────────┐
│  [MIA] MIA  vs  MIL [MIL]    Mar 16 • 19:00   ▲ │
│                                                   │
│  ┌─ Прогноз ────────────────────────────────────┐ │
│  │  OVER     Прогноз: 224.3  │  Линия: 220.5   │ │
│  │                           │  Риск: 🟡 Medium │ │
│  └──────────────────────────────────────────────┘ │
│                                                   │
│  ┌─ Уверенность ────────────────────────────────┐ │
│  │  ████████████░░░░░░░░░░░░░░░░░░░  36.5%      │ │
│  └──────────────────────────────────────────────┘ │
│                                                   │
│  ┌─ Доступные линии (кф ≥ 1.75) ────────────────┐ │
│  │  Направление │ Линия  │ Коэфф. │ Запас       │ │
│  │  OVER        │ 218.5  │ 1.75   │ +5.8        │ │
│  │  OVER        │ 220.5  │ 1.90   │ +3.8  main  │ │
│  │  OVER        │ 222.5  │ 2.05   │ +1.8        │ │
│  └──────────────────────────────────────────────┘ │
│                                                   │
│  ┌─ Аргументы ЗА ─────┐ ┌─ Аргументы ПРОТИВ ───┐ │
│  │ ✅ Heat ORtg 114.2  │ │ ⛔ Bucks DRtg 106.1  │ │
│  │ ✅ Pace 101.3×100.8 │ │ ⛔ Butler травма      │ │
│  │ ✅ Last5 avg: 228.4 │ │ ⛔ StdDev = 14.8     │ │
│  └─────────────────────┘ └──────────────────────┘ │
│                                                   │
│  ┌─ Разбор алгоритма ──────────────────────────-┐ │
│  │ Шаг 1: Kt = 0.75 (травма)                    │ │
│  │ Шаг 2: ORtg 114.2 → 110.3 │ DRtg → 110.8    │ │
│  │ Шаг 3: Pace = 101.9                          │ │
│  │ Шаг 4: PPP home=1.106 │ away=1.098           │ │
│  │ Шаг 5: IT home=112.7 │ away=111.9            │ │
│  │ Шаг 6: Total=224.6, Form adj=-0.3 → 224.3    │ │
│  └──────────────────────────────────────────────┘ │
│                                                   │
│  ┌─ Факторы риска ──────────────────────────────┐ │
│  │ [🟡 Близко к линии (diff=3.8)]               │ │
│  │ [⚪ Нет On/Off для 2 игроков]                │ │
│  └──────────────────────────────────────────────┘ │
│                                                   │
│  ┌─ Источники данных ───────────────────────────┐ │
│  │ balldontlie.io (обновлено 12:30)              │ │
│  │ The Odds API (обновлено 12:45)                │ │
│  │ Матчей: Heat 67, Bucks 69                     │ │
│  └──────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────┘
```

---

## Компоненты React

```
src/
├── components/
│   ├── Header.jsx                  # Лого, accuracy, sync, lang switch
│   ├── StatsBar.jsx                # 3 карточки статистики
│   ├── GamesList.jsx               # Список матчей (использует useQuery)
│   ├── GameCard.jsx                # Свёрнутая карточка матча (с Link to=/match/:id)
│   ├── GuestPaywall.jsx            # Blur + CTA для неавторизованных
│   ├── AuthModal.jsx               # Модальное окно входа/регистрации
│   │   ├── LoginForm.jsx           # Email + password
│   │   ├── RegisterForm.jsx        # Регистрация (использует useMutation)
│   │   └── GoogleButton.jsx        # Кнопка «Войти через Google»
│   ├── PredictionCard.jsx          # Раскрытая карточка прогноза
│   │   ├── PredictionHeader.jsx    # OVER/UNDER + Total + Line + Risk
│   │   ├── ConfidenceBar.jsx       # Animated progress bar
│   │   ├── AvailableLines.jsx      # Таблица линий кф ≥ 1.75
│   │   ├── ArgumentsPanel.jsx      # За / Против (2 колонки)
│   │   ├── AlgorithmBreakdown.jsx  # 6 шагов с числами
│   │   ├── RiskFactors.jsx         # Цветные теги рисков
│   │   └── DataSources.jsx         # Источники данных
│   ├── LanguageSwitcher.jsx        # RU/EN toggle
│   ├── UserMenu.jsx                # Аватар + dropdown (logout)
│   └── TeamLogo.jsx                # Логотип команды из CDN
├── pages/
│   ├── DashboardPage.jsx           # Главная страница (список)
│   └── MatchDetailPage.jsx         # Страница конкретного матча
├── hooks/
│   └── queries/                    # Кастомные хуки TanStack Query
│       ├── useGames.js             # Получение списка игр
│       └── useMatchDetail.js       # Получение деталей игры
├── context/
│   └── AuthContext.jsx             # Состояние авторизации (user, login, logout)
├── i18n/
│   ├── i18n.js                     # Конфигурация react-i18next
│   ├── ru.json                     # Русские переводы
│   └── en.json                     # Английские переводы
├── services/
│   └── api.js                      # Axios/fetch обёртка для backend API (с CSRF)
├── App.jsx                         # Router + AuthProvider + QueryClientProvider
└── main.jsx                        # Entry point
```

---

## Локализация (i18n)

### Ключевые переводы:

| Ключ | RU | EN |
|------|----|----|
| `header.title` | Future Oracle | Future Oracle |
| `header.accuracy` | Точность | Accuracy |
| `header.lastSync` | Обновлено | Last sync |
| `stats.total` | Всего прогнозов | Total Predictions |
| `stats.correct` | Правильных | Correct |
| `stats.accuracy` | Точность | Accuracy |
| `prediction.over` | БОЛЬШЕ | OVER |
| `prediction.under` | МЕНЬШЕ | UNDER |
| `prediction.predictedTotal` | Прогноз тотала | Predicted Total |
| `prediction.mainLine` | Основная линия | Main Line |
| `prediction.confidence` | Уверенность | Confidence |
| `prediction.availableLines` | Доступные линии | Available Lines |
| `prediction.odds` | Коэфф. | Odds |
| `prediction.margin` | Запас | Margin |
| `prediction.argumentsFor` | Аргументы ЗА | Arguments For |
| `prediction.argumentsAgainst` | Аргументы ПРОТИВ | Arguments Against |
| `prediction.algorithmBreakdown` | Разбор алгоритма | Algorithm Breakdown |
| `prediction.step` | Шаг | Step |
| `risk.title` | Факторы риска | Risk Factors |
| `risk.low` | Низкий | Low |
| `risk.medium` | Средний | Medium |
| `risk.high` | Высокий | High |
| `risk.closeLine` | Близко к линии | Close to line |
| `risk.injuryCorrection` | Большая коррекция на травмы | Large injury correction |
| `risk.smallSample` | Малая выборка | Small sample size |
| `risk.highVariance` | Высокая дисперсия | High variance |
| `risk.missingOnOff` | Нет On/Off данных | Missing On/Off data |
| `sources.title` | Источники данных | Data Sources |
| `sources.updated` | обновлено | updated |
| `sources.gamesCount` | Матчей в выборке | Games in sample |
| `auth.login` | Войти | Sign In |
| `auth.register` | Регистрация | Sign Up |
| `auth.logout` | Выйти | Sign Out |
| `auth.email` | Email | Email |
| `auth.password` | Пароль | Password |
| `auth.name` | Имя | Name |
| `auth.googleButton` | Войти через Google | Sign in with Google |
| `auth.paywallTitle` | Войдите, чтобы увидеть все прогнозы | Sign in to see all predictions |
| `auth.or` | или | or |

---

## Анимации (Framer Motion)

| Элемент | Анимация |
|---------|----------|
| Раскрытие карточки | `AnimatePresence` + `motion.div` height auto, opacity 0→1, 300ms ease |
| Confidence bar | `motion.div` width 0% → N%, 800ms spring при появлении |
| Карточки статистики | Stagger fade-in при загрузке (100ms delay каждая) |
| Badge OVER/UNDER | Subtle pulse glow при hover |
| Переключатель языка | Rotate transition при смене |

---

## Логотипы команд NBA

Источник: NBA CDN
```
https://cdn.nba.com/logos/nba/{team_id}/primary/L/logo.svg
```

Маппинг team_id → external_id из таблицы teams в БД.

Fallback: первые 3 буквы аббревиатуры команды в цветном круге.

---

## Адаптивность

| Breakpoint | Поведение |
|------------|----------|
| Desktop (≥1024px) | Центрированный контейнер max-w-4xl |
| Tablet (768-1023px) | Полная ширина с padding |
| Mobile (< 768px) | Аргументы За/Против — в столбик вместо двух колонок |

---

## Структура проекта (frontend)

```
frontend/
├── index.html
├── package.json
├── vite.config.js
├── postcss.config.js
├── src/
│   ├── main.jsx
│   ├── App.jsx
│   ├── index.css                    # TailwindCSS v4 imports + custom styles
│   ├── components/                  # 12 компонентов
│   ├── i18n/                        # Конфиг + 2 JSON файла переводов
│   └── services/api.js
└── public/
    └── favicon.svg
```
