<?php

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\TwoFactor;
use App\Models\ChatMessage;
use App\Models\Revision;
use App\Models\Submission;
use App\Models\Thesis;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// ============================================================================
// Public Routes
// ============================================================================

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', function () {
    return view('simple-login');
})->name('login');

Route::post('/login', function () {
    $credentials = request()->only('email', 'password');
    
    if (!Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Invalid credentials']);
    }   
    
    session()->regenerate();
    
    if (Auth::user()->role == 2) {
        return redirect()->route('professor.dashboard');
    }
    
    if (Auth::user()->role == 3) {
        return redirect()->route('admin.dashboard');
    }
    
    return redirect('/dashboard');
})->name('login.submit');

// ============================================================================
// Protected Routes
// ============================================================================

Route::middleware(['auth'])->group(function () {
    
    // Dashboard
    Route::get('dashboard', function () {
        if (Auth::user()->role == 2) {
            return redirect()->route('professor.dashboard');
        }
        return view('dashboard');
    })->name('dashboard');

    // Mengirim Skripsi
    Route::post('/thesis/submit', function () {
        $request = request();
        $request->validate([
            'title' => 'required|string|max:255',
            'professor_id' => 'required|exists:users,id',
            'thesis_file' => 'required|file|mimes:pdf,docx|max:10240'
        ]);
        
        $file = $request->file('thesis_file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('uploads/theses'), $filename);
        
        $thesis = Thesis::create([
            'title' => $request->title,
            'student_id' => Auth::id(),
            'professor_id' => $request->professor_id,
            'status' => 'pending'
        ]);
        
        Submission::create([
            'thesis_id' => $thesis->id,
            'file_path' => 'uploads/theses/' . $filename,
            'version' => 1,
            'status' => 'pending_review'
        ]);
        
        return redirect('/dashboard')->with('success', 'Thesis submitted successfully!');
    })->name('thesis.submit');

    // Mahasiswa melihat skripsi dari dosen
    Route::get('/thesis/{id}', function ($id) {
        $thesis = Thesis::with('professor', 'submissions.revisions.professor')->findOrFail($id);
        
        if (Auth::id() != $thesis->student_id) {
            abort(403, 'Unauthorized');
        }
        
        return view('thesis-view', compact('thesis'));
    })->name('thesis.view');

    // Mahasiswa mengirim ulang revisi skripsi
    Route::post('/thesis/{id}/resubmit', function ($id) {
        $request = request();
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->student_id) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'thesis_file' => 'required|file|mimes:pdf,docx|max:10240'
        ]);
        
        $file = $request->file('thesis_file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('uploads/theses'), $filename);
        
        $lastVersion = $thesis->submissions()->max('version');
        $newVersion = $lastVersion + 1;
        
        Submission::create([
            'thesis_id' => $thesis->id,
            'file_path' => 'uploads/theses/' . $filename,
            'version' => $newVersion,
            'status' => 'pending_review'
        ]);
        
        return redirect()
            ->route('thesis.view', $thesis->id)
            ->with('success', 'Revisi skripsi berhasil dikirim! Menunggu review dosen.');
    })->name('thesis.resubmit');

    // Dashboard Dosen
    Route::get('/professor/dashboard', function () {
        if (Auth::user()->role != 2) {
            return redirect('/dashboard');
        }
        return view('professor-dashboard');
    })->name('professor.dashboard');

    // Dosen review skripsi
    Route::get('/thesis/{id}/review', function ($id) {
        $thesis = Thesis::with('student', 'submissions')->findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        return view('thesis-review', compact('thesis'));
    })->name('thesis.review');

    // Dosen menyetujui judul skripsi
    Route::post('/thesis/{id}/approve-title', function ($id) {
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $thesis->update(['status' => 'title_approved']);
        
        return redirect()
            ->route('thesis.review', $thesis->id)
            ->with('success', 'Title approved! Now review the content and add revision comments.');
    })->name('thesis.approve-title');

    // Dosen menolak judul skripsi
    Route::post('/thesis/{id}/reject', function ($id) {
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $thesis->update(['status' => 'rejected']);
        
        return redirect()->route('professor.dashboard')->with('success', 'Thesis rejected.');
    })->name('thesis.reject');

    // Dosen merevisi skripsi
    Route::get('/thesis/{id}/revise', function ($id) {
        $thesis = Thesis::with('student', 'submissions.revisions')->findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        return view('thesis-revise', compact('thesis'));
    })->name('thesis.revise');

    // Dosen mengirim revisi setelah menyetujui judul
    Route::post('/thesis/{id}/revise/submit', function ($id) {
        $request = request();
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'comments' => 'required|string|min:10',
            'annotated_file' => 'nullable|file|mimes:pdf|max:10240'
        ]);
        
        $submission = $thesis->submissions()->latest()->first();
        $annotatedFilePath = null;
        
        if ($request->hasFile('annotated_file')) {
            $file = $request->file('annotated_file');
            $filename = 'revision_' . time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/revisions'), $filename);
            $annotatedFilePath = 'uploads/revisions/' . $filename;
        }
        
        Revision::create([
            'submission_id' => $submission->id,
            'professor_id' => Auth::id(),
            'comments' => $request->comments,
            'annotated_file_path' => $annotatedFilePath
        ]);
        
        $thesis->update(['status' => 'under_revision']);
        
        return redirect()
            ->route('professor.dashboard')
            ->with('success', 'Revision comments and marked PDF sent to student!');
    })->name('thesis.revise.submit');

    // Kalau accept thesisnya > skripsi selesai
    Route::post('/thesis/{id}/complete', function ($id) {
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $thesis->update(['status' => 'completed']);
        
        return redirect()->route('professor.dashboard')->with('success', 'Thesis marked as completed!');
    })->name('thesis.complete');

    // ========================================================================
    // Chat Routes - Komunikasi 2 arah Mahasiswa <-> Dosen
    // ========================================================================

    // Mendapatkan pesan chat untuk thesis tertentu (JSON API)
    Route::get('/thesis/{id}/chat/messages', function ($id) {
        $thesis = Thesis::findOrFail($id);
        
        // Hanya student pemilik atau professor yang di-assign boleh akses
        if (Auth::id() != $thesis->student_id && Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        // Tandai pesan sebagai sudah dibaca (pesan dari orang lain)
        ChatMessage::where('thesis_id', $id)
            ->where('sender_id', '!=', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);
        
        // Ambil semua pesan untuk thesis ini
        $messages = ChatMessage::with('sender')
            ->where('thesis_id', $id)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender->name,
                    'sender_role' => $message->sender->role == 1 ? 'Mahasiswa' : 'Dosen',
                    'message' => $message->message,
                    'is_mine' => $message->sender_id == Auth::id(),
                    'created_at' => $message->created_at->format('d M Y H:i'),
                    'time_ago' => $message->created_at->diffForHumans(),
                ];
            });
        
        return response()->json([
            'success' => true,
            'messages' => $messages
        ]);
    })->name('thesis.chat.messages');

    // Mengirim pesan chat baru
    Route::post('/thesis/{id}/chat/send', function ($id) {
        $request = request();
        $thesis = Thesis::findOrFail($id);
        
        // Hanya student pemilik atau professor yang di-assign boleh akses
        if (Auth::id() != $thesis->student_id && Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'message' => 'required|string|max:2000'
        ]);
        
        $chatMessage = ChatMessage::create([
            'thesis_id' => $id,
            'sender_id' => Auth::id(),
            'message' => $request->message,
            'is_read' => false
        ]);
        
        return response()->json([
            'success' => true,
            'message' => [
                'id' => $chatMessage->id,
                'sender_id' => $chatMessage->sender_id,
                'sender_name' => Auth::user()->name,
                'sender_role' => Auth::user()->role == 1 ? 'Mahasiswa' : 'Dosen',
                'message' => $chatMessage->message,
                'is_mine' => true,
                'created_at' => $chatMessage->created_at->format('d M Y H:i'),
                'time_ago' => $chatMessage->created_at->diffForHumans(),
            ]
        ]);
    })->name('thesis.chat.send');

    // Mendapatkan jumlah pesan belum dibaca (untuk notifikasi)
    Route::get('/thesis/{id}/chat/unread-count', function ($id) {
        $thesis = Thesis::findOrFail($id);
        
        if (Auth::id() != $thesis->student_id && Auth::id() != $thesis->professor_id) {
            abort(403, 'Unauthorized');
        }
        
        $count = ChatMessage::where('thesis_id', $id)
            ->where('sender_id', '!=', Auth::id())
            ->where('is_read', false)
            ->count();
        
        return response()->json([
            'success' => true,
            'unread_count' => $count
        ]);
    })->name('thesis.chat.unread');

    // ========================================================================
    // Delete Thesis - Hapus Skripsi (Mahasiswa & Dosen)
    // ========================================================================

    // Hapus skripsi oleh Mahasiswa (pemilik skripsi)
    Route::post('/thesis/{id}/delete', function ($id) {
        $thesis = Thesis::with('submissions.revisions')->findOrFail($id);
        
        // Validasi: Hanya pemilik (mahasiswa) atau dosen yang di-assign boleh hapus
        $isStudent = Auth::id() == $thesis->student_id;
        $isProfessor = Auth::id() == $thesis->professor_id;
        
        if (!$isStudent && !$isProfessor) {
            abort(403, 'Unauthorized');
        }
        
        // Dosen hanya boleh hapus jika status completed atau rejected
        if ($isProfessor && !in_array($thesis->status, ['completed', 'rejected'])) {
            return redirect()->back()->with('error', 'Dosen hanya dapat menghapus skripsi yang sudah selesai atau ditolak.');
        }
        
        // Hapus file-file terkait dari storage
        foreach ($thesis->submissions as $submission) {
            // Hapus file skripsi
            if ($submission->file_path && file_exists(public_path($submission->file_path))) {
                unlink(public_path($submission->file_path));
            }
            
            // Hapus file revisi (annotated PDF)
            foreach ($submission->revisions as $revision) {
                if ($revision->annotated_file_path && file_exists(public_path($revision->annotated_file_path))) {
                    unlink(public_path($revision->annotated_file_path));
                }
            }
        }
        
        // Hapus chat messages terkait thesis ini
        ChatMessage::where('thesis_id', $id)->delete();
        
        // Hapus revisions (akan cascade dari submissions)
        foreach ($thesis->submissions as $submission) {
            $submission->revisions()->delete();
        }
        
        // Hapus submissions
        $thesis->submissions()->delete();
        
        // Hapus thesis
        $thesis->delete();
        
        // Redirect sesuai role
        if ($isStudent) {
            return redirect()->route('dashboard')->with('success', 'Skripsi berhasil dihapus.');
        } else {
            return redirect()->route('professor.dashboard')->with('success', 'Skripsi berhasil dihapus.');
        }
    })->name('thesis.delete');

    // Settings routes
    Route::redirect('settings', 'settings/profile');
    Route::get('settings/profile', Profile::class)->name('profile.edit');
    Route::get('settings/password', Password::class)->name('user-password.edit');
    Route::get('settings/appearance', Appearance::class)->name('appearance.edit');
    Route::get('settings/two-factor', TwoFactor::class)
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');

    // Logout
    Route::post('/logout', function () {
        Auth::logout();
        return redirect('/login');
    })->name('logout');
});

// ============================================================================
// Admin Routes
// ============================================================================

Route::middleware(['auth', 'admin'])->group(function () {
    
    // Admin dashboard
    Route::get('/admin/dashboard', function () {
        $professors = \App\Models\User::where('role', 2)->latest()->get();
        $students = \App\Models\User::where('role', 1)->latest()->get();
        $admins = \App\Models\User::where('role', 3)->latest()->get();
        
        return view('admin.dashboard', compact('professors', 'students', 'admins'));
    })->name('admin.dashboard');

    // ========================================================================
    // Professor Management
    // ========================================================================

    // Tambah dosen
    Route::get('/admin/professors/create', function () {
        return view('admin.create-professor');
    })->name('admin.professors.create');

    Route::post('/admin/professors/store', function () {
        $request = request();
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed'
        ]);

        \App\Models\User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => 2,
            'email_verified_at' => now()
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Professor added successfully!');
    })->name('admin.professors.store');

    // Edit dosen
    Route::get('/admin/professors/{id}/edit', function ($id) {
        $professor = \App\Models\User::findOrFail($id);
        
        if ($professor->role != 2) {
            abort(403, 'Unauthorized');
        }
        
        return view('admin.edit-professor', compact('professor'));
    })->name('admin.professors.edit');

    Route::post('/admin/professors/{id}/update', function ($id) {
        $request = request();
        $professor = \App\Models\User::findOrFail($id);
        
        if ($professor->role != 2) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8|confirmed'
        ]);

        $professor->name = $request->name;
        $professor->email = $request->email;
        
        if ($request->password) {
            $professor->password = bcrypt($request->password);
        }
        
        $professor->save();

        return redirect()->route('admin.dashboard')->with('success', 'Professor updated successfully!');
    })->name('admin.professors.update');

    // Delete dosen
    Route::post('/admin/professors/{id}/delete', function ($id) {
        $professor = \App\Models\User::findOrFail($id);
        
        if ($professor->role != 2) {
            abort(403, 'Unauthorized');
        }
        
        $professor->delete();
        
        return redirect()->route('admin.dashboard')->with('success', 'Professor deleted successfully!');
    })->name('admin.professors.delete');

    // ========================================================================
    // Student Management
    // ========================================================================

    // Create mahasiswa
    Route::get('/admin/students/create', function () {
        return view('admin.create-student');
    })->name('admin.students.create');

    Route::post('/admin/students/store', function () {
        $request = request();
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed'
        ]);

        \App\Models\User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => 1,
            'email_verified_at' => now()
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Mahasiswa ditambahkan berhasil!');
    })->name('admin.students.store');

    // Edit mahasiswa
    Route::get('/admin/students/{id}/edit', function ($id) {
        $student = \App\Models\User::findOrFail($id);
        
        if ($student->role != 1) {
            abort(403, 'Unauthorized');
        }
        
        return view('admin.edit-student', compact('student'));
    })->name('admin.students.edit');

    Route::post('/admin/students/{id}/update', function ($id) {
        $request = request();
        $student = \App\Models\User::findOrFail($id);
        
        if ($student->role != 1) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8|confirmed'
        ]);

        $student->name = $request->name;
        $student->email = $request->email;
        
        if ($request->password) {
            $student->password = bcrypt($request->password);
        }
        
        $student->save();

        return redirect()->route('admin.dashboard')->with('success', 'Mahasiswa diperbarui berhasil!');
    })->name('admin.students.update');

    // Delete mahasiswa
    Route::post('/admin/students/{id}/delete', function ($id) {
        $student = \App\Models\User::findOrFail($id);
        
        if ($student->role != 1) {
            abort(403, 'Unauthorized');
        }
        
        $student->delete();
        
        return redirect()->route('admin.dashboard')->with('success', 'Mahasiswa dihapus berhasil!');
    })->name('admin.students.delete');
});
