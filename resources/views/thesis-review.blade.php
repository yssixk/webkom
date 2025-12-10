<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review Skripsi - ElSkripsi</title>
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
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <a href="{{ route('professor.dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
                    @if(in_array($thesis->status, ['completed', 'rejected']))
                        <form action="{{ route('thesis.delete', $thesis->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus skripsi ini? Semua data termasuk file, revisi, dan chat akan dihapus permanen.');">
                            @csrf
                            <button type="submit" class="btn btn-danger">Hapus Skripsi</button>
                        </form>
                    @endif
                </div>
                
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h3 class="mb-0">{{ $thesis->title }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Mahasiswa:</strong> {{ $thesis->student->name }}</p>
                                <p><strong>Email:</strong> {{ $thesis->student->email }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Dikirim:</strong> {{ $thesis->created_at->format('d M Y H:i') }}</p>
                                <p><strong>Status Saat Ini:</strong> 
                                    @if($thesis->status == 'pending')
                                        <span class="badge bg-warning">Menunggu Persetujuan Judul</span>
                                    @elseif($thesis->status == 'title_approved')
                                        <span class="badge bg-success">Judul Disetujui - Review Isi</span>
                                    @elseif($thesis->status == 'accepted')
                                        <span class="badge bg-success">Diterima</span>
                                    @elseif($thesis->status == 'under_revision')
                                        <span class="badge bg-info">Dalam Revisi</span>
                                    @elseif($thesis->status == 'completed')
                                        <span class="badge bg-success">Selesai</span>
                                    @elseif($thesis->status == 'rejected')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <hr>

                        @if($thesis->submissions->count() > 0)
                            <div class="mb-4">
                                <h5>File Skripsi:</h5>
                                <a href="{{ asset($thesis->submissions->first()->file_path) }}" 
                                   class="btn btn-info" 
                                   target="_blank">
                                    Buka File
                                </a>
                            </div>
                        @endif

                        @if($thesis->status == 'pending')
                            <hr>
                            <h5>Langkah 1: Setujui Judul Skripsi</h5>
                            <p class="text-muted">Pertama, review dan setujui judul skripsi. Setelah persetujuan, Anda dapat meninjau konten dan menambahkan komentar revisi.</p>
                            
                            <form action="{{ route('thesis.approve-title', $thesis->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-lg me-2">
                                    Setujui Judul
                                </button>
                            </form>

                            <form action="{{ route('thesis.reject', $thesis->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-lg" onclick="return confirm('Apakah Anda yakin ingin menolak skripsi ini?')">
                                    Tolak Skripsi
                                </button>
                            </form>

                        @elseif($thesis->status == 'title_approved')
                            <div class="alert alert-success">
                                Judul Disetujui! Sekarang review PDF dan tambahkan komentar revisi.
                            </div>
                            <hr>
                            <h5>Langkah 2: Review Konten & Tambah Komentar Revisi</h5>
                            <p class="text-muted">Pergi ke bagian <strong>Revisi</strong> untuk menambahkan komentar tentang apa yang perlu diperbaiki.</p>
                            <a href="{{ route('thesis.revise', $thesis->id) }}" class="btn btn-warning btn-lg">
                                Tambah Komentar Revisi
                            </a>

                        @elseif($thesis->status == 'under_revision')
                            <div class="alert alert-info">
                                Mahasiswa telah mengirimkan revisi. Review versi terbaru dan pilih aksi berikutnya.
                            </div>
                            <hr>
                            <h5>File Revisi Terbaru:</h5>
                            <p class="text-muted">Versi terbaru dari mahasiswa</p>
                            @if($thesis->submissions->count() > 0)
                                <a href="{{ asset($thesis->submissions()->latest()->first()->file_path) }}" 
                                   class="btn btn-info mb-4" 
                                   target="_blank">
                                    Buka File Revisi Terbaru
                                </a>
                            @endif

                            <hr>
                            <h5>Pilih:</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>Revisi Ulang</h6>
                                            <a href="{{ route('thesis.revise', $thesis->id) }}" class="btn btn-warning btn-sm w-100">
                                                Revisi Ulang
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>Terima Skripsi</h6>
                                            <form action="{{ route('thesis.complete', $thesis->id) }}" method="POST" class="d-inline w-100">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100" onclick="return confirm('Terima skripsi ini sebagai selesai?')">
                                                    Terima Skripsi
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        @elseif($thesis->status == 'completed')
                            <div class="alert alert-success">
                                Skripsi Selesai dan Diterima! Semua persyaratan terpenuhi.
                            </div>

                        @elseif($thesis->status == 'rejected')
                            <div class="alert alert-danger">
                                Skripsi Ditolak. Mahasiswa tidak dapat mengirimkan ulang.
                            </div>
                        @endif

                        <hr>

                        <!-- Chatbox Asistensi -->
                        <div class="card mt-4">
                            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Chat Asistensi dengan Mahasiswa</h5>
                                <span id="unread-badge" class="badge bg-danger" style="display: none;">0</span>
                            </div>
                            <div class="card-body">
                                <!-- Chat Messages Container -->
                                <div id="chat-messages" class="border rounded p-3 mb-3" style="height: 350px; overflow-y: auto; background-color: #f8f9fa;">
                                    <div id="chat-loading" class="text-center text-muted">
                                        <p>Memuat pesan...</p>
                                    </div>
                                    <div id="chat-empty" class="text-center text-muted" style="display: none;">
                                        <p>Belum ada pesan. Mulai percakapan dengan mahasiswa.</p>
                                    </div>
                                </div>

                                <!-- Chat Input Form -->
                                <form id="chat-form" class="d-flex gap-2">
                                    <input type="hidden" id="thesis-id" value="{{ $thesis->id }}">
                                    <input type="text" 
                                           id="chat-input" 
                                           class="form-control" 
                                           placeholder="Ketik pesan untuk mahasiswa..." 
                                           maxlength="2000"
                                           autocomplete="off">
                                    <button type="submit" id="send-btn" class="btn btn-primary" style="min-width: 100px;">
                                        Kirim
                                    </button>
                                </form>
                                <small class="text-muted mt-1 d-block">Tekan Enter untuk mengirim pesan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Chat JavaScript -->
    <script>
        const thesisId = document.getElementById('thesis-id').value;
        const chatMessages = document.getElementById('chat-messages');
        const chatForm = document.getElementById('chat-form');
        const chatInput = document.getElementById('chat-input');
        const chatLoading = document.getElementById('chat-loading');
        const chatEmpty = document.getElementById('chat-empty');
        const sendBtn = document.getElementById('send-btn');
        const unreadBadge = document.getElementById('unread-badge');
        
        // CSRF Token
        const csrfToken = '{{ csrf_token() }}';
        
        // Load messages saat halaman dibuka
        loadMessages();
        
        // Auto-refresh setiap 10 detik
        setInterval(loadMessages, 10000);
        
        // Handle form submit
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            sendMessage();
        });
        
        // Function untuk load semua pesan
        function loadMessages() {
            fetch(`/thesis/${thesisId}/chat/messages`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chatLoading.style.display = 'none';
                    
                    if (data.messages.length === 0) {
                        chatEmpty.style.display = 'block';
                    } else {
                        chatEmpty.style.display = 'none';
                        renderMessages(data.messages);
                    }
                }
            })
            .catch(error => {
                console.error('Error loading messages:', error);
                chatLoading.innerHTML = '<p class="text-danger">Gagal memuat pesan.</p>';
            });
        }
        
        // Function untuk render pesan
        function renderMessages(messages) {
            // Simpan posisi scroll
            const isScrolledToBottom = chatMessages.scrollHeight - chatMessages.clientHeight <= chatMessages.scrollTop + 1;
            
            let html = '';
            messages.forEach(msg => {
                const alignClass = msg.is_mine ? 'text-end' : 'text-start';
                const bgClass = msg.is_mine ? 'bg-success text-white' : 'bg-white';
                const roleLabel = msg.is_mine ? '' : `<small class="text-muted">${msg.sender_role}</small><br>`;
                
                html += `
                    <div class="mb-2 ${alignClass}">
                        <div class="d-inline-block p-2 rounded ${bgClass}" style="max-width: 75%; text-align: left;">
                            ${roleLabel}
                            <strong>${msg.sender_name}</strong>
                            <p class="mb-1">${escapeHtml(msg.message)}</p>
                            <small class="${msg.is_mine ? 'text-white-50' : 'text-muted'}">${msg.time_ago}</small>
                        </div>
                    </div>
                `;
            });
            
            chatMessages.innerHTML = html;
            
            // Auto scroll ke bawah jika sebelumnya sudah di bawah
            if (isScrolledToBottom) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }
        
        // Function untuk mengirim pesan
        function sendMessage() {
            const message = chatInput.value.trim();
            
            if (!message) return;
            
            sendBtn.disabled = true;
            sendBtn.innerHTML = 'Mengirim...';
            
            fetch(`/thesis/${thesisId}/chat/send`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ message: message })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chatInput.value = '';
                    loadMessages(); // Reload untuk update tampilan
                    
                    // Scroll ke bawah
                    setTimeout(() => {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }, 100);
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                alert('Gagal mengirim pesan. Silakan coba lagi.');
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = 'Kirim';
                chatInput.focus();
            });
        }
        
        // Function untuk escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
