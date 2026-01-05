@echo off
title AI Voice Cloning System

REM Activate virtual environment
call venv\Scripts\activate.bat

REM Clear terminal
cls
echo 🎤 Starting AI Voice Cloning Server...

REM Run Flask server in new window
start "Flask Server" cmd /k python voice_server.py

REM Wait 5 seconds for server to start
timeout /t 5 /nobreak

REM Open Chrome with client
echo 🌐 Opening Client Interface in Chrome...
start chrome "http://localhost/Project_Folder/index.php"

echo ✅ All done. Server running & browser opened.
pause
