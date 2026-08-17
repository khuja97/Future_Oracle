#!/bin/bash

# Переходим в директорию микросервиса
cd "$(dirname "$0")/nba_analytics"

# Создаем виртуальное окружение, если его нет
if [ ! -d "venv" ]; then
    echo "Creating virtual environment..."
    python3 -m venv venv
    echo "Installing dependencies..."
    source venv/bin/activate
    pip install -r requirements.txt
else
    source venv/bin/activate
fi

# Запускаем микросервис с защитой: слушаем только локалхост
echo "Starting NBA Analytics API on http://127.0.0.1:8001..."
echo "Press Ctrl+C to stop"
uvicorn main:app --host 127.0.0.1 --port 8001 --reload
