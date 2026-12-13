<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'nama_orang_tua', 'hp_orang_tua', 'email_orang_tua', 'nama_kelas', 'persetujuan', 'nama_wali_persetujuan'];
    }

    public function array(): array
    {
        return [
            ['1001', '1234567890', 'Contoh Siswa', 'L', 'Jakarta', '2014-01-15', 'Jl. Merdeka No. 1', 'Orang Tua Contoh', '081234567890', 'ortu@contoh.id', 'VII-A', 'ya', 'Orang Tua Contoh'],
        ];
    }
}
