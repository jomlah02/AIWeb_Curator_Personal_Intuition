@echo off
cd /d "%~dp0"

if not exist "%USERPROFILE%\cloudflared\cloudflared.exe" (
  echo cloudflared belum ada di %USERPROFILE%\cloudflared\cloudflared.exe
  echo Unduh dari https://github.com/cloudflare/cloudflared/releases/latest
  pause
  exit /b 1
)

echo [1/3] Menyalakan backend di jendela baru...
start "CuPI Backend" cmd /k "cd backend && php artisan serve --host=127.0.0.1 --port=8000"

echo [2/3] Membangun dan menyalakan frontend di jendela baru...
cd frontend
set VITE_API_URL=/api
call npm run build
if errorlevel 1 (
  echo Build frontend gagal.
  pause
  exit /b 1
)
start "CuPI Frontend" cmd /k "npx vite preview --host 127.0.0.1"
cd ..

echo.
echo [3/3] Membuka CuPI ke internet...
echo Cari baris berisi https://....trycloudflare.com di bawah. Itulah alamat web CuPI.
echo Biarkan jendela ini tetap terbuka. Tutup jendela ini untuk membuat CuPI offline.
echo.
"%USERPROFILE%\cloudflared\cloudflared.exe" tunnel --no-autoupdate --url http://127.0.0.1:4173
