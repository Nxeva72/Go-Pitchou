@echo off
rem Relance simplement le site (la base doit déjà être installée).
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\installer.ps1" -SeulementLancer
pause
