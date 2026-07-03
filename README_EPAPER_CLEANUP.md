# E-Paper Image Cleanup Automation

This document describes the automated cleanup process for old e-paper images in the Laravel application.

## Overview

A scheduled console command automatically removes e-paper images and large images that are older than **6 months**, while preserving images associated with recent records. This helps manage storage space efficiently without losing relevant historical data.

## How It Works

1. **Age Calculation**: The system calculates the age of each e-paper record based on its `datetime` field.
2. **Threshold**: Any record older than 6 months is marked for cleanup.
3. **File Deletion**:
   - Standard images in `public/storage/images/e-paper/`
   - Large images in `public/storage/images/e-paper-larg/`
4. **Preservation Logic**: If an image file is still referenced by a newer record (within the 6-month window), it is **not** deleted.
5. **Logging**: The command outputs a summary of deleted files and skipped records for monitoring.

## Command Details

- **Command Name**: `epaper:cleanup-old-images`
- **Location**: `app/Console/Commands/CleanupOldEpaperImages.php`
- **Schedule**: Runs daily at **02:00 AM** via the Laravel Task Scheduler.

## Setup Instructions

### 1. Verify the Command
Ensure the command file exists at `app/Console/Commands/CleanupOldEpaperImages.php`.

### 2. Configure the Scheduler
The command is already registered in `app/Console/Kernel.php` to run daily. No code changes are needed here unless you wish to change the time.

### 3. Set Up the System Cron Job
Laravel's scheduler requires a single cron entry on your server to trigger the schedule.

1. Open your crontab editor:
   ```bash
   crontab -e
   ```

2. Add the following line (replace `/path-to-your-project` with your actual project path):
   ```bash
   * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
   ```

3. Save and exit. The system will now execute the Laravel scheduler every minute, which in turn runs our cleanup command daily at 2 AM.

## Manual Execution & Testing

You can run the command manually to test it or force an immediate cleanup:

```bash
php artisan epaper:cleanup-old-images
```

**Output Example:**
```text
Starting e-paper image cleanup...
Found 150 records older than 6 months.
Deleted: 2023-01-15_issue.jpg
Deleted: 2023-01-15_issue_large.jpg
Kept: 2023-05-20_issue.jpg (Referenced by newer record)
...
Cleanup complete. 148 files deleted.
```

## Maintenance & Monitoring

- **Logs**: Check `storage/logs/laravel.log` if the command fails or behaves unexpectedly.
- **Storage Path**: Ensure the directories `public/storage/images/e-paper/` and `public/storage/images/e-paper-larg/` exist and have correct write permissions for the web server user.
- **Adjusting Retention**: To change the retention period (currently 6 months), modify the `$monthsToKeep` variable in `CleanupOldEpaperImages.php`.

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Command not running | Verify the system cron job is active (`crontab -l`) and the path is correct. |
| Permission denied | Ensure the `www-data` (or equivalent) user has write access to the storage directories. |
| No files deleted | Check if your e-paper records have valid `datetime` values older than 6 months. |

---
*Generated for Laravel E-Paper Application*
