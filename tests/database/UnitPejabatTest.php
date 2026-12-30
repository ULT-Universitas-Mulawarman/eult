<?php

use App\Libraries\Enkripsi;
use App\Models\ModelTicketing;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Verifikasi alur ubah data pejabat penandatangan melalui Master Unit (/unit).
 *
 * Memastikan admin dapat menambah dan memperbarui data pejabat (jabatan, nama,
 * NIP, golongan, dan status tampil di Hak Akses Unit) langsung dari aplikasi,
 * perubahan terbaca oleh alur penandatanganan surat (getTicketAssign), serta
 * input berbahaya seperti titik koma (;) ditolak.
 *
 * @internal
 */
final class UnitPejabatTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $koneksi;

    private Enkripsi $enkripsi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->koneksi  = \Config\Database::connect('default');
        $this->enkripsi = new Enkripsi();

        self::assertTrue($this->koneksi->tableExists('s_unit'), 'Tabel s_unit wajib tersedia pada database uji.');
    }

    /**
     * @return array<string, mixed>
     */
    private function sesiAdmin(): array
    {
        return ['logged_in' => [
            'susrNama'           => 'staf_uji_unit',
            'susrSgroupNama'     => 'ADMIN',
            'susrSgroupNama_ori' => 'ADMIN',
            'susrProfil'         => 'Staf Uji Master Unit',
        ]];
    }

    public function testDaftarDanFormUnitMerenderPejabatDanMenolakKunciRusak(): void
    {
        $halamanIndex = $this->withSession($this->sesiAdmin())->get('unit');
        $halamanIndex->assertStatus(200);
        $bodyIndex = $halamanIndex->getBody();
        self::assertStringContainsString('Pejabat Penandatangan', $bodyIndex);
        self::assertStringContainsString('Bidang Akademik', $bodyIndex);
        self::assertStringNotContainsString('Undefined array key', $bodyIndex);

        $halamanCreate = $this->withSession($this->sesiAdmin())->get('unit/create');
        $halamanCreate->assertStatus(200);
        self::assertStringContainsString('name="unitPejabatNama"', $halamanCreate->getBody());
        self::assertStringContainsString('name="unitPejabatNIP"', $halamanCreate->getBody());
        self::assertStringContainsString('name="unitPejabatJabatan"', $halamanCreate->getBody());

        $halamanKunciRusak = $this->withSession($this->sesiAdmin())->get('unit/update/KUNCI-RUSAK-TIDAK-VALID');
        $halamanKunciRusak->assertStatus(200);
        self::assertStringContainsString('name="unitIdOld" value=""', $halamanKunciRusak->getBody());
    }

    public function testCreateUpdateDanValidasiPejabatUnitLewatAplikasi(): void
    {
        $kodeUji = 'ZZ9988';

        // Bersihkan sisa uji sebelumnya bila ada
        $this->koneksi->table('s_unit')->where('unitKode', $kodeUji)->delete();

        try {
            // 1. Create unit baru lengkap dengan data pejabat penandatangan
            $hasilCreate = $this->withSession($this->sesiAdmin())
                ->withBodyFormat('form')
                ->post('unit/save', [
                    csrf_token()         => csrf_hash(),
                    'unitIdOld'          => '',
                    'unitKode'           => ' ' . $kodeUji . ' ',
                    'unitNama'           => ' Unit Uji Pejabat ',
                    'unitDisplay'        => '1',
                    'unitPejabatJabatan' => ' Plt. Wakil Rektor Bidang Akademik ',
                    'unitPejabatNama'    => ' Prof. Dr. Pejabat Uji, M.Si ',
                    'unitPejabatNIP'     => ' 197501012000011009 ',
                    'unitPejabatGol'     => ' IV/c ',
                ]);

            $jsonCreate = json_decode($hasilCreate->getJSON(), true);
            self::assertSame('success', $jsonCreate['status'] ?? null, 'Create unit dengan data pejabat harus berhasil.');

            $baris = $this->koneksi->table('s_unit')->where('unitKode', $kodeUji)->get()->getRowArray();
            self::assertIsArray($baris);
            self::assertSame($kodeUji, $baris['unitKode']);
            self::assertSame('Unit Uji Pejabat', $baris['unitNama']);
            self::assertSame('Plt. Wakil Rektor Bidang Akademik', $baris['unitPejabatJabatan']);
            self::assertSame('Prof. Dr. Pejabat Uji, M.Si', $baris['unitPejabatNama']);
            self::assertSame('197501012000011009', $baris['unitPejabatNIP']);
            self::assertSame('IV/c', $baris['unitPejabatGol']);
            self::assertSame('1', (string) $baris['unitDisplay']);

            $unitId = (string) $baris['unitId'];
            $kunci  = (string) $this->enkripsi->encode($unitId);

            // 1b. Tolak create duplikat kode unit (termasuk dengan spasi)
            $hasilCreateDup = $this->withSession($this->sesiAdmin())
                ->withBodyFormat('form')
                ->post('unit/save', [
                    csrf_token() => csrf_hash(),
                    'unitIdOld'  => '',
                    'unitKode'   => ' ' . $kodeUji . ' ',
                    'unitNama'   => 'Unit Duplikat',
                ]);
            $jsonCreateDup = json_decode($hasilCreateDup->getJSON(), true);
            self::assertSame('error', $jsonCreateDup['status'] ?? null);
            self::assertStringContainsString('sudah digunakan', strtolower((string) ($jsonCreateDup['message'] ?? '')));

            // 2. Halaman form edit memuat nilai pejabat yang tersimpan
            $halamanEdit = $this->withSession($this->sesiAdmin())->get('unit/update/' . $kunci);
            $halamanEdit->assertStatus(200);
            $domEdit = new \DOMDocument();
            $prevErr = libxml_use_internal_errors(true);
            $domEdit->loadHTML($halamanEdit->getBody());
            libxml_clear_errors();
            libxml_use_internal_errors($prevErr);
            $xpathEdit = new \DOMXPath($domEdit);

            $ambilVal = static function (string $name) use ($xpathEdit): string {
                $el = $xpathEdit->query('//input[@name="' . $name . '" and @type!="hidden"]')->item(0);

                return $el instanceof \DOMElement ? $el->getAttribute('value') : '';
            };

            self::assertSame('Prof. Dr. Pejabat Uji, M.Si', $ambilVal('unitPejabatNama'));
            self::assertSame('197501012000011009', $ambilVal('unitPejabatNIP'));
            self::assertSame('Plt. Wakil Rektor Bidang Akademik', $ambilVal('unitPejabatJabatan'));

            // 3. Tolak titik koma (;) agar parsing NIP;Jabatan;Nama di form_surat tidak rusak
            $hasilTitikKoma = $this->withSession($this->sesiAdmin())
                ->withBodyFormat('form')
                ->post('unit/save', [
                    csrf_token()         => csrf_hash(),
                    'unitIdOld'          => $unitId,
                    'unitKode'           => $kodeUji,
                    'unitNama'           => 'Unit Uji Pejabat',
                    'unitPejabatJabatan' => 'Jabatan;Ilegal',
                    'unitPejabatNama'    => 'Prof. Dr. Pejabat Uji, M.Si',
                    'unitPejabatNIP'     => '197501012000011009',
                ]);
            $jsonTitikKoma = json_decode($hasilTitikKoma->getJSON(), true);
            self::assertSame('error', $jsonTitikKoma['status'] ?? null);
            self::assertStringContainsString('titik koma', strtolower((string) ($jsonTitikKoma['message'] ?? '')));

            // 4. Update pejabat penandatangan dan verifikasi terbaca oleh ModelTicketing::getTicketAssign()
            $hasilUpdate = $this->withSession($this->sesiAdmin())
                ->withBodyFormat('form')
                ->post('unit/save', [
                    csrf_token()         => csrf_hash(),
                    'unitIdOld'          => $unitId,
                    'unitKode'           => $kodeUji,
                    'unitNama'           => 'Unit Uji Pejabat Baru',
                    'unitDisplay'        => '0',
                    'unitPejabatJabatan' => 'Wakil Rektor Bidang Akademik',
                    'unitPejabatNama'    => 'Prof. Dr. Pengganti Resmi, M.Sc',
                    'unitPejabatNIP'     => '197802022005011002',
                    'unitPejabatGol'     => '',
                ]);

            $jsonUpdate = json_decode($hasilUpdate->getJSON(), true);
            self::assertSame('success', $jsonUpdate['status'] ?? null, 'Update pejabat unit harus berhasil.');

            $barisBaru = $this->koneksi->table('s_unit')->where('unitId', $unitId)->get()->getRowArray();
            self::assertSame('Unit Uji Pejabat Baru', $barisBaru['unitNama']);
            self::assertSame('Wakil Rektor Bidang Akademik', $barisBaru['unitPejabatJabatan']);
            self::assertSame('Prof. Dr. Pengganti Resmi, M.Sc', $barisBaru['unitPejabatNama']);
            self::assertSame('197802022005011002', $barisBaru['unitPejabatNIP']);
            self::assertNull($barisBaru['unitPejabatGol']);
            self::assertNull($barisBaru['unitDisplay']);

            $tiketModel = new ModelTicketing();
            $pekerja    = $tiketModel->getTicketAssign('s_unit', ['unitId' => $unitId]);
            self::assertIsArray($pekerja);
            self::assertSame('Prof. Dr. Pengganti Resmi, M.Sc', $pekerja['unitPejabatNama']);
            self::assertSame('197802022005011002', $pekerja['unitPejabatNIP']);
            self::assertSame('Wakil Rektor Bidang Akademik', $pekerja['unitPejabatJabatan']);

            // 5. Tolak duplikasi unitKode milik unit lain saat update
            $unitLain = $this->koneksi->table('s_unit')->select('unitKode')->where('unitId <>', $unitId)->limit(1)->get()->getRowArray();
            self::assertIsArray($unitLain);

            $hasilDuplikat = $this->withSession($this->sesiAdmin())
                ->withBodyFormat('form')
                ->post('unit/save', [
                    csrf_token() => csrf_hash(),
                    'unitIdOld'  => $unitId,
                    'unitKode'   => (string) $unitLain['unitKode'],
                    'unitNama'   => 'Unit Uji Pejabat Baru',
                ]);
            $jsonDuplikat = json_decode($hasilDuplikat->getJSON(), true);
            self::assertSame('error', $jsonDuplikat['status'] ?? null);
            self::assertStringContainsString('sudah digunakan', strtolower((string) ($jsonDuplikat['message'] ?? '')));
        } finally {
            $this->koneksi->table('s_unit')->where('unitKode', $kodeUji)->delete();
        }
    }
}
