<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Membuat akun login saja.
        $makeUser = function (string $email, string $role) {
            return User::firstOrCreate(
                ['email' => $email],
                [
                    'password' => 'password',
                    'role' => $role,
                    'status_akun' => 'aktif',
                ]
            );
        };

        $admin = $makeUser('admin@monitoring.test', 'admin');

        $wali = $makeUser('guru@monitoring.test', 'guru');

        $olahraga = $makeUser('olahraga@monitoring.test', 'guru');

        $parent1 = $makeUser('orangtua@monitoring.test', 'orang_tua');

        $parent2 = $makeUser('orangtua2@monitoring.test', 'orang_tua');

        // 2. Membuat profil guru secara terpisah.
        $guruWali = Guru::firstOrCreate(
            ['user_id' => $wali->id],
            [
                'nama' => 'Guru Demo (Wali Kelas V)',
                'nip' => 'DEMO-GURU-001',
                'nomor_kontak' => null,
            ]
        );

        $guruOlahraga = Guru::firstOrCreate(
            ['user_id' => $olahraga->id],
            [
                'nama' => 'Guru Olahraga',
                'nip' => 'DEMO-GURU-002',
                'nomor_kontak' => null,
            ]
        );

        // 3. Membuat profil orang tua secara terpisah.
        $orangTua1 = OrangTua::firstOrCreate(
            ['user_id' => $parent1->id],
            [
                'nama' => 'Orang Tua Demo',
                'nomor_kontak' => null,
            ]
        );

        $orangTua2 = OrangTua::firstOrCreate(
            ['user_id' => $parent2->id],
            [
                'nama' => 'Orang Tua Dua',
                'nomor_kontak' => null,
            ]
        );

        // 4. Membuat kelas.
        $kelasIV = Classroom::firstOrCreate([
            'name' => 'IV',
        ]);

        $kelasV = Classroom::firstOrCreate([
            'name' => 'V',
        ]);

        // 5. Membuat mata pelajaran.
        $matematika = Subject::firstOrCreate([
            'name' => 'Matematika',
        ]);

        $pjok = Subject::firstOrCreate([
            'name' => 'PJOK',
        ]);

        // 6. Mengatur guru wali kelas V.
        TeacherAssignment::firstOrCreate(
            [
                'teacher_id' => $guruWali->id,
                'classroom_id' => $kelasV->id,
                'type' => 'homeroom',
            ]
        );

        // 7. Mengatur guru olahraga untuk kelas IV dan V.
        foreach ([$kelasIV, $kelasV] as $kelas) {
            TeacherAssignment::firstOrCreate(
                [
                    'teacher_id' => $guruOlahraga->id,
                    'classroom_id' => $kelas->id,
                    'subject_id' => $pjok->id,
                    'type' => 'subject',
                ]
            );
        }

        // 8. Membuat data siswa.
        $siswaV = Student::firstOrCreate(
            ['nis' => 'DEMO001'],
            [
                'name' => 'Siswa Demo',
                'classroom_id' => $kelasV->id,
                'gender' => 'L',
            ]
        );

        $siswaIV = Student::firstOrCreate(
            ['nis' => 'DEMO002'],
            [
                'name' => 'Siswi Demo Dua',
                'classroom_id' => $kelasIV->id,
                'gender' => 'P',
            ]
        );

        // 9. Menghubungkan siswa dengan profil orang tua.
        $siswaV->parents()->syncWithoutDetaching([
            $orangTua1->id,
        ]);

        $siswaIV->parents()->syncWithoutDetaching([
            $orangTua2->id,
        ]);

        // 10. Membuat contoh perkembangan belajar.
        Development::firstOrCreate(
            [
                'student_id' => $siswaV->id,
                'teacher_id' => $guruWali->id,
                'subject_id' => $matematika->id,
                'monitoring_date' => now()->toDateString(),
            ],
            [
                'subject' => $matematika->name,
                'ability' => 'Mampu memahami operasi dasar pecahan.',
                'development' => 'Siswa mulai memahami konsep pecahan dengan baik.',
                'note' => 'Masih perlu latihan pada soal cerita.',
                'suggestion' => 'Berikan latihan pecahan secara bertahap di rumah.',
            ]
        );
    }
}