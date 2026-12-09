<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Hapus data dummy lama yang tidak memakai domain @mail.ugm.ac.id
        User::where('email', 'like', '%@vonic.test')->delete();

        $users = [
            [
                'nama' => 'Admin Vonic DTEDI',
                'nip' => 'ADMIN001',
                'email' => 'admin.vonic@mail.ugm.ac.id',
                'password' => Hash::make('admin12345'),
                'pekerjaan' => 'Administrator',
                'unit_kerja' => 'Akademik',
                'no_telp' => '081234567890',
                'foto' => null,
                'kategori' => null,
                'role' => 'admin',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Dr. Budi Santoso',
                'nip' => 'DOSEN001',
                'email' => 'budi.santoso@mail.ugm.ac.id',
                'password' => null,
                'pekerjaan' => 'Dosen',
                'unit_kerja' => 'Teknologi Rekayasa Perangkat Lunak',
                'no_telp' => '081234567891',
                'foto' => null,
                'kategori' => 'dosen',
                'role' => 'user',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Siti Aminah, M.Cs.',
                'nip' => 'DOSEN002',
                'email' => 'siti.aminah@mail.ugm.ac.id',
                'password' => null,
                'pekerjaan' => 'Dosen',
                'unit_kerja' => 'Teknologi Rekayasa Internet',
                'no_telp' => '081234567892',
                'foto' => null,
                'kategori' => 'dosen',
                'role' => 'user',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Ir. Hendra Kusuma, M.T.',
                'nip' => 'DOSEN003',
                'email' => 'hendra.kusuma@mail.ugm.ac.id',
                'password' => null,
                'pekerjaan' => 'Dosen',
                'unit_kerja' => 'Teknologi Rekayasa Elektro',
                'no_telp' => '081234567895',
                'foto' => null,
                'kategori' => 'dosen',
                'role' => 'user',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Andi Wijaya',
                'nip' => 'TENDIK001',
                'email' => 'andi.wijaya@mail.ugm.ac.id',
                'password' => null,
                'pekerjaan' => 'Tendik',
                'unit_kerja' => 'Akademik',
                'no_telp' => '081234567893',
                'foto' => null,
                'kategori' => 'tendik',
                'role' => 'user',
                'status' => 'aktif',
            ],
            [
                'nama' => 'Dewi Lestari',
                'nip' => 'TENDIK002',
                'email' => 'dewi.lestari@mail.ugm.ac.id',
                'password' => null,
                'pekerjaan' => 'Tendik',
                'unit_kerja' => 'Kemahasiswaan',
                'no_telp' => '081234567894',
                'foto' => null,
                'kategori' => 'tendik',
                'role' => 'user',
                'status' => 'aktif',
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }
    }
}
