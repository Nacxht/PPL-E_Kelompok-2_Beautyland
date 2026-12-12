<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/alamat_validator.php';

$pass = 0;
$fail = 0;

function assertValid(string $label, ?string $actual, bool $expectConflict): void
{
    global $pass, $fail;
    $hasConflict = ($actual !== null);
    if ($hasConflict === $expectConflict) {
        $pass++;
        echo "[PASS] {$label}\n";
    } else {
        $fail++;
        echo "[FAIL] {$label} (actual: " . ($actual ?? 'null') . ")\n";
    }
}

assertValid(
    'Detail alamat murni jalan tanpa menyebut kota lolos',
    cek_konflik_wilayah_alamat('Jl. Melati No. 12, RT 02/RW 03, dekat Masjid', 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'),
    false
);

assertValid(
    'Detail alamat menyebut kecamatan tujuan yang sama lolos',
    cek_konflik_wilayah_alamat('telang, kamal', 'TELANG, KAMAL, BANGKALAN, JAWA TIMUR, 69162'),
    false
);

assertValid(
    'Singkatan provinsi Jatim cocok dengan Jawa Timur',
    cek_konflik_wilayah_alamat('Perum Telang Indah Blok C, Jatim', 'TELANG, KAMAL, BANGKALAN, JAWA TIMUR, 69162'),
    false
);

assertValid(
    'Detail alamat menyebut kota lain (Jakarta saat tujuan Surabaya) ditolak',
    cek_konflik_wilayah_alamat('Jl. Sudirman No. 4, Jakarta', 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'),
    true
);

assertValid(
    'Kasus screenshot: telang, kamal saat tujuan Surabaya Baru Lampung Tengah ditolak',
    cek_konflik_wilayah_alamat('telang, kamal', 'SURABAYA BARU, BANDAR SURABAYA, LAMPUNG TENGAH, LAMPUNG, 34159'),
    true
);

assertValid(
    'Nama jalan yang memakai nama kota (Jl. Bandung No. 5) di Surabaya tidak salah blokir',
    cek_konflik_wilayah_alamat('Jl. Bandung No. 5, RT 01/RW 02', 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'),
    false
);

assertValid(
    'Nama kompleks memakai nama kota (Perum Jakarta Indah) tetap aman, tapi tambahan kota lain di akhir tetap ditolak',
    cek_konflik_wilayah_alamat('Perum Jakarta Indah Blok A, Depok', 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'),
    true
);

assertValid(
    'Sub-wilayah Jakarta Selatan cocok dengan label JAKARTA SELATAN',
    cek_konflik_wilayah_alamat('Jl. Kemang Raya No. 8, Jakarta Selatan', 'BANGKA, MAMPANG PRAPATAN, JAKARTA SELATAN, DKI JAKARTA, 12730'),
    false
);

assertValid(
    'Sub-wilayah bertabrakan dalam satu kota (Jakarta Timur saat tujuan Jakarta Selatan) ditolak',
    cek_konflik_wilayah_alamat('Jl. Kemang Raya No. 8, Jakarta Timur', 'BANGKA, MAMPANG PRAPATAN, JAKARTA SELATAN, DKI JAKARTA, 12730'),
    true
);

assertValid(
    'Alamat mengandung kata biasa batu tidak memicu konflik palsu',
    cek_konflik_wilayah_alamat('Depan Toko Batu Alam No. 9, Dekat Pasar', 'GUBENG, GUBENG, SURABAYA, JAWA TIMUR, 60281'),
    false
);

echo "\nRingkasan: {$pass} lulus, {$fail} gagal.\n";
exit($fail > 0 ? 1 : 0);

