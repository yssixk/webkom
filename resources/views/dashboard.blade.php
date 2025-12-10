<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Mahasiswa - ElSkripsi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">ElSkripsi</a>
            <div class="ms-auto">
                <span class="text-white me-3">{{ Auth::user()->name }} (Mahasiswa)</span>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            <div class="col-md-12 mb-4">
                <h2>Kirim Skripsi Baru</h2>
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('thesis.submit') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            
                            <div class="mb-3">
                                <label class="form-label">Judul Skripsi</label>
                                <input type="text" name="title" class="form-control" placeholder="Masukkan judul skripsi Anda" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Pilih Dosen</label>
                                <select name="professor_id" class="form-select" required>
                                    <option value="">Pilih Dosen...</option>
                                    @foreach(\App\Models\User::where('role', 2)->get() as $prof)
                                        <option value="{{ $prof->id }}">{{ $prof->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Unggah File Skripsi (PDF)</label>
                                <input type="file" name="thesis_file" class="form-control" accept=".pdf,.docx" required>
                                <small class="text-muted">Format yang diterima: PDF, DOCX (Maks 10MB)</small>
                            </div>

                            <button type="submit" class="btn btn-primary">Kirim Skripsi</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <h2>Pengiriman Saya</h2>
                <div class="card">
                    <div class="card-body">
                        @php
                            $theses = \App\Models\Thesis::where('student_id', Auth::id())->with('professor')->latest()->get();
                        @endphp

                        @if($theses->count() > 0)
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Dosen</th>
                                        <th>Status</th>
                                        <th>Dikirim</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($theses as $thesis)
                                        <tr>
                                            <td>{{ $thesis->title }}</td>
                                            <td>{{ $thesis->professor->name }}</td>
                                            <td>
                                                @if($thesis->status == 'pending')
                                                    <span class="badge bg-warning">Menunggu Review</span>
                                                @elseif($thesis->status == 'title_approved')
                                                    <span class="badge bg-success">Judul Disetujui</span>
                                                @elseif($thesis->status == 'accepted')
                                                    <span class="badge bg-success">Diterima</span>
                                                @elseif($thesis->status == 'rejected')
                                                    <span class="badge bg-danger">Ditolak</span>
                                                @elseif($thesis->status == 'under_revision')
                                                    <span class="badge bg-info">Sedang Revisi</span>
                                                @else
                                                    <span class="badge bg-success">Selesai</span>
                                                @endif
                                            </td>
                                            <td>{{ $thesis->created_at->format('d M Y') }}</td>
                                            <td>
                                                <a href="{{ route('thesis.view', $thesis->id) }}" class="btn btn-sm btn-info">Lihat</a>
                                                <form action="{{ route('thesis.delete', $thesis->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus skripsi ini? Semua data termasuk file, revisi, dan chat akan dihapus permanen.');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted">Belum ada skripsi yang Anda kirim.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
