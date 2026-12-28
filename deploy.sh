#!/bin/bash
set -Eeuo pipefail
umask 077

# MyWealthy: routine auto deployment for cPanel without SSH.
# auto     = prepare, dry-run, finalize if no ending-balance change is reported
# prepare  = prepare vendor, deploy code, migrate, IAM, rollback-only dry-run
# finalize = approved recalculation, consistency checks, reopen application
# Neither phase creates or restores a database backup. Export it separately.

BASE="/home/mywealth1"
SRC="$BASE/repositories/MyWealthy"
DEST="$BASE/MyWealthy.biz.id"
WEBROOT="$BASE/public_html"
PHP="/opt/alt/php85/usr/bin/php"
COMPOSER="$BASE/tools/composer.phar"
ADMIN_FILE="$BASE/mywealthy-admin-email.txt"
STATE="$BASE/.mywealthy-deploy"
ACTIVE="$STATE/active"
LOCK="$STATE/lock"
RELEASE="$ACTIVE/release"
PREVIOUS="$ACTIVE/previous"
MODE="${1:-prepare}"
STAGE="Initialization"
CREATED_ACTIVE=0
KEEP_ACTIVE=0
LOCK_ACQUIRED=0
REVIEW_REQUIRED=0

fail() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

cleanup() {
    local result=$?
    trap - EXIT
    if [ "$REVIEW_REQUIRED" -eq 1 ]; then
        echo "=== DEPLOYMENT PAUSED - APPROVAL REQUIRED ==="
        echo "Application remains in maintenance mode. Read the dry-run result; do not repeat auto."
        echo "After verification, run finalize only (explicit approval)."
    elif [ "$result" -ne 0 ]; then
        echo "=== DEPLOYMENT FAILED ==="
        echo "Stage: $STAGE; exit: $result"
        if [ "$CREATED_ACTIVE" -eq 1 ] && [ "$KEEP_ACTIVE" -eq 0 ]; then
            rm -rf -- "$ACTIVE" || true
            echo "Preflight failed before maintenance/source/database changes."
        elif [ -d "$ACTIVE" ]; then
            echo "Deployment state retained: $ACTIVE"
            echo "Do not run artisan up, delete the state, or repeat prepare blindly."
            echo "Inspect the log and migration status; database rollback is manual."
        fi
    fi
    if [ "$LOCK_ACQUIRED" -eq 1 ]; then rmdir "$LOCK" 2>/dev/null || true; fi
    exit "$result"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

case "$MODE" in auto|prepare|finalize) ;; *) fail "Usage: deploy.sh auto|prepare|finalize" ;; esac
[ -x "$PHP" ] || fail "PHP 8.5 CLI unavailable: $PHP"
[ -d "$DEST" ] && [ -f "$DEST/.env" ] || fail "Production/.env not found."
[ -f "$DEST/vendor/autoload.php" ] || fail "Production vendor not found."
[ -d "$WEBROOT" ] && [ -f "$WEBROOT/index.php" ] || fail "Expected web document root/index.php missing."
mkdir -p "$STATE"
chmod 700 "$STATE"
mkdir "$LOCK" 2>/dev/null || fail "Deployment locked. If stale, confirm no task is running before removing lock."
LOCK_ACQUIRED=1

write_status() {
    printf '%s\n' "$1" > "$ACTIVE/status.tmp"
    mv -f "$ACTIVE/status.tmp" "$ACTIVE/status"
}

# Read-only validation of actual database target; compare before/after code swap.
# Hash only, never print database credentials or administrator email.
db_fingerprint() (
    cd "$DEST"
    "$PHP" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $db = Illuminate\Support\Facades\DB::connection();
        $driver = $db->getDriverName();
        if (!in_array($driver, ["mysql", "mariadb"], true)) {
            fwrite(STDERR, "Unexpected database driver.\n"); exit(1);
        }
        if ($db->getTablePrefix() !== "") {
            fwrite(STDERR, "Non-empty database table prefix; manual review required.\n"); exit(1);
        }
        if (config("app.maintenance.driver", "file") !== "file") {
            fwrite(STDERR, "Only file-based maintenance mode supported by this script.\n"); exit(1);
        }
        $database = $db->selectOne("SELECT DATABASE() AS db_name")->db_name ?? "";
        if ($database === "" || !Illuminate\Support\Facades\Schema::hasTable("users")) {
            fwrite(STDERR, "Expected production database/users unavailable.\n"); exit(1);
        }
        $cfg = $db->getConfig();
        $identity = [$driver, $cfg["host"] ?? "", $cfg["port"] ?? "", $cfg["unix_socket"] ?? "", $database, $cfg["username"] ?? ""];
        if (file_put_contents($argv[1], hash("sha256", json_encode($identity)).PHP_EOL) === false) exit(1);
        echo "Database connection OK\n";
    ' "$1"
)

check_same_db() {
    db_fingerprint "$ACTIVE/db.current"
    cmp -s "$ACTIVE/db.before" "$ACTIVE/db.current" || fail "Database target changed; restore correct production config before continuing."
}

assert_maintenance() (
    cd "$DEST"
    "$PHP" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if (!$app->isDownForMaintenance()) {
            fwrite(STDERR, "Application is not in maintenance mode.\n"); exit(1);
        }
        echo "Maintenance mode confirmed\n";
    '
)

# If requested, check the existing administrator email before migrations.
# Without a file, require an already active IAM administrator.
check_admin() (
    cd "$DEST"
    "$PHP" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $schema = Illuminate\Support\Facades\Schema::class;
        $db = Illuminate\Support\Facades\DB::class;
        if ($argv[1] !== "") {
            $email = trim(file_get_contents($argv[1]));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $db::table("users")->where("email", $email)->count() !== 1) {
                fwrite(STDERR, "Administrator email invalid or user not unique/found.\n"); exit(1);
            }
        } else {
            if (!$schema::hasTable("iam_groups") || !$schema::hasTable("iam_members") || !$schema::hasColumn("users", "is_active")) {
                fwrite(STDERR, "First IAM setup requires mywealthy-admin-email.txt.\n"); exit(1);
            }
            if (!$db::table("iam_members as m")->join("iam_groups as g", "g.id", "=", "m.group_id")->join("users as u", "u.id", "=", "m.user_id")->where("g.administrator", true)->where("g.active", true)->where("u.is_active", true)->exists()) {
                fwrite(STDERR, "No active IAM administrator.\n"); exit(1);
            }
        }
        echo "Administrator validation OK\n";
    ' "${1:-}"
)

# Keep original paths in a private directory; exact replacement of Git-owned
# code avoids retaining deleted controllers and obsolete migrations in production.
# This is NOT an automatic DB rollback.
swap_path() {
    local rel="$1" srcpath="$RELEASE/$1" dstpath="$DEST/$1" oldpath="$PREVIOUS/$1"
    [ -e "$srcpath" ] || fail "Missing staged path: $rel"
    mkdir -p "$(dirname "$dstpath")" "$(dirname "$oldpath")"
    if [ -e "$dstpath" ] || [ -L "$dstpath" ]; then
        mv "$dstpath" "$oldpath"
    fi
    if ! mv "$srcpath" "$dstpath"; then
        if [ -e "$oldpath" ] || [ -L "$oldpath" ]; then mv "$oldpath" "$dstpath" || true; fi
        fail "Unable to place $rel; inspect previous and production directories."
    fi
    echo "Deployed: $rel"
}

# Publish ONLY the staged Vite build to the separate document root. Never copy .env, vendor, storage, index.php or .htaccess into public_html.
swap_web_build() {
    local old="$PREVIOUS/public_html/build" new="$ACTIVE/web-build.next"
    [ -f "$new/manifest.json" ] || fail "Staged web build missing."
    mkdir -p "$(dirname "$old")"
    if [ -e "$WEBROOT/build" ] || [ -L "$WEBROOT/build" ]; then
        mv "$WEBROOT/build" "$old"
    fi
    if ! mv "$new" "$WEBROOT/build"; then
        if [ -e "$old" ] || [ -L "$old" ]; then mv "$old" "$WEBROOT/build" || true; fi
        fail "Unable to publish Vite web build."
    fi
    echo "Deployed: public_html/build"
}

verify_web_build() {
    cmp -s "$DEST/public/build/manifest.json" "$WEBROOT/build/manifest.json" || fail "Laravel and web manifest differ or are missing."
    "$PHP" -r '
        $app=$argv[1]; $web=$argv[2];
        $manifest=json_decode(file_get_contents($app."/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
        foreach ($manifest as $entry) {
            foreach (array_merge(isset($entry["file"]) ? [$entry["file"]] : [], $entry["css"] ?? [], $entry["assets"] ?? []) as $asset) {
                $a=$app."/".$asset; $b=$web."/".$asset;
                if (!is_file($a) || !is_file($b) || !is_readable($b) || hash_file("sha256",$a)!==hash_file("sha256",$b)) {
                    fwrite(STDERR,"Web build mismatch: ".$asset.PHP_EOL); exit(1);
                }
            }
        }
        echo "Laravel and public_html Vite assets match".PHP_EOL;
    ' "$DEST/public/build" "$WEBROOT/build"
}

# Avoid optimize:clear/cache:clear, which can flush shared/default app data and locks.
clear_generated_cache() {
    cd "$DEST"
    rm -f bootstrap/cache/config.php bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/events.php bootstrap/cache/routes-*.php
    "$PHP" artisan package:discover --no-interaction
    "$PHP" artisan config:clear --no-interaction
    "$PHP" artisan route:clear --no-interaction
    "$PHP" artisan view:clear --no-interaction
    "$PHP" artisan event:clear --no-interaction
}

# dry-run is transactional in the current repo; require transactional MySQL tables.
check_ledger_engines() (
    cd "$DEST"
    "$PHP" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $rows = Illuminate\Support\Facades\DB::select("SELECT TABLE_NAME AS table_name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?, ?, ?)", ["opening_balances", "bank_tran", "bank_balance"]);
        if (count($rows) !== 3) { fwrite(STDERR, "Ledger tables missing.\n"); exit(1); }
        foreach ($rows as $row) if (strcasecmp((string)$row->engine, "InnoDB") !== 0) { fwrite(STDERR, "Non-InnoDB ledger table: ".$row->table_name."\n"); exit(1); }
        echo "Ledger tables use InnoDB\n";
    '
)

# Verify internal consistency only. Not an independent audit of source transactions.
verify_ledger() (
    cd "$DEST"
    "$PHP" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $db = Illuminate\Support\Facades\DB::class;
        $row = $db::selectOne("SELECT COUNT(*) AS mismatches FROM opening_balances ob LEFT JOIN (SELECT opening_balance_id, SUM(nominal) AS total FROM bank_tran GROUP BY opening_balance_id) j ON j.opening_balance_id=ob.id WHERE j.total IS NULL OR ob.current_amount IS NULL OR ABS(ob.current_amount-j.total)>=0.005");
        $monthly = $db::selectOne("SELECT COUNT(*) AS mismatches FROM (SELECT ob.current_amount, (SELECT b.closing_amount FROM bank_balance b WHERE b.opening_balance_id=ob.id ORDER BY b.year DESC, b.month DESC LIMIT 1) AS closing_amount FROM opening_balances ob) x WHERE x.closing_amount IS NULL OR x.current_amount IS NULL OR ABS(x.current_amount-x.closing_amount)>=0.005");
        echo "Accounts: ".$db::table("opening_balances")->count().PHP_EOL;
        echo "Journal rows: ".$db::table("bank_tran")->count().PHP_EOL;
        echo "Monthly balance rows: ".$db::table("bank_balance")->count().PHP_EOL;
        echo "Journal balance mismatches: ".$row->mismatches.PHP_EOL;
        echo "Monthly closing mismatches: ".$monthly->mismatches.PHP_EOL;
        if ((int)$row->mismatches || (int)$monthly->mismatches) exit(1);
    '
)

echo "=== MYWEALTHY DEPLOYMENT: $MODE ==="
date
"$PHP" -v

if [ "$MODE" = "prepare" ] || [ "$MODE" = "auto" ]; then
    STAGE="Source validation"
    [ ! -e "$ACTIVE" ] || fail "An unfinished deployment exists. Review its state; do not repeat prepare."
    [ -f "$COMPOSER" ] || fail "Composer PHAR not found."
    [ -d "$SRC" ] || fail "Repository missing."
    [ ! -e "$DEST/public/hot" ] || fail "Production public/hot exists; remove only after review (Vite dev marker)."

    # Exact Git-controlled code paths. Never copy .env, storage, uploads,
    # public/index.php or production .htaccess. Never copy database files/CSV.
    paths=(app config resources routes database/migrations database/factories database/seeders public/build bootstrap/app.php bootstrap/providers.php artisan composer.json composer.lock)
    for rel in "${paths[@]}"; do
        [ -e "$SRC/$rel" ] || fail "Source path missing: $rel"
    done
    [ -f "$SRC/database/seeders/IamSeeder.php" ] || fail "IamSeeder not found."
    [ -f "$SRC/public/build/manifest.json" ] || fail "Vite manifest missing. Build frontend locally and commit assets."

    mkdir "$ACTIVE"
    CREATED_ACTIVE=1
    mkdir -p "$RELEASE" "$PREVIOUS"
    write_status preflight
    for rel in "${paths[@]}"; do
        mkdir -p "$(dirname "$RELEASE/$rel")"
        cp -a "$SRC/$rel" "$RELEASE/$rel"
    done

    # Check referenced Vite assets before touching production.
    "$PHP" -r '
        $base=$argv[1]; $manifest=json_decode(file_get_contents($base."/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($manifest) || !$manifest) exit(1);
        foreach ($manifest as $entry) {
            foreach (array_merge(isset($entry["file"]) ? [$entry["file"]] : [], $entry["css"] ?? [], $entry["assets"] ?? []) as $asset) {
                if (!is_file($base."/".$asset)) { fwrite(STDERR, "Missing built asset: ".$asset."\n"); exit(1); }
            }
        }
        echo "Vite manifest assets OK\n";
    ' "$RELEASE/public/build"

    # Prepare the second copy while the site is still live. cp -a keeps Git asset modes.
    STAGE="Web asset staging"
    cp -a "$RELEASE/public/build" "$ACTIVE/web-build.next"

    STAGE="Production and IAM preflight"
    db_fingerprint "$ACTIVE/db.before"
    if [ -f "$ADMIN_FILE" ]; then
        cp -- "$ADMIN_FILE" "$ACTIVE/admin-email"
        chmod 600 "$ACTIVE/admin-email"
        check_admin "$ACTIVE/admin-email"
    else
        check_admin ""
    fi

    STAGE="Composer staging"
    (
        # Vendor must retain normal read permissions for the hosting PHP handler.
        umask 022
        cd "$RELEASE"
        "$PHP" "$COMPOSER" --no-plugins --no-scripts install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
        "$PHP" "$COMPOSER" --no-plugins --no-scripts check-platform-reqs --no-dev
        "$PHP" -r 'require "vendor/autoload.php"; echo "Vendor autoload OK\n";'
    )
    [ -f "$RELEASE/vendor/autoload.php" ] || fail "Prepared vendor missing."

    # Ensure backups are private. This directory preserves previous code/vendor,
    # not a SQL dump. The operator must already have a current database export.
    STAGE="Maintenance mode"
    KEEP_ACTIVE=1
    write_status deploying
    cd "$DEST"
    "$PHP" artisan down --retry=60 --no-interaction
    assert_maintenance

    STAGE="Source and vendor swap"
    for rel in "${paths[@]}" vendor; do swap_path "$rel"; done
    mkdir -p "$DEST/bootstrap/cache"

    STAGE="Web frontend deployment"
    swap_web_build
    verify_web_build

    STAGE="Generated Laravel cache and database identity"
    clear_generated_cache
    check_same_db
    assert_maintenance
    "$PHP" artisan --version

    STAGE="Migration"
    "$PHP" artisan migrate --force --no-interaction
    "$PHP" artisan migrate:status --no-interaction

    STAGE="IAM setup"
    "$PHP" artisan db:seed --class=IamSeeder --force --no-interaction
    if [ -f "$ACTIVE/admin-email" ]; then
        ADMIN_EMAIL=$("$PHP" -r 'echo trim(file_get_contents($argv[1]));' "$ACTIVE/admin-email")
        "$PHP" artisan iam:admin "$ADMIN_EMAIL" --no-interaction
        unset ADMIN_EMAIL
    fi
    check_admin ""

    STAGE="Bank dry-run"
    check_ledger_engines
    "$PHP" artisan bank:rebuild --dry-run --no-interaction --no-ansi | tee "$ACTIVE/bank-dry-run.log"
    assert_maintenance
    write_status ready
    echo "Migrations and IAM applied; simulated rebuild rolled back."
    if [ "$MODE" = "prepare" ]; then
        echo "=== PREPARE SUCCESS - AWAITING REBUILD APPROVAL ==="
        echo "Application remains in maintenance mode. Review log before finalize."
        date
        exit 0
    fi

    # Fail closed if output changes, is ambiguous, or reports any changed balance.
    if ! grep -Eq "^Simulasi: [0-9]+ akun bank diperiksa; 0 saldo akhir berubah\.[[:space:]]*$" "$ACTIVE/bank-dry-run.log" || [ "$(grep -c "^Simulasi:" "$ACTIVE/bank-dry-run.log" || true)" -ne 1 ]; then
        REVIEW_REQUIRED=1
        exit 20
    fi
    echo "Dry-run reported no ending-balance changes; continuing with automatic rebuild."
fi

# FINALIZE: Explicit approval or auto mode with a passed dry-run gate.
KEEP_ACTIVE=1
STAGE="Rebuild approval/state validation"
[ -f "$ACTIVE/status" ] || fail "No prepared deployment found."
STATUS=$(cat "$ACTIVE/status")
case "$STATUS" in ready|rebuilt) ;; *) fail "Deployment not ready: $STATUS. Inspect prepare log first." ;; esac
[ -f "$ACTIVE/db.before" ] || fail "Database fingerprint missing."
cd "$DEST"
check_same_db
assert_maintenance
check_admin ""
check_ledger_engines

if [ "$STATUS" = "ready" ]; then
    STAGE="Approved bank rebuild"
    "$PHP" artisan bank:rebuild --no-interaction
    write_status rebuilt
fi

STAGE="Final verification"
verify_ledger
verify_web_build
"$PHP" artisan migrate:status --no-interaction
clear_generated_cache
assert_maintenance

STAGE="Application activation"
"$PHP" artisan up --no-interaction
write_status done
# One-shot admin file is removed only after success and only if unchanged.
if [ -f "$ACTIVE/admin-email" ] && [ -f "$ADMIN_FILE" ] && cmp -s "$ACTIVE/admin-email" "$ADMIN_FILE"; then
    rm -f -- "$ADMIN_FILE"
fi
rm -f -- "$ACTIVE/admin-email"
ARCHIVE="$STATE/completed-$(date +%Y%m%d-%H%M%S)-$$"
if mv "$ACTIVE" "$ARCHIVE"; then
    echo "Previous code/vendor archive: $ARCHIVE/previous"
else
    echo "WARNING: App online, but failed to archive state. Inspect $ACTIVE before next prepare."
fi

echo "=== DEPLOYMENT SUCCESS ==="
date
