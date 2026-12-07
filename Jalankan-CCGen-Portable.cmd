@echo off
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\run-portable.ps1" -OpenDesktop
if errorlevel 1 pause