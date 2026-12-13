
@echo off
REM ShareShelf setup for Windows
setlocal
cd /d "%~dp0"

REM Add Laragon PHP to PATH
set "PHP_DIR=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64"
if exist "%PHP_DIR%\php.exe" set "PATH=%PHP_DIR%;%PATH%"

REM Check PHP
where php >nul 2>nul || (
    echo [X] PHP not found. Check your Laragon installation.
    exit /b 1
)

REM Check Composer
where composer >nul 2>nul || (
    echo [X] Composer not found. Please install Composer.
    exit /b 1
)

REM Check PHP version
php -r "exit(version_compare(PHP_VERSION,'8.2.0','>=')?0:1);" || (
    echo [X] PHP 8.2 or newer is required.
    exit /b 1
)

REM Install Laravel framework if missing
if not exist vendor\autoload.php (
    echo.
    echo Downloading Laravel 12...

    if exist .laravel-skeleton rmdir /s /q .laravel-skeleton

    REM Fixed Composer version constraint
    call composer create-project laravel/laravel .laravel-skeleton "12.*" --prefer-dist --no-scripts --no-interaction
    if errorlevel 1 goto :fail

    REM Move vendor folder
    move .laravel-skeleton\vendor vendor >nul
    if errorlevel 1 goto :fail

    REM Copy Laravel framework files without overwriting ShareShelf files
    robocopy .laravel-skeleton . /E /XC /XN /XO /NFL /NDL /NJH /NJS /NP >nul
    if errorlevel 8 goto :fail

    REM Remove temporary Laravel folder
    rmdir /s /q .laravel-skeleton

    REM Generate autoload files
    call composer dump-autoload --no-interaction
    if errorlevel 1 goto :fail
)

REM Create environment file if missing
set "FRESH=0"

if not exist .env (
    copy .env.example .env >nul
    if errorlevel 1 goto :fail
    set "FRESH=1"
)

REM Generate application key
php artisan key:generate --force
if errorlevel 1 goto :fail

REM Create SQLite database if required
findstr /b /c:"DB_CONNECTION=sqlite" .env >nul && (
    if not exist database mkdir database
    if not exist database\database.sqlite type nul > database\database.sqlite
)

REM Run migrations and seed demo data
if "%FRESH%"=="1" (
    echo.
    echo Creating database and demo data...
    php artisan migrate:fresh --seed --force
    if errorlevel 1 goto :fail
) else (
    echo.
    echo Updating database...
    php artisan migrate --force
    if errorlevel 1 goto :fail
)

REM Link uploaded files
php artisan storage:link
if errorlevel 1 echo [!] Storage link could not be created. Check manually.

echo.
echo ========================================
echo       ShareShelf Setup Completed!
echo ========================================
echo.
echo Start your website using:
echo php artisan serve
echo.
echo Open: http://localhost:8000
echo.
echo Demo login:
echo Admin: admin@shareshelf.test
echo Member: maryam@shareshelf.test
echo Password: password
echo.
echo Run tests using: php artisan test
echo.
exit /b 0

:fail
echo.
echo [X] Setup stopped because of the error above.
exit /b 1
