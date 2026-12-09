<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\BankAccount;
use App\Models\ExpenseCategory;
use App\Models\FeeType;
use App\Models\GradeLevel;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * CRUD sederhana untuk tabel referensi (satu halaman daftar + modal tambah/ubah).
 */
class ReferenceController extends Controller
{
    protected function types(): array
    {
        return [
            'tahun-ajaran' => [
                'model' => AcademicYear::class, 'title' => 'Tahun Ajaran', 'perm' => 'master', 'order' => ['start_date', 'desc'],
                'help' => 'Tandai satu tahun ajaran sebagai aktif. Tahun ajaran aktif dipakai sebagai bawaan saat membuat tagihan.',
                'fields' => [
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:20'], 'unique' => true, 'placeholder' => '2026-2027'],
                    'start_date' => ['label' => 'Mulai', 'type' => 'date', 'rules' => ['required', 'date']],
                    'end_date' => ['label' => 'Selesai', 'type' => 'date', 'rules' => ['required', 'date', 'after:start_date']],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => $m->invoices()->exists() ? 'Tahun ajaran sudah dipakai di tagihan.' : null,
            ],
            'kelas' => [
                'model' => GradeLevel::class, 'title' => 'Kelas', 'perm' => 'master', 'order' => ['sort_order', 'asc'],
                'help' => 'Urutan menentukan kelas tujuan saat kenaikan kelas (kelas berikutnya = urutan setelahnya).',
                'count' => ['students' => 'Siswa aktif'],
                'fields' => [
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'max:20'], 'unique' => true, 'placeholder' => 'G1'],
                    'name' => ['label' => 'Nama Kelas', 'type' => 'text', 'rules' => ['required', 'max:60'], 'placeholder' => 'Grade 1'],
                    'stage' => ['label' => 'Jenjang', 'type' => 'select', 'options' => ['Early Years' => 'Early Years', 'Primary' => 'Primary', 'Secondary' => 'Secondary', 'High School' => 'High School'], 'rules' => ['nullable', 'max:30']],
                    'sort_order' => ['label' => 'Urutan', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => $m->students()->exists() ? 'Masih ada siswa di kelas ini.' : null,
            ],
            'jenis-biaya' => [
                'model' => FeeType::class, 'title' => 'Jenis Biaya (Fee Type)', 'perm' => 'billing', 'order' => ['sort_order', 'asc'],
                'help' => 'Nominal bawaan akan terisi otomatis saat jenis biaya dipilih di tagihan (tetap bisa diubah).',
                'fields' => [
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:80'], 'unique' => true],
                    'code' => ['label' => 'Kode', 'type' => 'text', 'rules' => ['nullable', 'max:20']],
                    'default_amount' => ['label' => 'Nominal Bawaan', 'type' => 'money', 'rules' => ['nullable']],
                    'description' => ['label' => 'Keterangan', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
                    'sort_order' => ['label' => 'Urutan', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => \App\Models\InvoiceItem::where('fee_type_id', $m->id)->exists()
                    || \App\Models\PaymentLine::where('fee_type_id', $m->id)->exists()
                    ? 'Jenis biaya sudah dipakai. Nonaktifkan saja.' : null,
            ],
            'metode-bayar' => [
                'model' => PaymentMethod::class, 'title' => 'Metode Pembayaran', 'perm' => 'payments', 'order' => ['sort_order', 'asc'],
                'help' => 'Hubungkan metode transfer ke rekening bank agar pembayaran bisa dicocokkan dengan mutasi bank.',
                'fields' => [
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:80'], 'unique' => true],
                    'bank_account_id' => ['label' => 'Rekening Bank', 'type' => 'select', 'options' => fn () => BankAccount::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:bank_accounts,id']],
                    'sort_order' => ['label' => 'Urutan', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => \App\Models\Payment::where('payment_method_id', $m->id)->exists()
                    || \App\Models\Expense::where('payment_method_id', $m->id)->exists()
                    ? 'Metode sudah dipakai. Nonaktifkan saja.' : null,
            ],
            'rekening' => [
                'model' => BankAccount::class, 'title' => 'Rekening Bank / Kas', 'perm' => 'bank', 'order' => ['name', 'asc'],
                'help' => 'Saldo awal dipakai untuk menghitung saldo berjalan di menu Mutasi Bank.',
                'fields' => [
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:80'], 'placeholder' => 'BCA Operasional'],
                    'bank_name' => ['label' => 'Bank', 'type' => 'text', 'rules' => ['nullable', 'max:50']],
                    'account_number' => ['label' => 'No. Rekening', 'type' => 'text', 'rules' => ['nullable', 'max:50']],
                    'account_holder' => ['label' => 'Atas Nama', 'type' => 'text', 'rules' => ['nullable', 'max:255']],
                    'opening_balance' => ['label' => 'Saldo Awal', 'type' => 'money', 'rules' => ['nullable']],
                    'opening_date' => ['label' => 'Tgl Saldo Awal', 'type' => 'date', 'rules' => ['nullable', 'date']],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => $m->transactions()->exists() ? 'Rekening sudah memiliki mutasi.' : null,
            ],
            'kategori-pengeluaran' => [
                'model' => ExpenseCategory::class, 'title' => 'Kategori Pengeluaran', 'perm' => 'expenses', 'order' => ['name', 'asc'],
                'fields' => [
                    'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'max:80'], 'unique' => true],
                    'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
                ],
                'guard' => fn ($m) => $m->expenses()->exists() ? 'Kategori sudah dipakai. Nonaktifkan saja.' : null,
            ],
        ];
    }

    protected function config(string $type): array
    {
        $cfg = $this->types()[$type] ?? abort(404);
        foreach ($cfg['fields'] as $k => $f) {
            if (isset($f['options']) && is_callable($f['options'])) {
                $cfg['fields'][$k]['options'] = ($f['options'])();
            }
        }

        return $cfg;
    }

    public function index(string $type)
    {
        $cfg = $this->config($type);
        $query = $cfg['model']::query()->orderBy(...$cfg['order']);
        if (! empty($cfg['count'])) {
            $query->withCount(['students' => fn ($q) => $q->where('status', 'aktif')]);
        }

        return view('references.index', [
            'type' => $type,
            'cfg' => $cfg,
            'rows' => $query->get(),
            'canEdit' => Gate::allows($cfg['perm']),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $cfg = $this->config($type);
        Gate::authorize($cfg['perm']);
        $model = new $cfg['model'];
        $this->save($request, $cfg, $model);

        return back()->with('success', $cfg['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $cfg = $this->config($type);
        Gate::authorize($cfg['perm']);
        $model = $cfg['model']::findOrFail($id);
        $this->save($request, $cfg, $model);

        return back()->with('success', $cfg['title'].' berhasil diperbarui.');
    }

    public function destroy(string $type, int $id)
    {
        $cfg = $this->config($type);
        Gate::authorize($cfg['perm']);
        $model = $cfg['model']::findOrFail($id);
        if (isset($cfg['guard']) && ($msg = ($cfg['guard'])($model))) {
            return back()->with('error', 'Tidak dapat dihapus: '.$msg);
        }
        $model->delete();

        return back()->with('success', $cfg['title'].' berhasil dihapus.');
    }

    protected function save(Request $request, array $cfg, $model): void
    {
        $rules = [];
        $labels = [];
        foreach ($cfg['fields'] as $name => $f) {
            $labels[$name] = strtolower($f['label']);
            if (($f['type'] ?? '') === 'checkbox') {
                continue;
            }
            $r = $f['rules'] ?? ['nullable'];
            if (! empty($f['unique'])) {
                $r[] = Rule::unique($model->getTable(), $name)->ignore($model->getKey());
            }
            $rules[$name] = $r;
        }
        $data = $request->validate($rules, [], $labels);

        foreach ($cfg['fields'] as $name => $f) {
            $type = $f['type'] ?? 'text';
            if ($type === 'checkbox') {
                $data[$name] = $request->boolean($name);
            } elseif ($type === 'money') {
                $data[$name] = parse_money($data[$name] ?? 0);
            } elseif (($data[$name] ?? null) === '') {
                $data[$name] = null;
            }
        }

        $model->fill($data)->save();

        if ($model instanceof AcademicYear && $model->is_active) {
            AcademicYear::whereKeyNot($model->id)->update(['is_active' => false]);
        }
    }
}
