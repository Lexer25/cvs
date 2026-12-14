@echo off
rem AdTablo: запуск диспетчера рекламы.
rem Без параметров - постоянный цикл. Аргументы передаются в adtablo.php.
rem Пример: run_adtablo.bat --once

setlocal

set "PHP=C:\xampp\php\php.exe"

if not exist "%PHP%" (
    echo Не найден PHP: %PHP%
    pause
    exit /b 1
)

if not exist "%~dp0logs" mkdir "%~dp0logs"

"%PHP%" "%~dp0adtablo.php" %*
set "CODE=%ERRORLEVEL%"

if not "%~1"=="--once" (
    echo.
    echo Диспетчер AdTablo остановлен с кодом %CODE%.
    pause
)

exit /b %CODE%
