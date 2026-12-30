<?php

namespace App\Controllers;

use App\Libraries\Enkripsi;
use App\Models\ModelUnit;

/**
 * Master unit kerja (porting CI3 Unit.php).
 */
class Unit extends BaseController
{
    protected ?string $judul = 'Unit Kerja';

    protected ?string $controllerName = 'unit';

    protected ?string $pathPage = 'pages/unit/';

    private ModelUnit $unit;

    private Enkripsi $enkripsi;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->unit     = new ModelUnit();
        $this->enkripsi = new Enkripsi();
    }

    public function index(): string
    {
        $data               = $this->getMaster($this->pathPage . $this->pageIndex);
        $data['scripts']    = [];
        $data['datas']      = $this->unit->tabelRef('s_unit', [], 'unitKode');
        $data['create_url'] = site_url($this->controllerName . '/create') . '/';
        $data['update_url'] = site_url($this->controllerName . '/update') . '/';
        $data['delete_url'] = site_url($this->controllerName . '/delete') . '/';

        return view($this->template, $data);
    }

    public function create(): string
    {
        $data                = $this->getMaster($this->pathPage . 'form');
        $data['scripts']     = [];
        $data['save_url']    = site_url($this->controllerName . '/save') . '/';
        $data['back_url']    = site_url($this->controllerName);
        $data['status_page'] = 'Create';
        $data['datas']       = false;

        return view($this->template, $data);
    }

    public function update(string $kunci = ''): string
    {
        $terbuka             = $this->enkripsi->decode($kunci);
        $data                = $this->getMaster($this->pathPage . 'form');
        $data['scripts']     = [];
        $data['save_url']    = site_url($this->controllerName . '/save') . '/';
        $data['back_url']    = site_url($this->controllerName);
        $data['status_page'] = 'Update';
        $data['datas']       = (is_string($terbuka) && $terbuka !== '')
            ? $this->unit->ambilSatu('s_unit', ['unitId' => $terbuka])
            : false;

        return view($this->template, $data);
    }

    public function save()
    {
        $idLama = trim((string) $this->request->getPost('unitIdOld'));

        $aturan = [
            'unitKode'           => 'required|max_length[20]',
            'unitNama'           => 'required|max_length[75]',
            'unitPejabatJabatan' => 'permit_empty|max_length[255]',
            'unitPejabatNama'    => 'permit_empty|max_length[255]',
            'unitPejabatNIP'     => 'permit_empty|max_length[255]',
            'unitPejabatGol'     => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($aturan)) {
            $pesanGalat = implode(' ', $this->validator->getErrors());
            eult_message_kirim($pesanGalat !== '' ? $pesanGalat : 'Data unit tidak valid. Periksa kembali isian formulir.', 'error');
        }

        $post     = (array) $this->request->getPost();
        $kodeUnit = trim((string) ($post['unitKode'] ?? ''));
        $namaUnit = trim((string) ($post['unitNama'] ?? ''));

        if ($kodeUnit === '' || $namaUnit === '') {
            eult_message_kirim('Kode unit dan nama unit wajib diisi.', 'error');
        }

        if ($idLama === '') {
            if ($this->unit->ambilSatu('s_unit', ['unitKode' => $kodeUnit]) !== false) {
                eult_message_kirim('Kode unit sudah digunakan oleh unit kerja lain.', 'error');
            }
        } else {
            $unitLama = $this->unit->ambilSatu('s_unit', ['unitId' => $idLama]);
            if ($unitLama === false) {
                eult_message_kirim('Data unit kerja tidak ditemukan.', 'error');
            }

            $duplikat = $this->unit->ambilSatu('s_unit', ['unitKode' => $kodeUnit, 'unitId <>' => $idLama]);
            if ($duplikat !== false) {
                eult_message_kirim('Kode unit sudah digunakan oleh unit kerja lain.', 'error');
            }
        }

        $param = [
            'unitKode' => $kodeUnit,
            'unitNama' => $namaUnit,
        ];

        // Kolom pejabat dipakai dropdown form_surat.php yang memisahkan NIP;Jabatan;Nama
        // dengan karakter titik koma (;), sehingga karakter ';' ditolak agar tidak merusak parsing.
        foreach (['unitPejabatJabatan', 'unitPejabatNama', 'unitPejabatNIP'] as $kolomPejabat) {
            if (array_key_exists($kolomPejabat, $post)) {
                $nilai = trim((string) $post[$kolomPejabat]);
                if (str_contains($nilai, ';')) {
                    eult_message_kirim('Karakter titik koma (;) tidak diperbolehkan pada data pejabat penandatangan.', 'error');
                }
                $param[$kolomPejabat] = $nilai === '' ? null : $nilai;
            }
        }

        if (array_key_exists('unitPejabatGol', $post)) {
            $gol                    = trim((string) $post['unitPejabatGol']);
            $param['unitPejabatGol'] = $gol === '' ? null : $gol;
        }

        if (array_key_exists('unitDisplay', $post)) {
            $param['unitDisplay'] = (string) $post['unitDisplay'] === '1' ? 1 : null;
        }

        $proses = $idLama === ''
            ? $this->unit->tambah('s_unit', $param)
            : $this->unit->ubah('s_unit', $param, ['unitId' => $idLama]);

        if (! empty($proses)) {
            eult_message_kirim($this->judul . ' Berhasil Disimpan', 'success');
        }

        $galat = $this->unit->dbAktif()->error();
        eult_message_kirim($this->judul . ' Gagal Disimpan, ' . ($galat['code'] ?? '') . ': ' . ($galat['message'] ?? ''), 'error');
    }

    public function delete(?string $kunci = null)
    {
        $kunci ??= (string) $this->request->getPost('key');
        $terbuka = $this->enkripsi->decode($kunci);

        // Tolak kunci rusak/kosong sebelum menyentuh query DELETE
        if (! is_string($terbuka) || $terbuka === '') {
            eult_message_kirim('Kunci unit tidak valid.', 'error');
        }

        $proses  = $this->unit->hapus('s_unit', ['unitId' => $terbuka]);

        if (! empty($proses)) {
            eult_message_kirim($this->judul . ' Berhasil Dihapus', 'success');
        }

        $galat = $this->unit->dbAktif()->error();
        eult_message_kirim($this->judul . ' Gagal Dihapus, ' . ($galat['code'] ?? '') . ': ' . ($galat['message'] ?? ''), 'error');
    }
}
