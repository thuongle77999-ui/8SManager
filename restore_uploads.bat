@echo off
REM Restore script for Windows
echo ========================================
echo  RESTORE UPLOADS - ICOGroup Web8s
echo ========================================
echo.

REM Find the latest backup
echo Looking for latest backup...
for /f "delims=" %%i in ('dir /b /ad /o-d "..\web8s_uploads_backup_*" 2^>nul') do (
    set LATEST_BACKUP=%%i
    goto :found
)

:notfound
echo ERROR: No backup found!
echo Please run backup_uploads.bat before deploying.
pause
exit /b 1

:found
set BACKUP_DIR=..\%LATEST_BACKUP%
echo Found backup: %BACKUP_DIR%
echo.

choice /C YN /M "Restore from this backup"
if errorlevel 2 goto :cancel

echo.
echo Restoring uploads...
echo.

REM Restore storage/uploads
if exist "%BACKUP_DIR%\storage_uploads" (
    echo [1/2] Restoring storage/uploads...
    if not exist "storage\uploads" mkdir "storage\uploads"
    xcopy "%BACKUP_DIR%\storage_uploads\*" "storage\uploads\" /E /I /H /Y
    echo     Done!
) else (
    echo     Warning: No storage/uploads in backup
)

REM Restore uploads
if exist "%BACKUP_DIR%\uploads" (
    echo [2/2] Restoring uploads...
    if not exist "uploads" mkdir "uploads"
    xcopy "%BACKUP_DIR%\uploads\*" "uploads\" /E /I /H /Y
    echo     Done!
) else (
    echo     Warning: No uploads in backup
)

echo.
echo ========================================
echo  RESTORE COMPLETED!
echo ========================================
echo All uploads have been restored.
echo You can now check your website.
echo ========================================
pause
exit /b 0

:cancel
echo Cancelled by user.
pause
exit /b 0
