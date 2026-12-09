<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\BulkInvoiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Pencarian cepat (JSON) untuk kolom pilihan siswa / orang tua
    Route::get('/lookup/students', [LookupController::class, 'students'])->name('lookup.students');
    Route::get('/lookup/guardians', [LookupController::class, 'guardians'])->name('lookup.guardians');
    Route::get('/lookup/open-items', [LookupController::class, 'openItems'])->name('lookup.open-items');

    // ---------------- Data master ----------------
    Route::middleware('can:view')->group(function () {
        Route::get('/siswa', [StudentController::class, 'index'])->name('students.index');
        Route::get('/siswa/export', [StudentController::class, 'export'])->name('students.export');
        Route::get('/orang-tua', [GuardianController::class, 'index'])->name('guardians.index');
    });
    Route::middleware('can:master')->group(function () {
        Route::get('/siswa/tambah', [StudentController::class, 'create'])->name('students.create');
        Route::post('/siswa', [StudentController::class, 'store'])->name('students.store');
        Route::get('/siswa/{student}/ubah', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/siswa/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/siswa/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::get('/siswa/impor', [StudentController::class, 'importForm'])->name('students.import');
        Route::get('/siswa/impor/template', [StudentController::class, 'importTemplate'])->name('students.import.template');
        Route::post('/siswa/impor', [StudentController::class, 'import'])->name('students.import.store');

        Route::get('/orang-tua/tambah', [GuardianController::class, 'create'])->name('guardians.create');
        Route::post('/orang-tua', [GuardianController::class, 'store'])->name('guardians.store');
        Route::get('/orang-tua/{guardian}/ubah', [GuardianController::class, 'edit'])->name('guardians.edit');
        Route::put('/orang-tua/{guardian}', [GuardianController::class, 'update'])->name('guardians.update');
        Route::delete('/orang-tua/{guardian}', [GuardianController::class, 'destroy'])->name('guardians.destroy');
    });
    Route::middleware('can:view')->group(function () {
        Route::get('/siswa/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/orang-tua/{guardian}', [GuardianController::class, 'show'])->name('guardians.show');
    });

    // Tabel referensi: tahun ajaran, kelas, jenis biaya, metode bayar, rekening, kategori pengeluaran
    Route::get('/referensi/{type}', [ReferenceController::class, 'index'])->name('ref.index')->middleware('can:view');
    Route::post('/referensi/{type}', [ReferenceController::class, 'store'])->name('ref.store');
    Route::put('/referensi/{type}/{id}', [ReferenceController::class, 'update'])->name('ref.update');
    Route::delete('/referensi/{type}/{id}', [ReferenceController::class, 'destroy'])->name('ref.destroy');

    // ---------------- Tagihan ----------------
    Route::middleware('can:view')->group(function () {
        Route::get('/tagihan', [InvoiceController::class, 'index'])->name('invoices.index');
    });
    Route::middleware('can:billing')->group(function () {
        Route::get('/tagihan/buat', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/tagihan', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/tagihan/massal', [BulkInvoiceController::class, 'create'])->name('invoices.bulk');
        Route::post('/tagihan/massal', [BulkInvoiceController::class, 'store'])->name('invoices.bulk.store');
        Route::get('/tagihan/{invoice}/ubah', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/tagihan/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::post('/tagihan/{invoice}/batal', [InvoiceController::class, 'void'])->name('invoices.void');
    });
    Route::middleware('can:view')->group(function () {
        Route::get('/tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/tagihan/{invoice}/cetak', [InvoiceController::class, 'print'])->name('invoices.print');
    });

    // ---------------- Pembayaran ----------------
    Route::middleware('can:view')->group(function () {
        Route::get('/pembayaran', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/pembayaran/export', [PaymentController::class, 'export'])->name('payments.export');
    });
    Route::middleware('can:payments')->group(function () {
        Route::get('/pembayaran/baru', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/pembayaran', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('/pembayaran/{payment}/batal', [PaymentController::class, 'void'])->name('payments.void');
        Route::post('/pembayaran/{payment}/kirim', [PaymentController::class, 'sendReceipt'])->name('payments.send');
    });
    Route::middleware('can:view')->group(function () {
        Route::get('/pembayaran/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/pembayaran/{payment}/kwitansi', [PaymentController::class, 'receipt'])->name('payments.receipt');
    });

    // ---------------- Pengeluaran ----------------
    Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index')->middleware('can:view');
    Route::middleware('can:expenses')->group(function () {
        Route::get('/pengeluaran/tambah', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/pengeluaran/{expense}/ubah', [ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::post('/pengeluaran/{expense}/batal', [ExpenseController::class, 'void'])->name('expenses.void');
    });
    Route::get('/pengeluaran/{expense}/lampiran', [ExpenseController::class, 'attachment'])->name('expenses.attachment')->middleware('can:view');

    // ---------------- Mutasi bank ----------------
    Route::get('/mutasi-bank', [BankTransactionController::class, 'index'])->name('bank.index')->middleware('can:view');
    Route::middleware('can:bank')->group(function () {
        Route::post('/mutasi-bank', [BankTransactionController::class, 'store'])->name('bank.store');
        Route::get('/mutasi-bank/impor', [BankTransactionController::class, 'importForm'])->name('bank.import');
        Route::post('/mutasi-bank/impor/preview', [BankTransactionController::class, 'importPreview'])->name('bank.import.preview');
        Route::post('/mutasi-bank/impor/simpan', [BankTransactionController::class, 'importStore'])->name('bank.import.store');
        Route::get('/mutasi-bank/{transaction}/cocokkan', [BankTransactionController::class, 'match'])->name('bank.match');
        Route::post('/mutasi-bank/{transaction}/cocokkan', [BankTransactionController::class, 'saveMatch'])->name('bank.match.save');
        Route::post('/mutasi-bank/{transaction}/lepas', [BankTransactionController::class, 'unmatch'])->name('bank.unmatch');
        Route::post('/mutasi-bank/cocokkan-otomatis', [BankTransactionController::class, 'autoMatch'])->name('bank.automatch');
        Route::delete('/mutasi-bank/{transaction}', [BankTransactionController::class, 'destroy'])->name('bank.destroy');
    });

    // ---------------- Laporan ----------------
    Route::middleware('can:view')->prefix('laporan')->name('reports.')->group(function () {
        Route::get('/pemasukan', [ReportController::class, 'income'])->name('income');
        Route::get('/tunggakan', [ReportController::class, 'outstanding'])->name('outstanding');
        Route::get('/rekap-siswa', [ReportController::class, 'perStudent'])->name('per-student');
        Route::get('/pengeluaran', [ReportController::class, 'expenses'])->name('expenses');
        Route::get('/arus-kas', [ReportController::class, 'cashflow'])->name('cashflow');
        Route::get('/kartu-siswa/{student}', [ReportController::class, 'statement'])->name('statement');
    });

    // ---------------- Pengingat ----------------
    Route::get('/pengingat', [ReminderController::class, 'index'])->name('reminders.index')->middleware('can:view');
    Route::get('/pengingat/riwayat', [ReminderController::class, 'history'])->name('reminders.history')->middleware('can:view');
    Route::middleware('can:reminders')->group(function () {
        Route::post('/pengingat/email', [ReminderController::class, 'sendEmail'])->name('reminders.email');
        Route::post('/pengingat/whatsapp', [ReminderController::class, 'sendWhatsapp'])->name('reminders.whatsapp');
        Route::get('/pengingat/wa/{guardian}', [ReminderController::class, 'waLink'])->name('reminders.walink');
    });

    // ---------------- Kenaikan kelas ----------------
    Route::middleware('can:promotion')->group(function () {
        Route::get('/kenaikan-kelas', [PromotionController::class, 'index'])->name('promotion.index');
        Route::post('/kenaikan-kelas', [PromotionController::class, 'store'])->name('promotion.store');
    });

    // ---------------- Pengaturan ----------------
    Route::middleware('can:settings')->group(function () {
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/tes-email', [SettingController::class, 'testEmail'])->name('settings.test-email');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/log-aktivitas', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('/impor-data', [ImportController::class, 'index'])->name('import.index');
        Route::post('/impor-data', [ImportController::class, 'store'])->name('import.store');
        Route::get('/backup', [ImportController::class, 'backup'])->name('backup');
    });
});
