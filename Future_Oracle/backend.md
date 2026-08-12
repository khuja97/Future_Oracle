# Future Oracle — Backend Plan (NBA Game Totals Predictor)

> [!IMPORTANT]
> **Disclaimer**: Прототип. Не является рекомендацией для ставок. Реальные деньги не подключаются.

---

## Стек

| Компонент | Технология |
|-----------|------------|
| Backend | **Laravel** (PHP 8.2+) |
| Auth | **Laravel Sanctum** (SPA cookie auth) + **Laravel Socialite** (Google OAuth) |
| Database | **PostgreSQL** (локальный, стандартные настройки) |
| Источник 1 | **balldontlie.io** — box score → рассчитываем ORtg, DRtg, Pace |
| Источник 2 | **The Odds API** — все линии тоталов (альтернативные + основная) |
| Seed-данные | On/Off splits, травмы |

---

## Алгоритм прогнозирования

### Основная модель (6 шагов)

#### Шаг 1. Коэффициент игрового времени травмированного игрока
$$K_t = \frac{MPG}{48}$$

#### Шаг 2. Корректировка рейтингов на травмы
$$ORtg_{new} = ORtg_{base} + \sum(On/Off_{ORtg} \times K_t)$$
$$DRtg_{new} = DRtg_{base} + \sum(On/Off_{DRtg} \times K_t)$$

#### Шаг 3. Темп матча
$$Pace_{match} = \frac{Pace_{home} \times Pace_{away}}{Pace_{league}}$$

#### Шаг 4. Очки за владение
$$PPP_{home} = \frac{ORtg_{home} + DRtg_{away}}{2 \times 100}$$
$$PPP_{away} = \frac{ORtg_{away} + DRtg_{home}}{2 \times 100}$$

#### Шаг 5. Базовые тоталы
$$IT_{base\_home} = Pace_{match} \times PPP_{home}$$
$$IT_{base\_away} = Pace_{match} \times PPP_{away}$$

#### Шаг 6. HCA + финальный тотал
$$Total_{match} = IT_{base\_home} + IT_{base\_away}$$
HCA (±1.5) используется только для индивидуальных тоталов команд, не влияет на общий.

---

### Корректировка на форму (last 5 games)
$$Form_{adj} = \frac{AvgTotal_{last5} - AvgTotal_{season}}{2}$$
$$Total_{final} = Total_{match} + Form_{adj\_home} + Form_{adj\_away}$$

---

### Работа с букмекерскими линиями

**Хранение:** Все альтернативные тоталы от каждого букмекера сохраняются в БД.

**Основная линия (main line):** Та, где коэффициенты ближе всего к 1.90/1.90 (самая сбалансированная). Используется для:
- Определения direction (OVER/UNDER)
- Расчёта confidence

**Фильтрация для карточки:** Показываем только линии, где кф ≥ 1.75 и направление совпадает с нашим прогнозом.

**Пример.** `Total_final = 224.3`:

| Линия | Направление | Кф | Запас | Показываем? |
|-------|------------|-----|-------|-------------|
| 215.5 | Over | 1.55 | +8.8 | ❌ кф < 1.75 |
| 218.5 | Over | 1.75 | +5.8 | ✅ |
| 220.5 | Over | 1.90 | +3.8 | ✅ ← main line |
| 222.5 | Over | 2.05 | +1.8 | ✅ |
| 225.5 | Under | 1.55 | −1.2 | ❌ кф < 1.75 |
| 228.5 | Under | 1.80 | −4.2 | ✅ |

---

### Direction

$$Direction = \begin{cases} OVER & \text{если } Total_{final} > Main\_line \\ UNDER & \text{если } Total_{final} < Main\_line \end{cases}$$

---

### Confidence (z-score)

$$diff = |Total_{final} - Main\_line|$$
$$StdDev = \text{среднее StdDev тоталов обеих команд}$$
$$Confidence = \min\left(\frac{diff}{StdDev} \times 50, \; 95\right)$$

| diff | StdDev=13 | Confidence |
|------|-----------|------------|
| 0.5 | 13 | 1.9% |
| 3.8 | 13 | 14.6% |
| 9.5 | 13 | 36.5% |
| 14.5 | 13 | 55.8% |
| 24.5 | 13 | 94.2% |

---

### Оценка риска (баллы 0-100)

| # | Фактор | Условие | Баллы |
|---|--------|---------|-------|
| 1 | Близость к линии | diff < 3 | +30 |
| 2 | Большая коррекция на травмы | ΣK_t > 1.0 | +25 |
| 3 | Малая выборка | games_played < 15 | +20 |
| 4 | Высокая дисперсия | StdDev > 15 | +15 |
| 5 | Нет On/Off данных | данные отсутствуют | +10 |

| Risk total | Уровень |
|------------|---------|
| 0-20 | 🟢 Low |
| 21-45 | 🟡 Medium |
| 46+ | 🔴 High |

---

### Самооценка ошибок

1. После матча записываем `actual_total`
2. was_correct = (Direction == (actual_total > Main_line ? OVER : UNDER))
3. Пересчитываем шаги алгоритма → находим какой фактор ошибся
4. Дашборд: accuracy rate + breakdown по факторам

---

## Авторизация

### Механизм
- **Laravel Sanctum** — cookie-based SPA аутентификация
- **Laravel Socialite** — Google OAuth

### Уровни доступа

| Пользователь | Доступ |
|-------------|--------|
| **Гость** (не авторизован) | Видит **3 матча** из списка. Раскрытие карточки работает. Остальные матчи скрыты за блюром с кнопкой «Войти» |
| **Авторизованный** | Видит **все матчи**, полный доступ |

### Эндпоинты авторизации

```
POST /api/auth/register           # Регистрация (email + password)
POST /api/auth/login              # Вход (email + password)
POST /api/auth/logout             # Выход
GET  /api/auth/user               # Текущий пользователь
GET  /api/auth/google/redirect    # Редирект на Google OAuth
GET  /api/auth/google/callback    # Callback от Google
```

### Логика в GameController

```php
// GET /api/games
if (auth()->guest()) {
    return Game::with('prediction')->latest()->limit(3)->get();
}
return Game::with('prediction')->latest()->get();
```

### Таблица users

| Поле | Тип |
|------|-----|
| id | PK |
| name | string |
| email | string unique |
| password | string nullable (null для OAuth) |
| google_id | string nullable |
| avatar | string nullable |
| email_verified_at | timestamp nullable |
| remember_token | string nullable |
| timestamps | |

---

## Расчёт ORtg / DRtg / Pace из balldontlie.io

Из `/v1/stats` (per-game player stats) суммируем по команде за матч:

$$Possessions = FGA + 0.44 \times FTA - ORB + TOV$$
$$ORtg = \frac{Points}{Possessions} \times 100$$
$$DRtg = \frac{Points\;Allowed}{Possessions} \times 100$$
$$Pace = Possessions$$

---

## База данных (9 таблиц)

### sources
| Поле | Тип |
|------|-----|
| id | PK |
| name | string |
| type | enum(api, seed) |
| base_url | string nullable |
| last_fetched_at | timestamp nullable |

### teams
| Поле | Тип |
|------|-----|
| id | PK |
| name | string |
| abbreviation | string |
| city | string |
| conference | string |
| division | string |
| external_id | integer |

### players
| Поле | Тип |
|------|-----|
| id | PK |
| first_name | string |
| last_name | string |
| team_id | FK → teams |
| position | string |
| mpg | decimal |
| external_id | integer |

### games
| Поле | Тип |
|------|-----|
| id | PK |
| external_id | integer |
| home_team_id | FK → teams |
| away_team_id | FK → teams |
| home_score | integer nullable |
| away_score | integer nullable |
| total | integer nullable |
| status | enum(scheduled, final) |
| scheduled_at | timestamp |
| season | integer |
| source_id | FK → sources |

### team_stats
| Поле | Тип |
|------|-----|
| id | PK |
| team_id | FK → teams |
| season | integer |
| ortg | decimal |
| drtg | decimal |
| pace | decimal |
| avg_points_scored | decimal |
| avg_points_allowed | decimal |
| avg_total | decimal |
| last5_avg_total | decimal |
| stddev_total | decimal |
| games_played | integer |
| computed_at | timestamp |

### player_impacts
| Поле | Тип |
|------|-----|
| id | PK |
| player_id | FK → players |
| season | integer |
| on_off_ortg | decimal |
| on_off_drtg | decimal |
| is_injured | boolean default false |
| injury_note | string nullable |

### odds_data
| Поле | Тип |
|------|-----|
| id | PK |
| game_id | FK → games |
| source_id | FK → sources |
| bookmaker_name | string |
| total_line | decimal |
| over_odds | decimal |
| under_odds | decimal |
| is_main_line | boolean |
| fetched_at | timestamp |

> Одна строка = одна линия от одного букмекера. На матч — много строк.
> `is_main_line` = true для линии с самыми сбалансированными коэффициентами.

### predictions
| Поле | Тип |
|------|-----|
| id | PK |
| game_id | FK → games |
| direction | enum(over, under) |
| predicted_total | decimal |
| main_line | decimal |
| confidence | decimal |
| risk_level | enum(low, medium, high) |
| risk_score | integer |
| risk_reasons | JSON |
| arguments_for | JSON |
| arguments_against | JSON |
| factor_scores | JSON |
| filtered_lines | JSON |
| actual_total | integer nullable |
| was_correct | boolean nullable |
| dataset_ready | boolean default(false) |
| error_analysis | JSON nullable |
| evaluated_at | timestamp nullable |

> `factor_scores` — результат каждого из 6 шагов алгоритма (для прослеживаемости).
> `filtered_lines` — линии с кф ≥ 1.75, совпадающие с direction.
> `dataset_ready` — флаг, означающий, что матч завершен, `actual_total` заполнен, и эта запись готова для использования в обучении ML-модели.

### prediction_history
| Поле | Тип |
|------|-----|
| id | PK |
| prediction_id | FK → predictions |
| old_direction | string |
| old_confidence | decimal |
| new_direction | string |
| new_confidence | decimal |
| change_reason | string |
| changed_at | timestamp |

### raw_api_data
| Поле | Тип |
|------|-----|
| id | PK |
| source_id | FK → sources |
| endpoint | string |
| request_params | JSON |
| response_json | JSON |
| data_type | string |
| fetched_at | timestamp |

---

## Структура проекта (backend)

```
backend/                              # Laravel
├── app/
│   ├── Models/                        # 10 моделей
│   │   ├── User.php
│   │   ├── Source.php
│   │   ├── Team.php
│   │   ├── Player.php
│   │   ├── Game.php
│   │   ├── TeamStat.php
│   │   ├── PlayerImpact.php
│   │   ├── OddsData.php
│   │   ├── Prediction.php
│   │   ├── PredictionHistory.php
│   │   └── RawApiData.php
│   ├── Services/
│   │   ├── BallDontLieService.php     # API → сырые данные
│   │   ├── OddsApiService.php         # API → линии
│   │   ├── StatsCalculator.php        # Box score → ORtg, DRtg, Pace
│   │   ├── PredictionEngine.php       # 6 шагов + confidence + risk
│   │   └── EvaluationService.php      # Проверка прошлых прогнозов
│   └── Http/Controllers/
│       ├── AuthController.php         # Register, login, logout
│       ├── GoogleAuthController.php   # Google OAuth
│       ├── GameController.php
│       ├── PredictionController.php
│       └── DashboardController.php
├── database/
│   ├── migrations/                    # 10 миграций (+ users)
│   └── seeders/
│       ├── TeamSeeder.php             # 30 команд NBA
│       ├── PlayerImpactSeeder.php     # On/Off splits ключевых игроков
│       └── SampleGamesSeeder.php      # Демо-матчи с реальными данными
├── routes/api.php
└── config/services.php                # API ключи
```

---

## API Routes

```
# Публичные (гости видят limit=3)
GET  /api/games                     # Список матчей (гость: 3, auth: все)
GET  /api/games/{id}                # Детали + полный прогноз
GET  /api/dashboard/stats           # Accuracy, статистика

# Авторизация
POST /api/auth/register             # Регистрация
POST /api/auth/login                # Вход
POST /api/auth/logout               # Выход (auth)
GET  /api/auth/user                 # Текущий пользователь (auth)
GET  /api/auth/google/redirect      # Google OAuth
GET  /api/auth/google/callback      # Google callback

# Защищённые (только auth)
POST /api/data/sync                 # Синхронизация из API (ручной триггер, обычно работает крон)
POST /api/predictions/generate      # Генерация прогнозов
POST /api/predictions/evaluate      # Проверка прошлых
```

---

## Фоновые задачи (Laravel Scheduler)

Внешние API **запрещено** вызывать синхронно при HTTP-запросе пользователя. Все данные обновляются в фоне:
- **`sync:balldontlie`** — запускается раз в сутки (например, в `02:00`). Обновляет статистику игроков, команд и расписание.
- **`sync:odds`** — запускается каждый час (например, `hourly()`). Обновляет линии букмекеров для предстоящих матчей.
- **`predictions:evaluate`** — запускается раз в сутки после завершения матчей. Заполняет `actual_total`, `was_correct`, ставит `dataset_ready = true`. Это формирует исторический датасет для будущего перехода на ML-модели.

---

## Обработка ошибок API и Edge Cases

В сервисных классах реализована строгая обработка исключений:
- **Zero Division (Деление на ноль):** Если `MPG = 0`, то $K_t = 0$. Если `Pace_league = 0`, используется fallback-значение (например, 100).
- **Отказ The Odds API:** Если API букмекеров недоступно (timeout, 5xx), алгоритм пропускает шаг выравнивания по линии, не падает с ошибкой, а начисляет штрафные баллы в `risk_score` (+15 Risk Score за отсутствие рыночного контекста).

---

## Verification Plan

```bash
cd backend && php artisan test
php artisan migrate:fresh --seed
curl http://localhost:8000/api/games
```

Прослеживаемость: из `predictions.factor_scores` JSON → ручная подстановка в формулы → результат совпадает с `predicted_total`.
