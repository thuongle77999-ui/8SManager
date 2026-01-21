@echo off
REM Backup script for Windows
echo ========================================
echo  BACKUP UPLOADS - ICOGroup Web8s
echo ========================================
echo.

REM Create backup directory with timestamp
set TIMESTAMP=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set TIMESTAMP=%TIMESTAMP: =0%
set BACKUP_DIR=..\web8s_uploads_backup_%TIMESTAMP%

echo Creating backup at: %BACKUP_DIR%
echo.

REM Create backup directory
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

REM Backup storage/uploads
if exist "storage\uploads" (
    echo [1/2] Backing up storage/uploads...
    xcopy "storage\uploads" "%BACKUP_DIR%\storage_uploads\" /E /I /H /Y
    echo     Done!
) else (
    echo     Warning: storage\uploads not found
)

REM Backup uploads
if exist "uploads" (
    echo [2/2] Backing up uploads...
    xcopy "uploads" "%BACKUP_DIR%\uploads\" /E /I /H /Y
    echo     Done!
) else (
    echo     Warning: uploads not found
)

echo.
echo ========================================
echo  BACKUP COMPLETED!
echo ========================================
echo Backup location: %BACKUP_DIR%
echo.
echo You can now safely deploy new code.
echo After deployment, run restore_uploads.bat
echo ========================================
pause
