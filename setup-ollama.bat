@echo off
chcp 65001 >nul
cd /d "%~dp0"

rem === UBAH DI SINI kalau perlu ===
set OLLAMA_DIR=D:\Ollama
set OLLAMA_MODELS=D:\Ollama\models
set CHAT_MODEL=qwen2.5:7b
set EMBED_MODEL=bge-m3
rem (samakan nama model dengan .env)

echo.
echo === Setup Pojok Belajar + Ollama ===
echo Model akan disimpan di: %OLLAMA_MODELS%
echo.

set "PATH=%PATH%;%OLLAMA_DIR%"

where ollama >nul 2>&1
if errorlevel 1 (
  echo [X] ollama.exe tidak ditemukan di %OLLAMA_DIR%.
  echo     Cek lokasi install lalu ubah OLLAMA_DIR di bagian atas skrip ini.
  pause
  exit /b 1
)

where php >nul 2>&1
if errorlevel 1 (
  echo [X] PHP tidak ditemukan. Jalankan skrip ini dari Terminal Laragon.
  pause
  exit /b 1
)

if not exist "%OLLAMA_MODELS%" mkdir "%OLLAMA_MODELS%"

if not exist .env copy .env.example .env >nul
findstr /b /c:"APP_KEY=base64" .env >nul || php artisan key:generate

echo [0/4] Menyalakan ulang server Ollama agar memakai folder di D:
taskkill /f /im "ollama app.exe" >nul 2>&1
taskkill /f /im ollama.exe >nul 2>&1
timeout /t 2 /nobreak >nul
start "Ollama Server (jangan ditutup)" /min ollama serve
timeout /t 6 /nobreak >nul

echo [1/4] Mengunduh model chat: %CHAT_MODEL%  (beberapa GB, sabar ya)
ollama pull %CHAT_MODEL% || goto gagal

echo [2/4] Mengunduh model embedding: %EMBED_MODEL%
ollama pull %EMBED_MODEL% || goto gagal

echo [3/4] Menyiapkan database
php artisan config:clear
php artisan migrate --force || goto gagal

echo [4/4] Memeriksa koneksi
php artisan ollama:check || goto gagal

echo.
echo === Selesai! ===
echo Jendela "Ollama Server" yang minimize JANGAN ditutup selama aplikasi dipakai.
echo Kalau sudah ada materi guru dari sebelum pindah ke Ollama, jalankan:
echo     php artisan rag:reindex
echo Lalu mulai aplikasi:
echo     php artisan serve
echo.
pause
exit /b 0

:gagal
echo.
echo [X] Ada langkah yang gagal. Baca pesan di atas, lalu jalankan ulang skrip ini.
pause
exit /b 1
