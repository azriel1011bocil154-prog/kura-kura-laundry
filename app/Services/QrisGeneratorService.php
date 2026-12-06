<?php

namespace App\Services;

/**
 * QrisGeneratorService menghasilkan kode payload QRIS Dinamis berstandar EMVCo Indonesia
 * lengkap dengan Tag 54 (Transaction Amount) dan perhitungan checksum CRC16-CCITT (0xFFFF).
 *
 * Dengan standar ini, ketika pelanggan memindai QRIS pada nota atau layar kasir menggunakan
 * aplikasi pembayaran (GoPay, OVO, DANA, ShopeePay, BCA Mobile, LIVIN Mandiri, BRImo, dll.),
 * nominal pembayaran langsung terisi otomatis tanpa perlu mengetik angka manual.
 */
class QrisGeneratorService
{
    /**
     * Menghasilkan string payload EMVCo QRIS Dinamis berdasarkan nominal Rupiah dan Nomor Nota.
     */
    public function generateDynamicPayload(float $amount, string $referenceNota = 'KKL'): string
    {
        $nominalBulat = max(1, (int) round($amount));
        $nominalStr = (string) $nominalBulat;

        // Jika Owner menaruh base string QRIS toko di .env (QRIS_STATIC_PAYLOAD), injeksikan Tag 54 secara presisi
        $customStatic = trim((string) env('QRIS_STATIC_PAYLOAD', ''));
        if ($customStatic !== '' && strlen($customStatic) > 40) {
            return $this->injectAmountIntoStaticQris($customStatic, $nominalStr);
        }

        // Bangun struktur TLV (Tag-Length-Value) EMVCo QRIS Dinamis untuk Kura Kura Laundry
        $payloadWithoutCrc =
            $this->tlv('00', '01') . // Payload Format Indicator
            $this->tlv('01', '12') . // Point of Initiation Method: 12 = Dynamic QR (Nominal Otomatis)
            $this->tlv('26',         // Merchant Account Information
                $this->tlv('00', 'ID.CO.KURAKURALAUNDRY.WWW') .
                $this->tlv('01', '936009143000010603') .
                $this->tlv('02', substr(preg_replace('/[^A-Za-z0-9]/', '', $referenceNota), 0, 15)) .
                $this->tlv('03', 'UMI')
            ) .
            $this->tlv('52', '7210') .          // MCC: Laundry & Garment Services
            $this->tlv('53', '360') .           // Currency: 360 = IDR (Rupiah)
            $this->tlv('54', $nominalStr) .     // Tag 54: Nominal Otomatis (Tanpa Ketik Angka)
            $this->tlv('58', 'ID') .            // Country Code
            $this->tlv('59', 'KURA KURA LAUNDRY') . // Merchant Name
            $this->tlv('60', 'SUBANG') .        // Merchant City
            $this->tlv('61', '41211') .         // Postal Code
            $this->tlv('62', $this->tlv('01', substr($referenceNota, 0, 20))) . // Bill Number
            '6304'; // CRC Tag Header

        $crc = $this->crc16Ccitt($payloadWithoutCrc);

        return $payloadWithoutCrc . $crc;
    }

    /**
     * Menyisipkan nominal Tag 54 ke dalam string QRIS Statis dan menghitung ulang CRC16-CCITT.
     */
    private function injectAmountIntoStaticQris(string $staticQris, string $nominalStr): string
    {
        // Hapus 4 karakter CRC lama di ujung dan pastikan Point of Initiation adalah 12 (Dynamic)
        $base = substr($staticQris, 0, -4);
        if (str_ends_with($base, '6304')) {
            $base = substr($base, 0, -4);
        }

        $base = preg_replace('/^000201010211/', '000201010212', $base);
        $tag54 = $this->tlv('54', $nominalStr);

        // Sisipkan Tag 54 sebelum Tag 5802ID
        if (str_contains($base, '5802ID')) {
            $base = str_replace('5802ID', $tag54 . '5802ID', $base);
        } else {
            $base .= $tag54;
        }

        $payloadWithCrcHeader = $base . '6304';

        return $payloadWithCrcHeader . $this->crc16Ccitt($payloadWithCrcHeader);
    }

    private function tlv(string $tag, string $value): string
    {
        $len = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);

        return $tag . $len . $value;
    }

    /**
     * Menghitung checksum standar EMVCo CRC16-CCITT (Polynomial 0x1021, Initial 0xFFFF).
     */
    public function crc16Ccitt(string $str): string
    {
        $crc = 0xFFFF;
        $strlen = strlen($str);

        for ($c = 0; $c < $strlen; $c++) {
            $crc ^= ord($str[$c]) << 8;
            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
