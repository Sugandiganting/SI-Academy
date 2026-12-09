@extends('layouts.app')
@section('title', 'Impor Siswa')
@section('content')
<h1 class="page-title mb-3">Impor Data Siswa dari Excel</h1>
<div class="card" style="max-width:820px"><div class="card-body">
    <ol class="small">
        <li>Unduh <a href="{{ route('students.import.template') }}">template Excel</a>, lalu isi satu baris per siswa.</li>
        <li>Kolom: {{ implode(', ', $headers) }}.</li>
        <li>Kode kelas yang dikenali: {{ $grades->pluck('code')->implode(', ') }}.</li>
        <li>Bila NIS sudah ada di sistem, data siswa tersebut akan diperbarui (bukan dibuat ganda). Bila NIS kosong, pencocokan memakai nama.</li>
        <li>Orang tua dengan nama & no. HP yang sama akan otomatis digabung (untuk saudara kandung).</li>
    </ol>
    <form method="post" action="{{ route('students.import.store') }}" enctype="multipart/form-data" class="d-flex gap-2">
        @csrf
        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
        <button class="btn btn-brand text-nowrap"><i class="bi bi-upload"></i> Impor</button>
    </form>
</div></div>
@endsection
