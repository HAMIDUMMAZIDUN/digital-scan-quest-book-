<?php

namespace App\Imports;

use App\Models\Guest;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GuestsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // LOGIKA PINTAR: Mencari berbagai kemungkinan nama kolom.
        // Catatan: Nama kolom dari file Export adalah 'Nama_Tamu', 'Jumlah_Pax', 'Undangan_Online_(No._Urut)', 'Undangan_Fisik_(No._Urut)'
        // Laravel Excel akan mengkonversi header ini menjadi slug/snake_case.
        
        $name = $row['nama_tamu'] ?? $row['name'] ?? $row['nama'] ?? null;

        if (!$name) {
            return null;
        }

        $pax = $row['jumlah_pax'] ?? $row['pax'] ?? 1;
        
        // Cek Kolom Undangan Online (dari export: Undangan_Online_(No._Urut))
        // Jika nilainya angka > 0, dianggap TRUE.
        $online_header = 'undangan_online_no_urut';
        $online_value = $row[$online_header] ?? false;
        $is_online = (int)$online_value > 0;
        
        // Cek Kolom Undangan Fisik (dari export: Undangan_Fisik_(No._Urut))
        $fisik_header = 'undangan_fisik_no_urut';
        $fisik_value = $row[$fisik_header] ?? false;
        $is_fisik = (int)$fisik_value > 0;


        // Cek Kolom VIP (Logika Agresif)
        $is_vip = 0;
        foreach ($row as $key => $value) {
            $slugKey = strtolower(str_replace([' ', '_', '-'], '', (string)$key));
            if (strpos($slugKey, 'vip') !== false) {
                $val = strtolower(trim((string)$value));
                if ($val === '1' || $val === 'ya' || $val === 'yes' || $val === 'y' || $val === 'vip' || $val === 'true' || (int)$val > 0) {
                    $is_vip = 1;
                    break;
                }
            }
        }

        // SIMPAN KE DATABASE
        $totalPax = $pax;
        $souvenir_quota = $row['jatah_souvenir'] ?? $row['souvenir_quota'] ?? $totalPax;

        return new Guest([
            'user_id'             => Auth::id(), // ID Pemilik Akun (Multi-User)
            'name'                => $name, 
            'pax'                 => $totalPax,
            'pax_online'          => $is_online ? (int)$online_value : 0,
            'pax_physical'        => $is_fisik  ? (int)$fisik_value  : 0,
            'actual_pax'          => 0, // Default 0 (belum hadir)
            'souvenir_pax'        => 0, // Default 0 (belum ambil)
            'souvenir_quota'      => $souvenir_quota,
            'is_online_invited'   => $is_online,
            'is_physical_invited' => $is_fisik,
            'is_vip'              => $is_vip,
        ]);
    }
}