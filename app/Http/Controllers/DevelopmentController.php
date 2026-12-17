<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Services\ParentNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DevelopmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $guru = $user->guru;

        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'classroom_id' => ['nullable', 'integer'],
            'subject_id' => ['nullable', 'integer'],
            'teacher_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $developments = Development::with([
                'student.classroom',
                'teacher'
            ])
            ->visibleTo($user)
            ->whereHas('student')
            ->when($request->q, function ($query, $term) {
                $query->whereHas('student', function ($s) use ($term) {
                    $s->where(function ($w) use ($term) {
                        $w->where('name', 'like', "%{$term}%")
                            ->orWhere('nis', 'like', "%{$term}%");
                    });
                });
            })
            ->when($request->classroom_id, function ($query, $id) {
                $query->whereHas('student', fn ($s) =>
                    $s->where('classroom_id', $id)
                );
            })
            ->when($request->subject_id, fn ($q, $v) =>
                $q->where('subject_id', $v)
            )
            ->when($request->teacher_id, fn ($q, $v) =>
                $q->where('teacher_id', $v)
            )
            ->when($request->date_from, fn ($q, $v) =>
                $q->whereDate('monitoring_date', '>=', $v)
            )
            ->when($request->date_to, fn ($q, $v) =>
                $q->whereDate('monitoring_date', '<=', $v)
            )
            ->latest('monitoring_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $classroomIds = $guru
            ? TeacherAssignment::where('teacher_id', $guru->id)
                ->distinct()
                ->pluck('classroom_id')
            : collect();

        return view('developments.index', [
            'developments' => $developments,
            'classrooms' => Classroom::whereIn('id', $classroomIds)
                ->orderBy('name')
                ->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'teachers' => Guru::orderBy('nama')->get(),
        ]);
    }

    // Form input monitoring dibuka dari detail siswa.
    public function create(Request $request)
    {
        $student = Student::with('classroom')
            ->find($request->query('student'));

        if (!$student) {
            return redirect()
                ->route('teacher.students.index')
                ->with('error', 'Pilih siswa terlebih dahulu.');
        }

        Gate::authorize('view', $student);

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $subjects = TeacherAssignment::where('teacher_id', $guru->id)
            ->where('classroom_id', $student->classroom_id)
            ->where('type', 'subject')
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->filter()
            ->unique('id')
            ->values();

        if ($subjects->isEmpty()) {
            return redirect()
                ->route('teacher.students.show', $student)
                ->with(
                    'error',
                    'Anda belum memiliki penugasan mata pelajaran untuk kelas siswa ini.'
                );
        }

        return view('developments.create', compact('student', 'subjects'));
    }

    /**
     * Menyimpan monitoring dan memproses notifikasi WhatsApp
     * kepada orang tua siswa secara otomatis.
     */
    public function store(Request $request, ParentNotifier $notifier)
    {
        $data = $request->validate([
            'student_id' => [
                'required',
                'integer',
                'exists:students,id,deleted_at,NULL'
            ],
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id'
            ],
            'monitoring_date' => [
                'required',
                'date',
                'before_or_equal:today'
            ],
            'ability' => ['required', 'string', 'max:2000'],
            'development' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'suggestion' => ['nullable', 'string', 'max:2000'],
            'video_url' => ['nullable', 'url', 'max:255', 'regex:~^https?://(www\.|m\.)?(youtube\.com|youtu\.be)/~i'],
        ]);

        $user = $request->user();
        $guru = $user->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $student = Student::with('classroom')
            ->findOrFail($data['student_id']);

        // Memastikan guru memiliki penugasan mata pelajaran
        // pada kelas siswa yang dipilih.
        $hasAssignment = TeacherAssignment::where(
                'teacher_id',
                $guru->id
            )
            ->where('classroom_id', $student->classroom_id)
            ->where('subject_id', $data['subject_id'])
            ->where('type', 'subject')
            ->exists();

        abort_unless(
            $hasAssignment,
            403,
            'Anda tidak berwenang memonitor siswa atau mata pelajaran ini.'
        );

        $subject = Subject::findOrFail($data['subject_id']);

        // Menyimpan data monitoring terlebih dahulu.
        DB::transaction(function () use (
            $data,
            $guru,
            $subject
        ) {
            $development = Development::create([
                'student_id' => $data['student_id'],
                'teacher_id' => $guru->id,
                'subject_id' => $subject->id,
                'subject' => $subject->name,
                'monitoring_date' => $data['monitoring_date'],
                'ability' => $data['ability'],
                'development' => $data['development'],
                'note' => $data['note'] ?? null,
                'suggestion' => $data['suggestion'] ?? null,
            ]);

            $development->forceFill(['video_url' => $data['video_url'] ?? null])->save();
        });

        // Memastikan relasi kelas tersedia.
        $student->loadMissing('classroom');

        // Mengirim notifikasi setelah transaksi database berhasil.
        // Proses penerima dan pengiriman ditangani ParentNotifier.
        $summary = $notifier->notify(
            $student,
            'development',
            $this->buildMessage($student)
        );

        return redirect()
            ->route('teacher.students.show', $student)
            ->with(
                'success',
                'Monitoring berhasil disimpan. ' .
                ParentNotifier::describe($summary)
            );
    }

    public function show(Request $request, Development $development)
    {
        // Hanya catatan yang boleh dilihat oleh pengguna ini.
        $development = Development::visibleTo($request->user())
            ->with(['student.classroom', 'teacher'])
            ->findOrFail($development->id);

        return view('developments.show', compact('development'));
    }

    public function edit(Request $request, Development $development)
    {
        Gate::authorize('update', $development);

        $development->load('student.classroom');

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $subjects = TeacherAssignment::where('teacher_id', $guru->id)
            ->where('classroom_id', $development->student->classroom_id)
            ->where('type', 'subject')
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->filter()
            ->unique('id')
            ->values();

        return view('developments.edit', compact(
            'development',
            'subjects'
        ));
    }

    public function update(Request $request, Development $development)
    {
        Gate::authorize('update', $development);

        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'monitoring_date' => [
                'required',
                'date',
                'before_or_equal:today'
            ],
            'ability' => ['required', 'string', 'max:2000'],
            'development' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'suggestion' => ['nullable', 'string', 'max:2000'],
            'video_url' => ['nullable', 'url', 'max:255', 'regex:~^https?://(www\.|m\.)?(youtube\.com|youtu\.be)/~i'],
        ]);

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $development->loadMissing('student');

        $hasAssignment = TeacherAssignment::where(
                'teacher_id',
                $guru->id
            )
            ->where(
                'classroom_id',
                $development->student->classroom_id
            )
            ->where('subject_id', $data['subject_id'])
            ->where('type', 'subject')
            ->exists();

        abort_unless(
            $hasAssignment,
            403,
            'Anda tidak berwenang untuk mata pelajaran ini.'
        );

        $subject = Subject::findOrFail($data['subject_id']);

        DB::transaction(function () use (
            $development,
            $data,
            $subject
        ) {
            $development->update([
                'subject_id' => $subject->id,
                'subject' => $subject->name,
                'monitoring_date' => $data['monitoring_date'],
                'ability' => $data['ability'],
                'development' => $data['development'],
                'note' => $data['note'] ?? null,
                'suggestion' => $data['suggestion'] ?? null,
            ]);

            $development->forceFill(['video_url' => $data['video_url'] ?? null])->save();
        });

        return redirect()
            ->route('developments.index')
            ->with(
                'success',
                'Data perkembangan berhasil diperbarui.'
            );
    }

    public function destroy(Development $development)
    {
        Gate::authorize('delete', $development);

        $development->delete();

        return back()->with(
            'success',
            'Data perkembangan berhasil dihapus.'
        );
    }

    /**
     * Membuat isi pesan WhatsApp berupa pemberitahuan saja.
     * Hasil penilaian hanya dapat dilihat melalui website.
     */
    private function buildMessage(Student $student): string
    {
        return
            "Assalamu'alaikum Wr. Wb.\n\n" .
            "Yth. Bapak/Ibu Orang Tua/Wali dari {$student->name},\n\n" .
            "Guru sudah menilai anak Bapak/Ibu. " .
            "Silakan buka website untuk melihat perkembangannya:\n" .
            url('/') .
            "\n\n" .
            "Terima kasih.\n\n" .
            "UPTD SDN Kandangan Baru.";
    }
}