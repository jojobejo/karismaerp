#!/bin/sh
# Jalankan setiap menit melalui cron; interval bisnis dan retry ditentukan state job.
set -eu
PO_TASK_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
PO_PHP_BINARY=${PHP_BINARY:-php}
cd "$PO_TASK_ROOT"
exec "$PO_PHP_BINARY" scripts/po_sync_worker.php
