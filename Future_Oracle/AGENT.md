# Future Oracle - Agent Guidelines

This document contains the core context, architectural decisions, and rules for developing "Future Oracle" — an NBA Game Totals Predictor. Please review this carefully before modifying the codebase to ensure alignment with the project's logic and constraints.

## 1. Project Overview
**Future Oracle** is a prototype web application designed to predict NBA game totals (OVER/UNDER) by analyzing real match statistics and bookmaker odds.
- **Goal:** Provide highly analytical predictions with calculated confidence scores, risk assessments, and a step-by-step breakdown of the logical algorithm.
- **Data Collection for AI:** A critical requirement is to build a historical dataset pairing our predictions (`factor_scores`) with actual final game scores. This dataset is the foundation for transitioning the deterministic algorithm into a data-centric AI/ML predictive system in the future.
- **Restrictions:** This is a prototype and not a tool for financial or betting advice. Real money processing is strictly prohibited.

## 2. Tech Stack
- **Backend:** Laravel (PHP 8.2+) providing a RESTful API.
- **Database:** PostgreSQL (local setup).
- **Authentication:** Laravel Sanctum (SPA cookie-based auth) + Laravel Socialite (Google OAuth).
- **Frontend:** React (Vite) + TailwindCSS v4.
- **Styling & UI:** Dark premium theme, glassmorphism UI elements, and responsive design.
- **Animations:** Framer Motion (used for expanding prediction cards and progress bars).
- **Localization:** `react-i18next` for bilingual RU/EN support (auto-detect based on browser + manual toggle).

## 3. Data Sources, APIs & Automation
1. **balldontlie.io:** Used for fetching game scores, schedules, and raw player stats.
2. **The Odds API:** Used for fetching bookmaker lines (totals) and odds.
3. **Seed Data:** Used for On/Off splits and injury reports.
- **Automation (Laravel Scheduler):** External APIs MUST NOT be called synchronously during user requests. 
  - Basic stats (balldontlie.io) must be updated once daily via background jobs.
  - Betting lines (The Odds API) must be updated hourly via background jobs.

## 4. Core Prediction Algorithm (Strict)
The system uses a 6-step deterministic mathematical model. **Do not deviate from these formulas under any circumstances.**

1. **Injury Factor ($K_t$):** $K_t = MPG / 48$
2. **Adjusted Ratings:** 
   $ORtg_{new} = ORtg_{base} + \sum(On/Off_{ORtg} \times K_t)$
   $DRtg_{new} = DRtg_{base} + \sum(On/Off_{DRtg} \times K_t)$
3. **Match Pace:** $Pace_{match} = (Pace_{home} \times Pace_{away}) / Pace_{league}$
4. **Points Per Possession (PPP):**
   $PPP_{home} = (ORtg_{home} + DRtg_{away}) / (2 \times 100)$
   $PPP_{away} = (ORtg_{away} + DRtg_{home}) / (2 \times 100)$
5. **Base Totals:** $IT_{base} = Pace_{match} \times PPP$
6. **Final Total:** $Total_{match} = IT_{base\_home} + IT_{base\_away}$
7. **Form Adjustment:** $Form_{adj} = (AvgTotal_{last5} - AvgTotal_{season}) / 2$. Added to Final Total.

**Edge Cases & Exception Handling:**
- **Zero Division:** Always safeguard against division by zero (e.g., if a player has 0 MPG, $K_t = 0$; if league pace is 0, fallback to 100).
- **API Unavailability:** If bookmaker API fails or is unavailable, skip the odds alignment step and apply a penalty (+15 Risk Score for missing market context).

## 5. Confidence, Risk, and Lines
- **Main Line:** The specific bookmaker line with the most balanced odds (closest to 1.90 / -110 on both sides). 
- **Alternate Lines:** In the UI, only display alternate lines where the odds are $\ge 1.75$ AND the direction matches our model's prediction.
- **Confidence Calculation:** $Confidence = \min((|Total_{final} - Main\_line| / StdDev) \times 50, 95)$
- **Risk Score (0-100):** Close to the line ($diff < 3$): +30 | Large injury correction ($\sum K_t > 1$): +25 | Small sample size ($games < 15$): +20 | High variance ($StdDev > 15$): +15 | Missing On/Off data: +10 | Bookmaker API unavailable: +15.

## 6. Development Rules & Conventions

### Backend (Laravel)
- **Architecture:** Keep logic strictly out of controllers; rely heavily on dedicated Services.
- **Traceability & ML Dataset:** All calculated intermediate factor scores MUST be saved as JSON in `predictions.factor_scores`. A scheduled job must run after games conclude to update `actual_total` in the predictions table, completing the historical ML dataset.
- **Authentication & CORS:** Ensure strict CORS configuration (`config/cors.php`) and properly set `SANCTUM_STATEFUL_DOMAINS` in the `.env` file to guarantee SPA cookie-based auth works seamlessly.
- **Guest Access:** Guests can only view a maximum of 3 games via API (`limit(3)`).

### Frontend (React)
- **Routing:** Use React Router (or TanStack Router). While it functions as an SPA, proper routing (e.g., `/match/lal-vs-bos`) is mandatory to support SEO capabilities, direct link sharing, and commercial viability.
- **State Management (Data Fetching):** Standard `useEffect`/`useState` hooks are FORBIDDEN for API calls. You MUST use **TanStack Query (React Query)** for server state management, caching, error handling, loading states, and cache invalidation. Context is still used for Authentication state.
- **UI/UX:** Adhere strictly to the dark premium sports aesthetic. Build components using Tailwind's utility classes.
- **Paywall Implementation:** Implement a visual blur paywall for unauthenticated users on unauthorized routes/data.
- **Localization:** All text displayed in the UI must be internationalized using `react-i18next`.
