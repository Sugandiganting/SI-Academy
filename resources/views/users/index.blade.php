@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
<div class="d-flex align-items-center mb-3">
    <h1 class="page-title">Pengguna & Level Akses</h1>
    <button class="btn btn-sm btn-brand ms-auto" onclick="openUser(null)"><i class="bi bi-plus-lg"></i> Tambah Pengguna</button>
</div>
<div class="card mb-3"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Nama</th><th>Email</th><th>Level</th><th>Status</th><th>Login terakhir</th><th></th></tr></thead>
    <tbody>
    @foreach($users as $u)
        <tr>
            <td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->role_label }}</td>
            <td>{!! $u->is_active ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' !!}</td>
            <td>{{ $u->last_login_at ? tgl($u->last_login_at, 'd M Y H:i') : '-' }}</td>
            @php $uj = $u->only('id', 'name', 'email', 'role', 'is_active'); @endphp
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" onclick='openUser({{ Js::from($uj) }})'><i class="bi bi-pencil"></i></button></td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>

<div class="card"><div class="card-header">Hak akses tiap level</div><div class="table-responsive"><table class="table table-sm mb-0 small">
    <thead><tr><th>Akses</th>@foreach($roles as $label)<th class="text-center">{{ $label }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach($permissions as $perm => $desc)
        <tr><td>{{ $desc }}</td>
            @foreach(array_keys($roles->all()) as $role)
                @php $p = config("permissions.roles.$role.permissions"); @endphp
                <td class="text-center">{!! in_array('*', $p) || in_array($perm, $p) ? '<i class="bi bi-check-lg text-success"></i>' : '<span class="text-muted">-</span>' !!}</td>
            @endforeach</tr>
    @endforeach
    </tbody>
</table></div>
<div class="card-footer small text-muted bg-white">Level baru dapat ditambahkan di file <code>config/permissions.php</code>.</div></div>

<div class="modal fade" id="userModal" tabindex="-1"><div class="modal-dialog">
    <form method="post" id="userForm" class="modal-content">@csrf
        <input type="hidden" name="_method" id="userMethod" value="post">
        <div class="modal-header"><h5 class="modal-title">Pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
            <div class="col-12"><label class="form-label required">Nama</label><input name="name" id="u_name" class="form-control" required></div>
            <div class="col-12"><label class="form-label required">Email (untuk login)</label><input type="email" name="email" id="u_email" class="form-control" required></div>
            <div class="col-12"><label class="form-label required">Level</label><select name="role" id="u_role" class="form-select">
                @foreach($roles as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label" id="u_pw_label">Password</label><input type="password" name="password" id="u_password" class="form-control" autocomplete="new-password"></div>
            <div class="col-12 form-check form-switch ms-2" id="u_active_wrap"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="u_active"><label for="u_active" class="form-check-label">Aktif</label></div>
        </div>
        <div class="modal-footer"><button class="btn btn-brand">Simpan</button></div>
    </form>
</div></div>
@push('scripts')
<script>
function openUser(u) {
    const f = document.getElementById('userForm');
    f.action = u ? '{{ url('pengguna') }}/' + u.id : '{{ route('users.store') }}';
    document.getElementById('userMethod').value = u ? 'put' : 'post';
    document.getElementById('u_name').value = u?.name ?? '';
    document.getElementById('u_email').value = u?.email ?? '';
    document.getElementById('u_role').value = u?.role ?? 'finance';
    document.getElementById('u_password').value = '';
    document.getElementById('u_password').required = !u;
    document.getElementById('u_pw_label').textContent = u ? 'Password baru (kosongkan bila tidak diganti)' : 'Password (min. 8 karakter)';
    document.getElementById('u_active').checked = u ? !!u.is_active : true;
    document.getElementById('u_active_wrap').style.display = u ? '' : 'none';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
}
</script>
@endpush
@endsection
