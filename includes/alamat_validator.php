<?php

/**
 * Normalisasi teks wilayah/alamat untuk pencocokan kata kunci yang toleran terhadap tanda baca dan huruf besar-kecil.
 */
function normalisasi_teks_wilayah(string $text): string
{
    $lower = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    $clean = preg_replace('/[^a-z0-9\s]/', ' ', $lower);
    $collapsed = preg_replace('/\s+/', ' ', (string)$clean);
    return trim((string)$collapsed);
}

/**
 * Daftar kelompok wilayah Indonesia (provinsi, kota/kabupaten, dan wilayah populer),
 * diurutkan dari frasa multi-kata spesifik ke istilah umum agar pencocokan tidak tumpang tindih.
 *
 * @return array<int, array{label: string, terms: string[]}>
 */
function get_wilayah_konflik_groups(): array
{
    return [
        ['label' => 'Jakarta Pusat', 'terms' => ['jakarta pusat', 'jakpus']],
        ['label' => 'Jakarta Utara', 'terms' => ['jakarta utara', 'jakut']],
        ['label' => 'Jakarta Barat', 'terms' => ['jakarta barat', 'jakbar']],
        ['label' => 'Jakarta Selatan', 'terms' => ['jakarta selatan', 'jaksel']],
        ['label' => 'Jakarta Timur', 'terms' => ['jakarta timur', 'jaktim']],
        ['label' => 'Kepulauan Seribu', 'terms' => ['kepulauan seribu']],
        ['label' => 'Tangerang Selatan', 'terms' => ['tangerang selatan', 'tangsel']],
        ['label' => 'Bandung Barat', 'terms' => ['bandung barat']],
        ['label' => 'Bandar Lampung', 'terms' => ['bandar lampung']],
        ['label' => 'Lampung Tengah', 'terms' => ['lampung tengah']],
        ['label' => 'Lampung Selatan', 'terms' => ['lampung selatan']],
        ['label' => 'Lampung Utara', 'terms' => ['lampung utara']],
        ['label' => 'Lampung Timur', 'terms' => ['lampung timur']],
        ['label' => 'Lampung Barat', 'terms' => ['lampung barat']],
        ['label' => 'Jawa Timur', 'terms' => ['jawa timur', 'jatim']],
        ['label' => 'Jawa Tengah', 'terms' => ['jawa tengah', 'jateng']],
        ['label' => 'Jawa Barat', 'terms' => ['jawa barat', 'jabar']],
        ['label' => 'Yogyakarta', 'terms' => ['di yogyakarta', 'yogyakarta', 'jogjakarta', 'jogja', 'yogya', 'diy']],
        ['label' => 'Banda Aceh', 'terms' => ['banda aceh']],
        ['label' => 'Kota Batu', 'terms' => ['kota batu']],
        ['label' => 'Pematangsiantar', 'terms' => ['pematangsiantar', 'pematang siantar']],
        ['label' => 'Padang Panjang', 'terms' => ['padang panjang']],
        ['label' => 'Tanjungpinang', 'terms' => ['tanjungpinang', 'tanjung pinang']],
        ['label' => 'Pangkalpinang', 'terms' => ['pangkalpinang', 'pangkal pinang']],
        ['label' => 'Palangkaraya', 'terms' => ['palangkaraya', 'palangka raya']],
        ['label' => 'Sumatera Utara', 'terms' => ['sumatera utara', 'sumut']],
        ['label' => 'Sumatera Barat', 'terms' => ['sumatera barat', 'sumbar']],
        ['label' => 'Sumatera Selatan', 'terms' => ['sumatera selatan', 'sumsel']],
        ['label' => 'Kalimantan Barat', 'terms' => ['kalimantan barat', 'kalbar']],
        ['label' => 'Kalimantan Timur', 'terms' => ['kalimantan timur', 'kaltim']],
        ['label' => 'Kalimantan Selatan', 'terms' => ['kalimantan selatan', 'kalsel']],
        ['label' => 'Kalimantan Tengah', 'terms' => ['kalimantan tengah', 'kalteng']],
        ['label' => 'Kalimantan Utara', 'terms' => ['kalimantan utara', 'kaltara']],
        ['label' => 'Sulawesi Selatan', 'terms' => ['sulawesi selatan', 'sulsel']],
        ['label' => 'Sulawesi Utara', 'terms' => ['sulawesi utara', 'sulut']],
        ['label' => 'Sulawesi Tengah', 'terms' => ['sulawesi tengah', 'sulteng']],
        ['label' => 'Sulawesi Tenggara', 'terms' => ['sulawesi tenggara', 'sultra']],
        ['label' => 'Nusa Tenggara Barat', 'terms' => ['nusa tenggara barat', 'ntb']],
        ['label' => 'Nusa Tenggara Timur', 'terms' => ['nusa tenggara timur', 'ntt']],
        ['label' => 'Bangka Belitung', 'terms' => ['bangka belitung']],
        ['label' => 'Kepulauan Riau', 'terms' => ['kepulauan riau', 'kepri']],
        ['label' => 'Jakarta', 'terms' => ['dki jakarta', 'jakarta', 'jkt']],

        ['label' => 'Kamal', 'terms' => ['kamal']],
        ['label' => 'Bangkalan', 'terms' => ['bangkalan']],
        ['label' => 'Sampang', 'terms' => ['sampang']],
        ['label' => 'Pamekasan', 'terms' => ['pamekasan']],
        ['label' => 'Sumenep', 'terms' => ['sumenep']],
        ['label' => 'Surabaya', 'terms' => ['surabaya', 'sby']],
        ['label' => 'Sidoarjo', 'terms' => ['sidoarjo', 'sda']],
        ['label' => 'Gresik', 'terms' => ['gresik']],
        ['label' => 'Lamongan', 'terms' => ['lamongan']],
        ['label' => 'Mojokerto', 'terms' => ['mojokerto']],
        ['label' => 'Pasuruan', 'terms' => ['pasuruan']],
        ['label' => 'Probolinggo', 'terms' => ['probolinggo']],
        ['label' => 'Malang', 'terms' => ['malang']],
        ['label' => 'Kediri', 'terms' => ['kediri']],
        ['label' => 'Blitar', 'terms' => ['blitar']],
        ['label' => 'Tulungagung', 'terms' => ['tulungagung']],
        ['label' => 'Madiun', 'terms' => ['madiun']],
        ['label' => 'Jember', 'terms' => ['jember']],
        ['label' => 'Banyuwangi', 'terms' => ['banyuwangi']],
        ['label' => 'Lumajang', 'terms' => ['lumajang']],
        ['label' => 'Tuban', 'terms' => ['tuban']],
        ['label' => 'Bojonegoro', 'terms' => ['bojonegoro']],
        ['label' => 'Nganjuk', 'terms' => ['nganjuk']],
        ['label' => 'Ponorogo', 'terms' => ['ponorogo']],
        ['label' => 'Jombang', 'terms' => ['jombang']],

        ['label' => 'Bandung', 'terms' => ['bandung', 'bdg']],
        ['label' => 'Bekasi', 'terms' => ['bekasi']],
        ['label' => 'Depok', 'terms' => ['depok']],
        ['label' => 'Bogor', 'terms' => ['bogor']],
        ['label' => 'Tangerang', 'terms' => ['tangerang']],
        ['label' => 'Serang', 'terms' => ['serang']],
        ['label' => 'Cilegon', 'terms' => ['cilegon']],
        ['label' => 'Karawang', 'terms' => ['karawang']],
        ['label' => 'Cikarang', 'terms' => ['cikarang']],
        ['label' => 'Cimahi', 'terms' => ['cimahi']],
        ['label' => 'Sukabumi', 'terms' => ['sukabumi']],
        ['label' => 'Cianjur', 'terms' => ['cianjur']],
        ['label' => 'Garut', 'terms' => ['garut']],
        ['label' => 'Tasikmalaya', 'terms' => ['tasikmalaya']],
        ['label' => 'Cirebon', 'terms' => ['cirebon']],
        ['label' => 'Subang', 'terms' => ['subang']],
        ['label' => 'Purwakarta', 'terms' => ['purwakarta']],

        ['label' => 'Semarang', 'terms' => ['semarang']],
        ['label' => 'Surakarta / Solo', 'terms' => ['surakarta', 'solo']],
        ['label' => 'Magelang', 'terms' => ['magelang']],
        ['label' => 'Salatiga', 'terms' => ['salatiga']],
        ['label' => 'Pekalongan', 'terms' => ['pekalongan']],
        ['label' => 'Tegal', 'terms' => ['tegal']],
        ['label' => 'Purwokerto', 'terms' => ['purwokerto']],
        ['label' => 'Banyumas', 'terms' => ['banyumas']],
        ['label' => 'Cilacap', 'terms' => ['cilacap']],
        ['label' => 'Kebumen', 'terms' => ['kebumen']],
        ['label' => 'Klaten', 'terms' => ['klaten']],
        ['label' => 'Boyolali', 'terms' => ['boyolali']],
        ['label' => 'Sukoharjo', 'terms' => ['sukoharjo']],
        ['label' => 'Karanganyar', 'terms' => ['karanganyar']],
        ['label' => 'Sragen', 'terms' => ['sragen']],
        ['label' => 'Wonogiri', 'terms' => ['wonogiri']],
        ['label' => 'Kudus', 'terms' => ['kudus']],
        ['label' => 'Pati', 'terms' => ['pati']],
        ['label' => 'Jepara', 'terms' => ['jepara']],
        ['label' => 'Rembang', 'terms' => ['rembang']],
        ['label' => 'Sleman', 'terms' => ['sleman']],
        ['label' => 'Bantul', 'terms' => ['bantul']],

        ['label' => 'Bali', 'terms' => ['bali']],
        ['label' => 'Denpasar', 'terms' => ['denpasar']],
        ['label' => 'Badung', 'terms' => ['badung']],
        ['label' => 'Gianyar', 'terms' => ['gianyar']],
        ['label' => 'Banten', 'terms' => ['banten']],
        ['label' => 'Lampung', 'terms' => ['lampung']],
        ['label' => 'Aceh', 'terms' => ['aceh']],
        ['label' => 'Riau', 'terms' => ['riau']],
        ['label' => 'Jambi', 'terms' => ['jambi']],
        ['label' => 'Bengkulu', 'terms' => ['bengkulu']],
        ['label' => 'Gorontalo', 'terms' => ['gorontalo']],
        ['label' => 'Maluku', 'terms' => ['maluku']],
        ['label' => 'Papua', 'terms' => ['papua']],

        ['label' => 'Medan', 'terms' => ['medan']],
        ['label' => 'Binjai', 'terms' => ['binjai']],
        ['label' => 'Padang', 'terms' => ['padang']],
        ['label' => 'Bukittinggi', 'terms' => ['bukittinggi']],
        ['label' => 'Pekanbaru', 'terms' => ['pekanbaru']],
        ['label' => 'Dumai', 'terms' => ['dumai']],
        ['label' => 'Batam', 'terms' => ['batam']],
        ['label' => 'Palembang', 'terms' => ['palembang']],
        ['label' => 'Lubuklinggau', 'terms' => ['lubuklinggau']],
        ['label' => 'Pontianak', 'terms' => ['pontianak']],
        ['label' => 'Singkawang', 'terms' => ['singkawang']],
        ['label' => 'Banjarmasin', 'terms' => ['banjarmasin']],
        ['label' => 'Banjarbaru', 'terms' => ['banjarbaru']],
        ['label' => 'Samarinda', 'terms' => ['samarinda']],
        ['label' => 'Balikpapan', 'terms' => ['balikpapan']],
        ['label' => 'Bontang', 'terms' => ['bontang']],
        ['label' => 'Tarakan', 'terms' => ['tarakan']],
        ['label' => 'Makassar', 'terms' => ['makassar']],
        ['label' => 'Parepare', 'terms' => ['parepare']],
        ['label' => 'Palopo', 'terms' => ['palopo']],
        ['label' => 'Gowa', 'terms' => ['gowa']],
        ['label' => 'Maros', 'terms' => ['maros']],
        ['label' => 'Manado', 'terms' => ['manado']],
        ['label' => 'Bitung', 'terms' => ['bitung']],
        ['label' => 'Tomohon', 'terms' => ['tomohon']],
        ['label' => 'Palu', 'terms' => ['palu']],
        ['label' => 'Kendari', 'terms' => ['kendari']],
        ['label' => 'Mataram', 'terms' => ['mataram']],
        ['label' => 'Kupang', 'terms' => ['kupang']],
        ['label' => 'Ambon', 'terms' => ['ambon']],
        ['label' => 'Ternate', 'terms' => ['ternate']],
        ['label' => 'Jayapura', 'terms' => ['jayapura']],
        ['label' => 'Sorong', 'terms' => ['sorong']],
    ];
}

/**
 * Awalan nama jalan/perumahan yang mengecualikan nama kota tepat setelahnya (mis. "Jl. Bandung No. 5").
 *
 * @return string[]
 */
function get_wilayah_awalan_jalan(): array
{
    return ['jl', 'jalan', 'jln', 'gg', 'gang', 'perum', 'perumahan', 'komp', 'komplek', 'kompleks', 'cluster'];
}

/**
 * Meringkas label panjang RajaOngkir (mis. "SURABAYA BARU, BANDAR SURABAYA, LAMPUNG TENGAH, LAMPUNG, 34159")
 * menjadi format ringkas "Bandar Surabaya, Lampung Tengah" agar jelas dan tidak kepanjangan di UI/popup.
 */
function ringkas_label_tujuan_wilayah(string $destinationLabel): string
{
    $rawParts = array_values(array_filter(
        array_map(static fn($p) => trim((string)$p), explode(',', $destinationLabel)),
        static fn($p) => $p !== '' && preg_match('/^\d{4,6}$/', $p) !== 1
    ));

    if (count($rawParts) === 0) {
        return trim($destinationLabel);
    }

    if (count($rawParts) >= 4) {
        $picked = [$rawParts[1], $rawParts[2]];
    } elseif (count($rawParts) >= 2) {
        $picked = [$rawParts[0], $rawParts[1]];
    } else {
        $picked = [$rawParts[0]];
    }

    $picked = array_values(array_unique($picked, SORT_STRING));
    $formatted = array_map(static function (string $part): string {
        $lower = function_exists('mb_strtolower') ? mb_strtolower($part, 'UTF-8') : strtolower($part);
        $title = function_exists('mb_convert_case') ? mb_convert_case($lower, MB_CASE_TITLE, 'UTF-8') : ucwords($lower);
        return (string)preg_replace(['/\bDki\b/', '/\bDi\b/'], ['DKI', 'DI'], $title);
    }, $picked);

    return implode(', ', $formatted);
}

/**
 * Memeriksa apakah detail alamat menyebut wilayah/kota yang bertentangan dengan label wilayah tujuan RajaOngkir.
 * Mengembalikan pesan error berbahasa Indonesia jika terjadi konflik, atau null jika aman/sesuai.
 */
function cek_konflik_wilayah_alamat(string $alamat, string $destinationLabel): ?string
{
    $normAlamat = normalisasi_teks_wilayah($alamat);
    $normTujuan = normalisasi_teks_wilayah($destinationLabel);

    if ($normAlamat === '' || $normTujuan === '') {
        return null;
    }

    $awalanJalan = get_wilayah_awalan_jalan();
    $awalanAlternation = implode('|', array_map(static fn($w) => preg_quote($w, '/'), $awalanJalan));
    $workingAlamat = $normAlamat;

    foreach (get_wilayah_konflik_groups() as $group) {
        $termsPattern = implode('|', array_map(static fn($t) => preg_quote($t, '/'), $group['terms']));
        if ($termsPattern === '') {
            continue;
        }

        if (!preg_match_all('/\b(?:' . $termsPattern . ')\b/', $workingAlamat, $matches, PREG_OFFSET_CAPTURE)) {
            continue;
        }

        $hasNonStreetMention = false;
        foreach ($matches[0] as [$matchedText, $offset]) {
            $before = rtrim(substr($workingAlamat, 0, (int)$offset));
            if ($before !== '' && preg_match('/\b(?:' . $awalanAlternation . ')$/', $before) === 1) {
                continue;
            }
            $hasNonStreetMention = true;
            break;
        }

        if (!$hasNonStreetMention) {
            continue;
        }

        // Mask span yang sudah diproses agar istilah induk tidak memicu ulang frasa multi-kata (mis. Jakarta Selatan -> Jakarta)
        foreach ($matches[0] as [$matchedText, $offset]) {
            $len = strlen($matchedText);
            $workingAlamat = substr_replace($workingAlamat, str_repeat(' ', $len), (int)$offset, $len);
        }

        $isMatchTujuan = preg_match('/\b(?:' . $termsPattern . ')\b/', $normTujuan) === 1;
        if (!$isMatchTujuan) {
            $tujuanRingkas = ringkas_label_tujuan_wilayah($destinationLabel);
            return sprintf(
                "Detail alamat menyebut %s, berbeda dengan tujuan (%s).",
                $group['label'],
                $tujuanRingkas
            );
        }
    }

    return null;
}

