<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Skripsi Saya - ElSkripsi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">ElSkripsi</a>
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
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
            <form action="{{ route('thesis.delete', $thesis->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus skripsi ini? Semua data termasuk file, revisi, dan chat akan dihapus permanen.');">
                @csrf
                <button type="submit" class="btn btn-danger">Hapus Skripsi</button>
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0">{{ $thesis->title }}</h3>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Dosen:</strong> {{ $thesis->professor->name }}</p>
                        <p><strong>Dikirim:</strong> {{ $thesis->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> 
                            @if($thesis->status == 'pending')
                                <span class="badge bg-warning">Menunggu Review</span>
                            @elseif($thesis->status == 'title_approved')
                                <span class="badge bg-success">Judul Disetujui - Review Isi</span>
                            @elseif($thesis->status == 'accepted')
                                <span class="badge bg-success">Diterima</span>
                            @elseif($thesis->status == 'rejected')
                                <span class="badge bg-danger">Ditolak</span>
                            @elseif($thesis->status == 'under_revision')
                                <span class="badge bg-info">Sedang Revisi</span>
                            @else
                                <span class="badge bg-success">Selesai</span>
                            @endif
                        </p>
                    </div>
                </div>

                <hr>

                <h5>Riwayat Pengiriman</h5>
                @foreach($thesis->submissions()->latest()->get() as $submission)
                    <div class="card mb-3">
                        <div class="card-body">
                            <p><strong>Versi {{ $submission->version }}</strong> - {{ $submission->created_at->format('d M Y H:i') }}</p>
                            <a href="{{ asset($submission->file_path) }}" class="btn btn-sm btn-info" target="_blank">
                                Lihat File
                            </a>

                            @if($submission->revisions->count() > 0)
                                <hr>
                                <h6>Komentar Revisi Dosen & PDF Bertanda:</h6>
                                @foreach($submission->revisions as $revision)
                                    <div class="alert alert-warning">
                                        <small class="text-muted">{{ $revision->created_at->format('d M Y H:i') }}</small>
                                        <p class="mb-2 mt-2"><strong>{{ $revision->professor->name }}:</strong></p>
                                        <p class="mb-2">{{ $revision->comments }}</p>
                                        
                                        @if($revision->annotated_file_path)
                                            <a href="{{ asset($revision->annotated_file_path) }}" 
                                               class="btn btn-sm btn-danger" 
                                               target="_blank">
                                                Download PDF Bertanda
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                @endforeach

                <hr>

                @if($thesis->status == 'under_revision')
                    <div class="alert alert-info">
                        <h5>Revisi Diperlukan</h5>
                        <p>Dosen telah meminta revisi. Silakan cek komentar dosen dan upload file yang sudah direvisi.</p>
                    </div>

                    <h5>Upload File Revisi</h5>
                    <form action="{{ route('thesis.resubmit', $thesis->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label">Unggah Versi Baru (PDF/DOCX)</label>
                            <input type="file" name="thesis_file" class="form-control" accept=".pdf,.docx" required>
                            <small class="text-muted">Maks 10MB</small>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Kirim Revisi
                        </button>
                    </form>
                @elseif($thesis->status == 'rejected')
                    <div class="alert alert-danger">
                        <h5>Skripsi Ditolak</h5>
                        <p>Skripsi Anda ditolak. Hubungi dosen untuk detail lebih lanjut.</p>
                    </div>
                @elseif($thesis->status == 'accepted' || $thesis->status == 'completed')
                    <div class="alert alert-success">
                        <h5>Skripsi Diterima</h5>
                        <p>Skripsi Anda diterima oleh dosen. Selamat!</p>
                    </div>
                @elseif($thesis->status == 'pending' || $thesis->status == 'title_approved')
                    <div class="alert alert-warning">
                        <h5>Menunggu Review</h5>
                        <p>Skripsi Anda sedang di-review oleh dosen.</p>
                    </div>
                @endif

                <hr>

                <!-- Chatbox Asistensi -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Chat Asistensi dengan Dosen</h5>
                        <span id="unread-badge" class="badge bg-danger" style="display: none;">0</span>
                    </div>
                    <div class="card-body">
                        <!-- Chat Messages Container -->
                        <div id="chat-messages" class="border rounded p-3 mb-3" style="height: 350px; overflow-y: auto; background-color: #f8f9fa;">
                            <div id="chat-loading" class="text-center text-muted">
                                <p>Memuat pesan...</p>
                            </div>
                            <div id="chat-empty" class="text-center text-muted" style="display: none;">
                                <p>Belum ada pesan. Mulai percakapan dengan dosen Anda.</p>
                            </div>
                        </div>

                        <!-- Chat Input Form -->
                        <form id="chat-form" class="d-flex gap-2">
                            <input type="hidden" id="thesis-id" value="{{ $thesis->id }}">
                            <input type="text" 
                                   id="chat-input" 
                                   class="form-control" 
                                   placeholder="Ketik pesan untuk dosen..." 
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
                const bgClass = msg.is_mine ? 'bg-primary text-white' : 'bg-white';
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
