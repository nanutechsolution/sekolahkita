<?php

use App\Imports\StudentImport;
use App\Models\Student;
use App\Support\TenantContext;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function writeStudentWorkbook(array $rows): string
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(array_merge(
        [['nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'nama_orang_tua', 'hp_orang_tua', 'email_orang_tua', 'nama_kelas', 'persetujuan', 'nama_wali_persetujuan']],
        $rows
    ));

    $path = storage_path('app/test-import-'.uniqid().'.xlsx');
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

test('impor: baris valid masuk, baris salah ditolak dengan pesan per baris dan kolom', function () {
    $ctx = makeSchoolContext();

    $path = writeStudentWorkbook([
        // row 2 valid
        ['2001', '9001', 'Siswa Impor Satu', 'L', 'Jakarta', '2014-01-15', 'Jl. A', 'Ortu Satu', '081200000001', '', 'VII-A', 'ya', 'Ortu Satu'],
        // row 3: nama kosong + NISN dobel dengan baris 2
        ['2002', '9001', '', 'X', 'Jakarta', 'bukan-tanggal', 'Jl. B', 'Ortu Dua', 'teleponjelek', '', 'VII-A', 'ya', 'Ortu Dua'],
        // row 4: tanpa persetujuan orang tua
        ['2003', '9003', 'Siswa Tanpa Izin', 'P', 'Depok', '2014-02-01', 'Jl. C', 'Ortu Tiga', '081200000003', '', 'VII-A', 'tidak', ''],
        // row 5: kelas tidak ada
        ['2004', '9004', 'Siswa Kelas Salah', 'P', 'Depok', '2014-03-01', 'Jl. D', 'Ortu Empat', '081200000004', '', 'KELAS-HILANG', 'ya', 'Ortu Empat'],
        // row 6 valid
        ['2005', '9005', 'Siswa Impor Dua', 'P', 'Bogor', '2014-04-01', 'Jl. E', 'Ortu Lima', '081200000005', '', 'VII-B', 'ya', 'Ortu Lima'],
    ]);

    $import = new StudentImport($ctx['school'], $ctx['year']->id);
    TenantContext::run($ctx['foundation']->id, $ctx['school']->id, function () use ($import, $path) {
        Excel::import($import, $path);
    });
    @unlink($path);

    expect($import->imported)->toBe(2);

    // Valid rows exist with consent records
    $one = Student::withoutGlobalScopes()->where('nisn', '9001')->first();
    expect($one)->not->toBeNull()
        ->and($one->hasParentalConsent())->toBeTrue()
        ->and(Student::withoutGlobalScopes()->where('nisn', '9005')->exists())->toBeTrue();

    // Invalid rows were NOT saved
    expect(Student::withoutGlobalScopes()->where('nisn', '9003')->exists())->toBeFalse()
        ->and(Student::withoutGlobalScopes()->where('nisn', '9004')->exists())->toBeFalse();

    // Clear per-row errors
    $fieldsByRow = collect($import->errors)->groupBy('row')->map->pluck('field')->toArray();
    expect($fieldsByRow)->toHaveKeys([3, 4, 5])
        ->and($fieldsByRow[3])->toContain('nama')
        ->and($fieldsByRow[3])->toContain('nisn')
        ->and($fieldsByRow[3])->toContain('jenis_kelamin')
        ->and($fieldsByRow[3])->toContain('tanggal_lahir')
        ->and($fieldsByRow[4])->toContain('persetujuan')
        ->and($fieldsByRow[5])->toContain('nama_kelas');

    foreach ($import->errors as $error) {
        expect($error['message'])->not->toBeEmpty();
    }
});

test('impor lewat HTTP sebagai operator menyimpan dan melaporkan hasil', function () {
    $ctx = makeSchoolContext();
    $path = writeStudentWorkbook([
        ['3001', '9101', 'Siswa HTTP', 'L', 'Jakarta', '2014-01-15', '', 'Ortu HTTP', '081200000009', '', 'VII-A', 'ya', 'Ortu HTTP'],
    ]);

    $file = new \Illuminate\Http\UploadedFile($path, 'siswa.xlsx', null, null, true);

    $this->actingAs($ctx['operator'])
        ->post(route('staff.import.store'), ['file' => $file, 'academic_year_id' => $ctx['year']->id])
        ->assertRedirect();

    expect(Student::withoutGlobalScopes()->where('nisn', '9101')->exists())->toBeTrue();

    @unlink($path);
});
