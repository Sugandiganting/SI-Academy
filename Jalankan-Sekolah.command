#!/bin/bash
# =====================================================================
#  Sistem Keuangan Trihita Alam Eco School
#  Klik dua kali file ini (di Finder) untuk menjalankan website.
#  - Pertama kali: memasang semua yang dibutuhkan & menyiapkan database
#  - Selanjutnya : cek pembaruan, backup data otomatis, lalu jalankan
#  Untuk berhenti: tekan Ctrl + C di jendela ini, atau tutup jendelanya.
# =====================================================================

cd "$(dirname "$0")" || exit 1
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"

HIJAU=$'\033[1;32m'; KUNING=$'\033[1;33m'; MERAH=$'\033[1;31m'; BIASA=$'\033[0m'
info()  { echo "${HIJAU}==>${BIASA} $*"; }
warn()  { echo "${KUNING}!!  $*${BIASA}"; }
gagal() {
    echo
    echo "${MERAH}GAGAL: $*${BIASA}"
    echo "Silakan foto/salin pesan di atas dan kirimkan ke tim IT."
    read -r -p "Tekan Enter untuk menutup jendela ini..." _
    exit 1
}
tanya() { # tanya "pertanyaan" → 0 bila jawab y
    local jawab
    read -r -p "$1 (y/n): " jawab
    [[ "$jawab" =~ ^[YyJj] ]]
}

clear
echo "${HIJAU}"
echo "  ==============================================="
echo "     Trihita Alam Eco School - Sistem Keuangan"
echo "  ==============================================="
echo "${BIASA}"

# ---------- 1. Pastikan PHP & Composer tersedia ----------
pasang_dengan_brew() {
    if ! command -v brew >/dev/null 2>&1; then
        warn "Homebrew (alat pemasang program untuk Mac) belum ada."
        tanya "Pasang Homebrew sekarang? Akan diminta password login Mac" || gagal "Homebrew dibutuhkan untuk memasang PHP."
        /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)" || gagal "Pemasangan Homebrew gagal."
        for b in /opt/homebrew/bin/brew /usr/local/bin/brew; do
            [ -x "$b" ] && eval "$("$b" shellenv)" && break
        done
        command -v brew >/dev/null 2>&1 || gagal "Homebrew terpasang tetapi tidak ditemukan. Tutup jendela ini lalu jalankan lagi."
    fi
    info "Memasang $* (sekali saja, beberapa menit)..."
    brew install "$@" || gagal "Gagal memasang $*."
}

if ! command -v php >/dev/null 2>&1; then
    warn "PHP belum terpasang."
    pasang_dengan_brew php composer
fi
if ! php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then
    warn "Versi PHP terlalu lama ($(php -r 'echo PHP_VERSION;')), dibutuhkan 8.3 atau lebih baru."
    if command -v brew >/dev/null 2>&1; then
        info "Memperbarui PHP..."
        brew install php && brew link --overwrite --force php
        hash -r
    fi
    php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || gagal "PHP 8.3+ dibutuhkan. Jalankan: brew install php"
fi
if ! command -v composer >/dev/null 2>&1; then
    warn "Composer belum terpasang."
    pasang_dengan_brew composer
fi

# ---------- 2. Ambil versi terbaru dari GitHub (bila ada internet) ----------
if [ -d .git ] && command -v git >/dev/null 2>&1; then
    info "Memeriksa pembaruan..."
    if GIT_TERMINAL_PROMPT=0 git -c http.lowSpeedLimit=1000 -c http.lowSpeedTime=15 pull --ff-only -q 2>/dev/null; then
        echo "    Versi sudah yang terbaru."
    else
        warn "Tidak bisa memeriksa pembaruan (offline / ada perubahan lokal). Lanjut dengan versi yang ada."
    fi
fi

# ---------- 3. Pasang komponen program ----------
if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/autoload.php ]; then
    info "Memasang komponen program (pertama kali bisa beberapa menit)..."
    composer install --no-interaction --no-progress || gagal "composer install gagal. Periksa koneksi internet."
    touch vendor/autoload.php
fi

# ---------- 4. Konfigurasi & database ----------
if [ ! -f .env ]; then
    info "Membuat file konfigurasi..."
    cp .env.example .env || gagal "Tidak bisa membuat file .env"
    php artisan key:generate --force --no-interaction || gagal "Gagal membuat kunci aplikasi."
fi

DB_CONN=$(grep -E '^DB_CONNECTION=' .env | tail -n1 | cut -d= -f2 | tr -d '"[:space:]')
if [ -z "$DB_CONN" ] || [ "$DB_CONN" = "sqlite" ]; then
    DB_FILE="database/database.sqlite"
    if [ -s "$DB_FILE" ]; then
        # Backup otomatis setiap kali dijalankan, simpan 30 terakhir
        mkdir -p database/backups
        cp "$DB_FILE" "database/backups/database-$(date +%Y%m%d-%H%M%S).sqlite" && \
            info "Backup data dibuat di folder database/backups"
        ls -1t database/backups/database-*.sqlite 2>/dev/null | tail -n +31 | while read -r f; do rm -f "$f"; done
    else
        info "Membuat database baru..."
        touch "$DB_FILE"
    fi
fi

info "Menyiapkan database..."
php artisan sekolah:setup --no-interaction || gagal "Gagal menyiapkan database."
php artisan optimize:clear >/dev/null 2>&1

# ---------- 5. Jalankan website ----------
PORT=8000
while php -r 'exit(@fsockopen("127.0.0.1", (int) $argv[1]) ? 0 : 1);' "$PORT"; do
    PORT=$((PORT + 1))
done
URL="http://127.0.0.1:$PORT"

buka_browser() {
    for _ in $(seq 1 40); do
        if php -r 'exit(@fsockopen("127.0.0.1", (int) $argv[1]) ? 0 : 1);' "$PORT"; then
            if command -v open >/dev/null 2>&1; then open "$URL"
            elif command -v xdg-open >/dev/null 2>&1; then xdg-open "$URL" >/dev/null 2>&1
            fi
            return
        fi
        sleep 0.5
    done
}
[ -z "$NO_BROWSER" ] && buka_browser &

echo
echo "${HIJAU}  Website berjalan di: $URL${BIASA}"
echo "  Login awal : admin@trihitaalam.sch.id / admin12345 (segera ganti)"
echo
echo "${KUNING}  JANGAN tutup jendela ini selama website dipakai.${BIASA}"
echo "  Untuk berhenti: tekan Ctrl + C atau tutup jendela ini."
echo
exec php artisan serve --host=127.0.0.1 --port="$PORT" --no-reload
