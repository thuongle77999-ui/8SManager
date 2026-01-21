#!/bin/bash
# Backup script for Linux/Mac

echo "========================================"
echo " BACKUP UPLOADS - ICOGroup Web8s"
echo "========================================"
echo ""

# Create backup directory with timestamp
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="../web8s_uploads_backup_${TIMESTAMP}"

echo "Creating backup at: $BACKUP_DIR"
echo ""

# Create backup directory
mkdir -p "$BACKUP_DIR"

# Backup storage/uploads
if [ -d "storage/uploads" ]; then
    echo "[1/2] Backing up storage/uploads..."
    cp -r storage/uploads "$BACKUP_DIR/storage_uploads"
    echo "    ✓ Done!"
else
    echo "    ⚠ Warning: storage/uploads not found"
fi

# Backup uploads
if [ -d "uploads" ]; then
    echo "[2/2] Backing up uploads..."
    cp -r uploads "$BACKUP_DIR/uploads"
    echo "    ✓ Done!"
else
    echo "    ⚠ Warning: uploads not found"
fi

echo ""
echo "========================================"
echo " ✅ BACKUP COMPLETED!"
echo "========================================"
echo "Backup location: $BACKUP_DIR"
echo ""
echo "You can now safely deploy new code."
echo "After deployment, run ./restore_uploads.sh"
echo "========================================"
