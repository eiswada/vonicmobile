<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VonicSampleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ukuran Kaos
        $sizes = ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
        foreach ($sizes as $kode) {
            DB::table('ukuran_kaos')->updateOrInsert(
                ['kode_ukuran' => $kode],
                ['kode_ukuran' => $kode]
            );
        }
        $ukuranIds = DB::table('ukuran_kaos')->pluck('id_ukuran', 'kode_ukuran');

        // 2. Paket Wisata
        $paketList = [
            [
                'nama_destinasi' => 'Pantai Drini & HeHa Ocean View',
                'lokasi' => 'Gunungkidul, DIY',
                'jarak' => '65 km',
                'durasi_perjalanan' => '2 Jam',
                'benefit' => 'Bus Pariwisata AC, Makan Siang Seafood, Tiket Masuk Wisata, Dokumentasi',
                'harga' => 275000,
                'foto' => 'polling/wisata/2tFbXZ5w3FDp6ju4RFrRl0gsCBiHYMFgtU58wh6S.jpg',
                'hidden_from_library' => false,
            ],
            [
                'nama_destinasi' => 'Dieng Plateau & Candi Arjuna',
                'lokasi' => 'Wonosobo, Jawa Tengah',
                'jarak' => '115 km',
                'durasi_perjalanan' => '3.5 Jam',
                'benefit' => 'Bus Pariwisata AC, Sarapan & Makan Siang, Tiket Kawah Sikidang & Telaga Warna',
                'harga' => 350000,
                'foto' => 'polling/wisata/81wiBS5PPa98f8RRZ8zT2ihfKBZ4C2tf8Q2a3sZY.jpg',
                'hidden_from_library' => false,
            ],
            [
                'nama_destinasi' => 'Tawangmangu & Kemuning Sky Hills',
                'lokasi' => 'Karanganyar, Jawa Tengah',
                'jarak' => '95 km',
                'durasi_perjalanan' => '2.5 Jam',
                'benefit' => 'Bus Pariwisata AC, Makan Siang Prasmanan, Tiket Jembatan Kaca & Kebun Teh',
                'harga' => 310000,
                'foto' => 'polling/wisata/869SBt8JxMCnY29IQGUHI6SM14dmZBKXzlbZonUZ.jpg',
                'hidden_from_library' => false,
            ],
        ];

        $paketIds = [];
        foreach ($paketList as $p) {
            $existing = DB::table('paket_wisata')
                ->where('nama_destinasi', $p['nama_destinasi'])
                ->first();
            if ($existing) {
                $pid = $existing->id_paket;
            } else {
                $pid = DB::table('paket_wisata')->insertGetId($p);
            }
            $paketIds[] = $pid;

            if (!empty($p['foto']) && !DB::table('galeri_paket_wisata')->where('id_paket', $pid)->exists()) {
                DB::table('galeri_paket_wisata')->insert([
                    'id_paket' => $pid,
                    'foto' => $p['foto'],
                ]);
            }
        }

        // 3. Desain Kaos
        $kaosList = [
            ['nama_desain' => 'Vonic Classic Navy', 'foto' => 'polling/kaos/0uv0aOEzHufqmpCy57ms3CF6BWHoN0aCKDweFA5y.jpg'],
            ['nama_desain' => 'DTEDI Terracotta Edition', 'foto' => 'polling/kaos/26V14p33fvS7CoqvK1CfP7npfmaaO5YXq55uRtzf.jpg'],
            ['nama_desain' => 'Minimalist Sage Outdoor', 'foto' => 'polling/kaos/BuFSsNfF2xj7qI4LO2zkKY44cJd1fDNLzVSEapSx.jpg'],
        ];

        $kaosIds = [];
        foreach ($kaosList as $k) {
            $existing = DB::table('desain_kaos')
                ->where('nama_desain', $k['nama_desain'])
                ->first();
            if ($existing) {
                $kid = $existing->id_kaos;
            } else {
                $kid = DB::table('desain_kaos')->insertGetId($k);
            }
            $kaosIds[] = $kid;

            if (!empty($k['foto']) && !DB::table('galeri_desain_kaos')->where('id_kaos', $kid)->exists()) {
                DB::table('galeri_desain_kaos')->insert([
                    'id_kaos' => $kid,
                    'foto' => $k['foto'],
                ]);
            }
        }

        $adminId = DB::table('users')
            ->whereIn('role', ['master_admin', 'admin'])
            ->value('id_user');

        // 4. Periode Polling Aktif
        $aktifName = 'Family Gathering DTEDI 2026';
        $aktifPeriode = DB::table('periode_polling')->where('nama_periode', $aktifName)->first();
        if (!$aktifPeriode) {
            $aktifId = DB::table('periode_polling')->insertGetId([
                'nama_periode' => $aktifName,
                'tanggal_mulai' => now()->subDays(1)->toDateString(),
                'tanggal_selesai' => now()->addDays(14)->toDateString(),
                'status' => 'aktif',
                'mode_kelompok' => 'digabung',
                'config' => json_encode([
                    'description' => 'Pemilihan destinasi wisata dan desain kaos untuk kegiatan Family Gathering DTEDI SV UGM 2026.',
                    'start_time' => '08:00',
                    'end_time' => '23:59',
                    'peserta' => [
                        'question' => 'Pilih Rombongan Peserta',
                        'description' => 'Tentukan komposisi peserta kegiatan wisata tahun ini.',
                        'options' => [
                            ['uid' => 1, 'label' => 'Dosen dan Tenaga Kependidikan DTEDI digabung'],
                            ['uid' => 2, 'label' => 'Dosen dan Tenaga Kependidikan DTEDI dipisah'],
                        ],
                    ],
                    'wisata' => [
                        'question' => 'Pilih Destinasi Wisata',
                        'description' => 'Pilih satu paket wisata favorit Anda.',
                    ],
                    'kaos' => [
                        'question' => 'Pilih Desain & Ukuran Kaos',
                        'description' => 'Pilih desain kaos dan ukuran yang sesuai.',
                        'chart_mode' => 'manual',
                        'allow_custom_user_size' => false,
                        'sizes' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                    ],
                ]),
                'created_by' => $adminId,
            ]);
        } else {
            $aktifId = $aktifPeriode->id_periode;
        }

        foreach ($paketIds as $pid) {
            DB::table('periode_paket_wisata')->insertOrIgnore([
                'id_periode' => $aktifId,
                'id_paket' => $pid,
            ]);
        }
        foreach ($kaosIds as $kid) {
            DB::table('periode_kaos')->insertOrIgnore([
                'id_periode' => $aktifId,
                'id_kaos' => $kid,
            ]);
        }

        // 5. Periode Polling Selesai (Arsip)
        $selesaiName = 'Outing DTEDI 2025';
        $selesaiPeriode = DB::table('periode_polling')->where('nama_periode', $selesaiName)->first();
        if (!$selesaiPeriode) {
            $selesaiId = DB::table('periode_polling')->insertGetId([
                'nama_periode' => $selesaiName,
                'tanggal_mulai' => now()->subMonths(6)->toDateString(),
                'tanggal_selesai' => now()->subMonths(5)->toDateString(),
                'status' => 'selesai',
                'mode_kelompok' => 'digabung',
                'config' => json_encode([
                    'announced_at' => now()->subMonths(5)->toIso8601String(),
                    'announced_winners' => [
                        'paket_id' => $paketIds[0],
                        'kaos_id' => $kaosIds[0],
                    ],
                ]),
                'created_by' => $adminId,
            ]);
        } else {
            $selesaiId = $selesaiPeriode->id_periode;
        }

        foreach ($paketIds as $pid) {
            DB::table('periode_paket_wisata')->insertOrIgnore([
                'id_periode' => $selesaiId,
                'id_paket' => $pid,
            ]);
        }
        foreach ($kaosIds as $kid) {
            DB::table('periode_kaos')->insertOrIgnore([
                'id_periode' => $selesaiId,
                'id_kaos' => $kid,
            ]);
        }

        // 6. Sample Partisipasi (Vote) & Notifikasi
        $userIds = DB::table('users')->where('role', 'user')->pluck('id_user')->values();
        $sizeM = $ukuranIds['M'] ?? $ukuranIds->first();
        $sizeL = $ukuranIds['L'] ?? $ukuranIds->first();

        if ($userIds->count() >= 3) {
            $sampleVotes = [
                [
                    'id_user' => $userIds[0],
                    'id_periode' => $aktifId,
                    'id_paket' => $paketIds[0],
                    'id_kaos' => $kaosIds[0],
                    'pilihan_kelompok' => 'Dosen dan Tenaga Kependidikan DTEDI digabung',
                    'waktu_submit' => now()->subHours(5),
                    'ukuran' => $sizeL,
                ],
                [
                    'id_user' => $userIds[1],
                    'id_periode' => $aktifId,
                    'id_paket' => $paketIds[1],
                    'id_kaos' => $kaosIds[1],
                    'pilihan_kelompok' => 'Dosen dan Tenaga Kependidikan DTEDI dipisah',
                    'waktu_submit' => now()->subHours(2),
                    'ukuran' => $sizeM,
                ],
            ];

            // Semua user dummy punya riwayat di periode selesai (Outing DTEDI 2025)
            foreach ($userIds as $idx => $uid) {
                $sampleVotes[] = [
                    'id_user' => $uid,
                    'id_periode' => $selesaiId,
                    'id_paket' => $paketIds[0],
                    'id_kaos' => $kaosIds[0],
                    'pilihan_kelompok' => 'Dosen dan Tenaga Kependidikan DTEDI digabung',
                    'waktu_submit' => now()->subMonths(5)->subDays($idx + 1),
                    'ukuran' => $idx % 2 === 0 ? $sizeL : $sizeM,
                ];
            }

            foreach ($sampleVotes as $v) {
                $existingVote = DB::table('partisipasi')
                    ->where('id_user', $v['id_user'])
                    ->where('id_periode', $v['id_periode'])
                    ->first();

                if ($existingVote) {
                    $voteId = $existingVote->id_vote;
                } else {
                    $voteId = DB::table('partisipasi')->insertGetId([
                        'id_user' => $v['id_user'],
                        'id_periode' => $v['id_periode'],
                        'id_paket' => $v['id_paket'],
                        'id_kaos' => $v['id_kaos'],
                        'pilihan_kelompok' => $v['pilihan_kelompok'],
                        'waktu_submit' => $v['waktu_submit'],
                    ]);
                }

                DB::table('detail_ukuran_vote')->insertOrIgnore([
                    'id_vote' => $voteId,
                    'id_ukuran' => $v['ukuran'],
                    'jumlah' => 1,
                ]);
            }
        }

        // Notifikasi untuk semua user
        $allUsers = DB::table('users')->pluck('id_user');
        foreach ($allUsers as $uid) {
            $exists = DB::table('notifikasi')
                ->where('id_user', $uid)
                ->where('judul', 'Polling Baru Telah Dibuka!')
                ->exists();
            if (!$exists) {
                DB::table('notifikasi')->insert([
                    'id_user' => $uid,
                    'judul' => 'Polling Baru Telah Dibuka!',
                    'pesan' => 'Periode voting Family Gathering DTEDI 2026 sudah aktif. Yuk pilih destinasi dan desain kaos favoritmu!',
                    'link' => '/voting',
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
