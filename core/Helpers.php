<?php
declare(strict_types=1);

/**
 * Helper Domain SIMPTK Yayasan Wachid Hasyim Surabaya
 * Berisi kalkulasi otomatis sesuai guideline: Masa Kerja, NIY, Tanggal Pensiun, Tanggal Indonesia.
 */
final class Helpers
{
    /**
     * Hitung Masa Kerja dari TMT sampai tanggal acuan (default hari ini).
     * Return: ['years' => int, 'months' => int, 'label' => 'X Tahun Y Bulan']
     */
    public static function hitungMasaKerja(?string $tmt, ?string $asOfDate = null): array
    {
        if (empty($tmt)) {
            return ['years' => 0, 'months' => 0, 'label' => '0 Tahun 0 Bulan'];
        }
        try {
            $start = new DateTimeImmutable($tmt);
            $end   = new DateTimeImmutable($asOfDate ?? 'today');
            if ($end < $start) {
                return ['years' => 0, 'months' => 0, 'label' => '0 Tahun 0 Bulan'];
            }
            $diff = $start->diff($end);
            return [
                'years'  => $diff->y,
                'months' => $diff->m,
                'label'  => "{$diff->y} Tahun {$diff->m} Bulan",
            ];
        } catch (Throwable $e) {
            return ['years' => 0, 'months' => 0, 'label' => '0 Tahun 0 Bulan'];
        }
    }

    /**
     * Generate NIY Otomatis sesuai guideline:
     * - Muncul otomatis HANYA jika masa kerja minimal 1 Tahun 0 Bulan.
     * - Format: 4 Digit Tahun Lahir + 2 Digit Bulan Lahir + 2 Digit Tanggal Lahir
     *         + 4 Digit Tahun TMT + 2 Digit Bulan TMT + 4 Digit Pegawai ID (Nomor Urut).
     */
    public static function generateNiy(?string $tanggalLahir, ?string $tmt, ?string $pegawaiId): ?string
    {
        if (empty($tanggalLahir) || empty($tmt) || empty($pegawaiId)) {
            return null;
        }
        $mk = self::hitungMasaKerja($tmt);
        if ($mk['years'] < 1) {
            return null;
        }
        try {
            $lahir = new DateTimeImmutable($tanggalLahir);
            $mulai = new DateTimeImmutable($tmt);
            $urut  = str_pad(preg_replace('/\D/', '', $pegawaiId), 4, '0', STR_PAD_LEFT);
            $urut  = substr($urut, -4);

            return $lahir->format('Ymd') . $mulai->format('Ym') . $urut;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Hitung Tanggal Pensiun Otomatis:
     * - Guru: 60 Tahun dari Tanggal Lahir
     * - Selain Guru: 58 Tahun dari Tanggal Lahir
     */
    public static function hitungTanggalPensiun(?string $tanggalLahir, bool $isGuru): ?string
    {
        if (empty($tanggalLahir)) {
            return null;
        }
        try {
            $lahir = new DateTimeImmutable($tanggalLahir);
            $usia  = $isGuru ? 60 : 58;
            return $lahir->modify("+{$usia} years")->format('Y-m-d');
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Hitung TST Periodik SK sesuai aturan guideline:
     * Jika seorang PTK memasuki masa pensiun pada periode yang ditetapkan,
     * maka TST adalah sesuai dengan tanggal lahirnya (Guru: 60 th, Selain Guru: 58 th).
     *
     * @return array{tst: string, is_pensiun_adjusted: bool, tanggal_pensiun: ?string}
     */
    public static function hitungTstPeriodik(
        ?string $tanggalLahir,
        bool $isGuru,
        string $periodeMulai,
        string $periodeSelesai
    ): array {
        $tglPensiun = self::hitungTanggalPensiun($tanggalLahir, $isGuru);
        if ($tglPensiun !== null && $tglPensiun >= $periodeMulai && $tglPensiun <= $periodeSelesai) {
            return [
                'tst'                 => $tglPensiun,
                'is_pensiun_adjusted' => true,
                'tanggal_pensiun'     => $tglPensiun,
            ];
        }
        return [
            'tst'                 => $periodeSelesai,
            'is_pensiun_adjusted' => false,
            'tanggal_pensiun'     => $tglPensiun,
        ];
    }

    /**
     * Format Nomor SK dari template + nomor urut.
     * Contoh format: "{NO}/SK-PTK/YWH/VII/2026" -> "001/SK-PTK/YWH/VII/2026"
     * Jika tidak ada {NO}, disisipkan di depan: "001/SK-PTK/YWH/2026"
     */
    public static function formatNomorSk(string $format, int $nomorUrut): string
    {
        $pad = str_pad((string)$nomorUrut, 3, '0', STR_PAD_LEFT);
        $fmt = trim($format);
        if ($fmt === '') {
            return $pad . '/SK/YWH/' . date('Y');
        }
        if (str_contains($fmt, '{NO}')) {
            return str_replace('{NO}', $pad, $fmt);
        }
        return $pad . '/' . ltrim($fmt, '/');
    }

    /**
     * Format tanggal ke bahasa Indonesia (mis. 01 Juli 2026)
     */
    public static function tanggalIndo(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        try {
            $dt = new DateTimeImmutable($date);
            return $dt->format('d') . ' ' . $bulan[(int)$dt->format('n')] . ' ' . $dt->format('Y');
        } catch (Throwable $e) {
            return $date;
        }
    }
}
