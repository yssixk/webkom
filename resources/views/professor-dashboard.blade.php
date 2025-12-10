<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Dosen - ElSkripsi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">ElSkripsi</a>
            <div class="ms-auto">
                <span class="text-white me-3">{{ Auth::user()->name }} (Dosen)</span>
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

        <h2 class="mb-4">Permintaan Skripsi</h2>

        @php
            $theses = \App\Models\Thesis::where('professor_id', Auth::id())
                        ->with('student', 'submissions')
                        ->latest()
                        ->get();
        @endphp

        <div class="row">
            @forelse($theses as $thesis)
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">{{ $thesis->title }}</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Mahasiswa:</strong> {{ $thesis->student->name }}</p>
                            <p><strong>Email:</strong> {{ $thesis->student->email }}</p>
                            <p><strong>Dikirim:</strong> {{ $thesis->created_at->format('d M Y H:i') }}</p>
                            <p><strong>Status:</strong> 
                                @if($thesis->status == 'pending')
                                    <span class="badge bg-warning">Menunggu Persetujuan Judul</span>
                                @elseif($thesis->status == 'title_approved')
                                    <span class="badge bg-success">Judul Disetujui - Review Isi</span>
                                @elseif($thesis->status == 'under_revision')
                                    <span class="badge bg-info">Dalam Revisi (Komentar Dikirim)</span>
                                @elseif($thesis->status == 'completed')
                                    <span class="badge bg-success">Selesai</span>
                                @elseif($thesis->status == 'rejected')
                                    <span class="badge bg-danger">Ditolak</span>
                                @else
                                    <span class="badge bg-primary">{{ $thesis->status }}</span>
                                @endif
                            </p>

                            @if($thesis->submissions->count() > 0)
                                <a href="{{ asset($thesis->submissions->first()->file_path) }}" 
                                   class="btn btn-sm btn-info mb-2" 
                                   target="_blank">
                                    Lihat File Skripsi
                                </a>
                            @endif

                            <div class="mt-3">
                                @if($thesis->status == 'pending')
                                    <a href="{{ route('thesis.review', $thesis->id) }}" 
                                       class="btn btn-primary btn-sm">
                                        Review & Setujui Judul
                                    </a>
                                @elseif($thesis->status == 'title_approved')
                                    <a href="{{ route('thesis.review', $thesis->id) }}" 
                                       class="btn btn-warning btn-sm">
                                        Tambah Komentar Revisi
                                    </a>
                                @elseif($thesis->status == 'under_revision')
                                    <a href="{{ route('thesis.review', $thesis->id) }}" 
                                       class="btn btn-info btn-sm">
                                        Lihat Pengiriman
                                    </a>
                                @elseif($thesis->status == 'completed')
                                    <span class="badge bg-success">Selesai</span>
                                    <form action="{{ route('thesis.delete', $thesis->id) }}" method="POST" class="d-inline ms-2" onsubmit="return confirm('Apakah Anda yakin ingin menghapus skripsi ini? Semua data termasuk file, revisi, dan chat akan dihapus permanen.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                @else
                                    <a href="{{ route('thesis.review', $thesis->id) }}" 
                                       class="btn btn-secondary btn-sm">
                                        Lihat Detail
                                    </a>
                                    @if($thesis->status == 'rejected')
                                        <form action="{{ route('thesis.delete', $thesis->id) }}" method="POST" class="d-inline ms-2" onsubmit="return confirm('Apakah Anda yakin ingin menghapus skripsi ini? Semua data termasuk file, revisi, dan chat akan dihapus permanen.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-md-12">
                    <div class="alert alert-info">
                        Belum ada permintaan skripsi masuk.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
