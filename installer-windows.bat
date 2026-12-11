@echo off
rem Première installation : crée la base, les données de test, puis lance le site.
rem MySQL doit être démarré dans XAMPP (bouton Start).
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\installer.ps1"
pause
