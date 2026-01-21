#!/bin/bash
# Restore script for Linux/Mac

echo "========================================"
echo " RESTORE UPLOADS - ICOGroup Web8s"
echo "========================================"
echo ""

# Find the latest backup
echo "Looking for latest backup..."
LATEST_BACKUP=$(ls -dt ../web8s_uploads_backup_* 2>/dev/null | head -1)

if [ -z "$LATEST_BACKUP" ]; then
    echo "❌ ERROR: No backup found!"
    echo "Please run ./backup_uploads.sh before deploying."
    exit 1
fi

echo "Found backup: $LATEST_BACKUP"
echo ""
read -p "Restore from this backup? (y/n) " -n 1 -r
echo ""

if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    echo "Cancelled by user."
    exit 0
fi

echo ""
echo "Restoring uploads..."
echo ""

# Restore storage/uploads
if [ -d "$LATEST_BACKUP/storage_uploads" ]; then
    echo "[1/2] Restoring storage/uploads..."
    mkdir -p storage/uploads
    cp -r "$LATEST_BACKUP/storage_uploads/"* storage/uploads/
    echo "    ✓ Done!"
else
    echo "    ⚠ Warning: No storage/uploads in backup"
fi

# Restore uploads
if [ -d "$LATEST_BACKUP/uploads" ]; then
    echo "[2/2] Restoring uploads..."
    mkdir -p uploads
    cp -r "$LATEST_BACKUP/uploads/"* uploads/
    echo "    ✓ Done!"
else
    echo "    ⚠ Warning: No uploads in backup"
fi

# Set permissions (for web server access)
if [ "$(uname)" != "Darwin" ]; then  # Not macOS
    echo ""
    echo "Setting permissions..."
    chmod -R 755 storage/uploads 2>/dev/null
    chmod -R 755 uploads 2>/dev/null
fi

echo ""
echo "========================================"
echo " ✅ RESTORE COMPLETED!"
echo "========================================"
echo "All uploads have been restored."
echo "You can now check your website."
echo "========================================"
