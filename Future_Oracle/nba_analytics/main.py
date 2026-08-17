from fastapi import FastAPI, HTTPException, Security, Depends
from fastapi.security import APIKeyHeader
from pydantic import BaseModel
from nba_api.stats.endpoints import teamdashboardbygeneralsplits
import time
import os

app = FastAPI(title="Future Oracle - NBA Analytics API")

API_KEY_HEADER = APIKeyHeader(name="X-API-Key")
SECRET_KEY = os.environ.get("NBA_ANALYTICS_SECRET", "default_dev_secret_123")

def verify_api_key(api_key_header: str = Security(API_KEY_HEADER)):
    if api_key_header != SECRET_KEY:
        raise HTTPException(status_code=401, detail="Unauthorized: Invalid API Key")
    return api_key_header

from nba_api.stats.static import teams

class AdvancedStats(BaseModel):
    team_abbr: str
    ortg: float
    drtg: float
    pace: float

@app.get("/api/v1/teams/{team_abbr}/advanced", response_model=AdvancedStats)
def get_advanced_stats(team_abbr: str, api_key: str = Depends(verify_api_key)):
    try:
        # Ищем официальный ID команды по аббревиатуре (например, "BOS")
        nba_team = teams.find_team_by_abbreviation(team_abbr)
        if not nba_team:
            raise HTTPException(status_code=404, detail=f"Team {team_abbr} not found in nba_api static")
            
        nba_team_id = nba_team['id']

        # Небольшая задержка для предотвращения бана по Rate Limit от NBA.com
        time.sleep(0.5)
        
        # Получаем данные
        dashboard = teamdashboardbygeneralsplits.TeamDashboardByGeneralSplits(
            team_id=nba_team_id,
            measure_type_detailed_defense='Advanced'
        )
        
        df = dashboard.get_data_frames()[0]
        
        if df.empty:
            raise HTTPException(status_code=404, detail="Stats not found for this team")
            
        stats = df.iloc[0] # Берем общую статистику (Overall)
        
        return AdvancedStats(
            team_abbr=team_abbr,
            ortg=float(stats['OFF_RATING']),
            drtg=float(stats['DEF_RATING']),
            pace=float(stats['PACE'])
        )
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
