@echo off
setlocal

echo ========================================
echo InnSync Local Launcher
echo ========================================
echo.

set "PHP_EXE="

if exist "C:\laragon\bin\php" (
  for /f "delims=" %%P in ('dir /b /s /a-d "C:\laragon\bin\php\php.exe" ^| sort /r') do (
    if not defined PHP_EXE set "PHP_EXE=%%P"
  )
)

if not defined PHP_EXE (
  for %%P in (php.exe) do set "PHP_EXE=%%~$PATH:P"
)

if not defined PHP_EXE (
  echo ERROR: Could not find php.exe.
  echo.
  echo Option 1: Start Laragon and open:
  echo   http://localhost/InnSync/
  echo.
  echo Option 2: Install/add PHP to PATH then rerun this file.
  pause
  exit /b 1
)

echo Using PHP:
echo   %PHP_EXE%
echo.
echo Starting InnSync on http://localhost/InnSync/
echo Press Ctrl+C to stop the server.
echo.

"%PHP_EXE%" -S localhost:3000 -t public

endlocal
