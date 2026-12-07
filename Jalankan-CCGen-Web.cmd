@echo off
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0Jalankan-CCGen-Web.ps1"
if errorlevel 1 pause
