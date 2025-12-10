<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Revisi Skripsi - ElSkripsi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('professor.dashboard') }}">ElSkripsi</a>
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
        <a href="{{ route('professor.dashboard') }}" class="btn btn-secondary mb-3">Kembali ke Dashboard</a>

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h3 class="mb-0">{{ $thesis->title }} - Tambah Revisi</h3>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p><strong>Mahasiswa:</strong> {{ $thesis->student->name }}</p>
                                <p><strong>Email:</strong> {{ $thesis->student->email }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Dikirim:</strong> {{ $thesis->created_at->format('d M Y H:i') }}</p>
                            </div>
                        </div>

                        <hr>

                        <!-- Display Current Submission -->
                        @if($thesis->submissions->count() > 0)
                            <div class="mb-4">
                                <h5>Pengiriman Saat Ini:</h5>
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <p class="mb-0">
                                            <strong>Versi {{ $thesis->submissions()->latest()->first()->version }}</strong> - 
                                            {{ $thesis->submissions()->latest()->first()->created_at->format('d M Y H:i') }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <a href="{{ asset($thesis->submissions()->latest()->first()->file_path) }}" 
                                   class="btn btn-info" 
                                   target="_blank">
                                    Buka File Skripsi (PDF/DOCX)
                                </a>
                            </div>
                        @endif

                        <hr>

                        <!-- Revision Comments Form -->
                        <h5 class="mb-3">Tambah Komentar Revisi & PDF Bertanda</h5>
                        <form action="{{ route('thesis.revise.submit', $thesis->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            
                            <div class="mb-3">
                                <label class="form-label"><strong>Komentar untuk Mahasiswa</strong></label>
                                <textarea name="comments" 
                                          class="form-control @error('comments') is-invalid @enderror" 
                                          rows="8" 
                                          placeholder="Masukkan komentar revisi detail, koreksi, saran, dll."
                                          required>{{ old('comments') }}</textarea>
                                @error('comments')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><strong>Upload PDF</strong></label>
                                <input type="file" 
                                       name="annotated_file" 
                                       class="form-control @error('annotated_file') is-invalid @enderror" 
                                       accept=".pdf"
                                       placeholder="Upload PDF bertanda dengan koreksi dan sorotan">
                                @error('annotated_file')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Upload PDF Maks 10MB.</small>
                            </div>



                            <button type="submit" class="btn btn-warning btn-lg">
                                Kirim Permintaan Revisi ke Mahasiswa
                            </button>
                            <a href="{{ route('professor.dashboard') }}" class="btn btn-secondary btn-lg">
                                Batal
                            </a>
                        </form>

                        @if($thesis->status == 'under_revision')
                            <hr>
                            <h5 class="mt-4">Cek Pengiriman Ulang Mahasiswa</h5>
                            <p class="text-muted">Jika mahasiswa telah mengirimkan ulang dan skripsi sudah dapat diterima, tandai sebagai selesai:</p>
                            
                            <form action="{{ route('thesis.complete', $thesis->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('Tandai skripsi ini sebagai selesai dan diterima penuh?')">
                                    Tandai sebagai Selesai
                                </button>
                            </form>
                        @endif

                        <hr>

                        <!-- Previous Revisions History -->
                        @if($thesis->submissions->count() > 0)
                            @php
                                $lastSubmission = $thesis->submissions()->latest()->first();
                            @endphp

                            @if($lastSubmission->revisions->count() > 0)
                                <h5 class="mt-4">Riwayat Revisi Sebelumnya:</h5>
                                @foreach($lastSubmission->revisions as $revision)
                                    <div class="alert alert-secondary">
                                        <small class="text-muted">{{ $revision->created_at->format('d M Y H:i') }}</small>
                                        <p class="mb-0 mt-2"><strong>{{ $revision->professor->name }}:</strong></p>
                                        <p class="mb-0 mt-2">{{ $revision->comments }}</p>
                                    </div>
                                @endforeach
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
