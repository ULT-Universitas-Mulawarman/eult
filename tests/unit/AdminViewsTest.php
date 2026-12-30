<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pengujian dasar kesiapan view admin E-ULT v2.
 */
class AdminViewsTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Config\Services::reset();
    }

    public function testHomeIndexViewExistsAndRenders(): void
    {
        $renderer = service('renderer');
        $html = $renderer->setData([
            'page_judul' => 'Dashboard',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'total_masuk' => 12,
            'total_proses' => 5,
            'total_selesai' => 20,
            'total_tindakan' => 3,
            'tiket_urgent' => [],
            'tren_mingguan' => [],
        ])->render('pages/home/index');

        $this->assertNotEmpty($html);
        $this->assertStringContainsString('kt-portlet', $html);
    }

    public function testDashboardRendersKpiCardsAndUrgentTable(): void
    {
        $renderer = service('renderer');
        $html = $renderer->setData([
            'page_judul' => 'Dashboard Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'total_masuk' => 12,
            'total_proses' => 5,
            'total_selesai' => 20,
            'total_tindakan' => 3,
            'tiket_urgent' => [
                [
                    'ticketTrackingId' => 'TK-2026-001',
                    'ticketName' => 'Budi Santoso',
                    'unitNama' => 'Fakultas Teknik',
                    'statusNama' => 'Menunggu Disposisi',
                    'statusColor' => 'warning',
                    'ticketCreated' => '2026-09-13 10:00:00',
                ]
            ],
            'tren_mingguan' => [
                'labels' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum'],
                'data' => [10, 15, 8, 20, 12]
            ],
        ])->render('pages/home/index');

        $this->assertStringContainsString('Tiket Baru Masuk', $html);
        $this->assertStringContainsString('Perlu Tindakan', $html);
        $this->assertStringContainsString('Tiket Dalam Proses', $html);
        $this->assertStringContainsString('Tiket Selesai', $html);
        $this->assertStringContainsString('TK-2026-001', $html);
    }

    public function testTicketingResponseRendersScannableTableAndBadges(): void
    {
        $renderer = service('renderer');
        $html = $renderer->setData([
            'page_judul' => 'Daftar Tiket Permohonan Layanan',
            'user_group' => 'ADMIN',
            'detail_url' => base_url('ticketing/detail/'),
            'sgroup' => false,
            'datas' => [
                [
                    'ticketTrackingId' => 'TK-2026-999',
                    'ticketName' => 'Siti Rahmawati',
                    'ticketCreated' => '2026-09-13 14:00:00',
                    'categoryNama' => 'Layanan Akademik',
                    'sCatNama' => 'Legalisir Ijazah & Transkrip',
                    'priorityName' => 'Normal',
                    'unitNama' => 'Biro Akademik',
                    'statusNama' => 'Dalam Proses',
                    'statusColor' => 'info',
                    'ticketStatus' => 3,
                    'disposisiIsTrue' => false,
                    'ticketSuratCreated' => 'SRT-01',
                    'sCatDisposisi' => 'TOPDOWN',
                    'ticketAssign' => 1,
                    'ticketIsVerified' => 1,
                    'jenislayananId' => 1,
                    'disposisiIsRejected' => 0,
                    'sCatId' => 10,
                ]
            ],
        ])->render('pages/ticketing/response');

        $this->assertStringContainsString('TK-2026-999', $html);
        $this->assertStringContainsString('Siti Rahmawati', $html);
        $this->assertStringContainsString('kt-badge--unified-info', $html);
    }

    public function testTicketingIndexRendersStatusPillsAndFilterRow(): void
    {
        $renderer = service('renderer');
        $html = $renderer->setData([
            'page_judul' => 'Daftar Tiket Permohonan Layanan',
            'create_url' => base_url('ticketing/create'),
            'show_url' => base_url('ticketing/response'),
            'tanggal' => '01-09-2026 / 30-09-2026',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'category' => [
                ['unitId' => 1, 'unitNama' => 'Biro Akademik']
            ],
            'status_layanan' => [
                ['statusId' => 1, 'statusNama' => 'Baru'],
                ['statusId' => 2, 'statusNama' => 'Disposisi'],
                ['statusId' => 3, 'statusNama' => 'Verifikasi'],
                ['statusId' => 5, 'statusNama' => 'Selesai'],
            ],
        ])->render('pages/ticketing/index');

        $this->assertStringContainsString('Semua', $html);
        $this->assertStringContainsString('Baru', $html);
        $this->assertStringContainsString('Disposisi', $html);
        $this->assertStringContainsString('Verifikasi', $html);
        $this->assertStringContainsString('Selesai', $html);
        $this->assertStringContainsString('rentangTanggal', $html);
        $this->assertStringContainsString('layanan', $html);
    }

    public function testTicketDetailWorkstationRendersApplicantAndDocumentPanels(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            'ticket' => (object)[
                'ticketTrackingId' => 'TK-2026-777',
                'ticketName' => 'Ahmad Fauzi',
                'ticketEmail' => 'ahmad@unmul.ac.id',
                'ticketPhone' => '08123456789',
                'ticketAddress' => 'Samarinda',
                'ticketCreated' => '2026-09-13 09:00:00',
                'ticketSubject' => 'Permohonan Surat Keterangan Pengganti Ijazah',
                'ticketStatus' => 3,
                'statusNama' => 'Dalam Proses',
                'statusColor' => 'info',
                'categoryNama' => 'Layanan Kemahasiswaan',
                'sCatNama' => 'Surat Keterangan Pengganti Ijazah Rusak/Hilang',
                'unitNama' => 'Biro Akademik',
            ],
            'files' => [],
            'history' => [],
            'replies' => [],
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'key' => 'test-key',
        ])->render('pages/ticketing/detail');

        $this->assertStringContainsString('Data Pemohon', $html);
        $this->assertStringContainsString('Dokumen Persyaratan', $html);
        $this->assertStringContainsString('TK-2026-777', $html);
    }

    public function testTicketDetailWorkstationRendersWithLegacyDatasArray(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            'datas' => [
                'ticketTrackingId' => 'TK-2026-888',
                'ticketName' => 'Dewi Lestari',
                'ticketEmail' => 'dewi@unmul.ac.id',
                'ticketNoHp' => '08129876543',
                'ticketAddress' => 'Samarinda',
                'ticketCreated' => '2026-09-13 11:00:00',
                'ticketSubject' => 'Permohonan Legalisir',
                'ticketStatus' => 2,
                'statusNama' => 'Disposisi',
                'statusColor' => 'warning',
                'categoryNama' => 'Layanan Akademik',
                'sCatNama' => 'Legalisir Ijazah',
                'unitNama' => 'Biro Akademik',
            ],
            'archive_url' => 'http://example.com/ticketing/loadpdf/dokumen.pdf',
            'output_url' => false,
            'history' => [
                (object)[
                    'tglHistory' => '2026-09-13 11:30:00',
                    'detailHistory' => 'Tiket didisposisikan ke Biro Akademik',
                ]
            ],
            'replies' => [
                (object)[
                    'repliesStatus' => 'USER',
                    'repliesDate' => '2026-09-13 11:45:00',
                    'repliesBy' => 'Dewi Lestari',
                    'repliesMessage' => 'Mohon bantuan proses legalisir berkas ijazah saya.',
                    'repliesFile' => '',
                ]
            ],
            'user_group' => ['susrSgroupNama' => 'ADMIN', 'susrProfil' => 'Admin Layanan'],
            'worker' => [],
            'kunci' => 'kunci-tes',
            'mhs' => 'Dewi Lestari - 1801015001 - FKIP',
        ])->render('pages/ticketing/detail');

        $this->assertStringContainsString('Data Pemohon', $html);
        $this->assertStringContainsString('Dokumen Persyaratan', $html);
        $this->assertStringContainsString('TK-2026-888', $html);
        $this->assertStringContainsString('Dewi Lestari', $html);
        $this->assertStringContainsString('Linimasa Disposisi & Riwayat Status', $html);
        $this->assertStringContainsString('Tanggapan & Aksi Tiket', $html);
        $this->assertStringContainsString('dokumen.pdf', $html);
    }

    public function testTicketDetailWorkstationResolvesEncKeyAndAjaxHandlers(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            // Tanpa 'key' atau 'kunci', menyimulasikan pemanggilan asli dari Ticketing::detail($kunci)
            'datas' => [
                'ticketTrackingId' => 'TK-2026-555',
                'ticketName' => 'Bambang Sudarsono',
                'ticketEmail' => 'bambang@unmul.ac.id',
                'ticketNoHp' => '081122334455',
                'ticketAddress' => 'Samarinda Ulu',
                'ticketCreated' => '2026-09-13 12:00:00',
                'ticketSubject' => 'Permohonan Validasi',
                'ticketStatus' => 1,
                'statusNama' => 'Baru',
                'statusColor' => 'primary',
                'categoryNama' => 'Layanan Umum',
                'sCatNama' => 'Validasi Berkas',
                'unitNama' => 'Biro Umum',
            ],
            'close_url' => 'http://example.com/ticketing/close/KEY-FROM-CLOSE-URL',
            'cetakterima' => 'http://example.com/ticketing/cetakterima/KEY-FROM-CLOSE-URL',
            'user_group' => ['susrSgroupNama' => 'ADMIN', 'susrProfil' => 'Administrator'],
            // Flag KebijakanTiket seperti yang dikirim Ticketing::detail()
            // untuk ADMIN — tombol aksi hanya tampil bila flag-nya true.
            'boleh_terima' => true,
            'boleh_assign' => true,
            'boleh_buat_surat' => true,
            'surat_url' => 'http://example.com/ticketing/create_surat/KEY-FROM-CLOSE-URL',
            'surat_label' => 'Draf Surat',
            'boleh_validasi' => true,
        ])->render('pages/ticketing/detail');

        // Verifikasi $encKey otomatis teresolusi dari $close_url
        $this->assertStringContainsString('KEY-FROM-CLOSE-URL', $html);
        $this->assertStringContainsString('ticketing/terima/KEY-FROM-CLOSE-URL', $html);
        $this->assertStringContainsString('ticketing/assign/KEY-FROM-CLOSE-URL', $html);

        // Verifikasi keberadaan kelas AJAX dan modal aksi dinamis
        $this->assertStringContainsString('btn-ajax-terima', $html);
        $this->assertStringContainsString('btn-ajax-modal', $html);
        $this->assertStringContainsString('modal-action-dialog', $html);
    }

    /**
     * Tombol aksi di workstation detail wajib fail-closed: tanpa flag
     * KebijakanTiket dari controller, tidak satu pun tombol mutasi
     * (terima/assign/surat/validasi) boleh tampil.
     */
    public function testTicketDetailWorkstationMenyembunyikanTombolTanpaFlag(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            'datas' => [
                'ticketTrackingId' => 'TK-2026-556',
                'ticketName' => 'Siti Rahma',
                'ticketEmail' => 'siti@unmul.ac.id',
                'ticketNoHp' => '081122334455',
                'ticketAddress' => 'Samarinda',
                'ticketCreated' => '2026-09-13 12:00:00',
                'ticketSubject' => 'Permohonan Validasi',
                'ticketStatus' => 3,
                'statusNama' => 'Dalam Proses',
                'statusColor' => 'primary',
                'categoryNama' => 'Layanan Umum',
                'sCatNama' => 'Validasi Berkas',
                'unitNama' => 'Biro Umum',
            ],
            'close_url' => 'http://example.com/ticketing/close/KEY-TANPA-FLAG',
            'cetakterima' => 'http://example.com/ticketing/cetakterima/KEY-TANPA-FLAG',
            'user_group' => ['susrSgroupNama' => 'OPERATOR AKADEMIK', 'susrProfil' => 'Operator'],
        ])->render('pages/ticketing/detail');

        $this->assertStringNotContainsString('ticketing/terima/KEY-TANPA-FLAG', $html);
        $this->assertStringNotContainsString('ticketing/assign/KEY-TANPA-FLAG', $html);
        $this->assertStringNotContainsString('ticketing/create_surat/KEY-TANPA-FLAG', $html);
        $this->assertStringNotContainsString('ticketing/validasi/KEY-TANPA-FLAG', $html);
        $this->assertStringNotContainsString('btn-verifikasi-cepat', $html);
    }

    /**
     * Memastikan tombol Salin Detail (#btn-copy-detail) merender ke-10 atribut tiket beserta fallback nilai kosong.
     */
    public function testTicketDetailWorkstationRendersCopyDetailButtonWithAllTenFields(): void
    {
        $renderer = service('renderer');

        // 1. Skenario data lengkap (termasuk mhs dan ticketMessage)
        $renderer->resetData();
        $htmlFull = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            'datas' => [
                'ticketTrackingId' => 'TK-2026-901',
                'ticketName' => 'Rina Kartika',
                'ticketEmail' => 'rina@unmul.ac.id',
                'ticketNoHp' => '081234567890',
                'ticketAddress' => 'Samarinda',
                'ticketCreated' => '2026-09-13 11:00:00',
                'ticketSubject' => 'Permohonan Legalisir Ijazah S1',
                'ticketMessage' => 'Mohon proses legalisir untuk keperluan CPNS.',
                'ticketStatus' => 3,
                'statusNama' => 'Dalam Proses',
                'statusColor' => 'info',
                'categoryNama' => 'Layanan Akademik',
                'sCatNama' => 'Legalisir Ijazah',
                'unitNama' => 'Biro Akademik',
            ],
            'mhs' => 'Rina Kartika - 2001015002 - Fakultas Teknik',
            'user_group' => ['susrSgroupNama' => 'ADMIN', 'susrProfil' => 'Admin Layanan'],
        ])->render('pages/ticketing/detail');

        $dom = new \DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $dom->loadHTML($htmlFull);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        $xpath = new \DOMXPath($dom);

        $copyBtn = $xpath->query('//*[@id="btn-copy-detail"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $copyBtn, 'Tombol #btn-copy-detail harus dirender pada workstation detail tiket.');
        $this->assertStringContainsString('Salin Detail', trim($copyBtn->textContent));

        $copyHtml = $copyBtn->getAttribute('data-copy-html');
        $this->assertNotEmpty($copyHtml, 'Atribut data-copy-html tidak boleh kosong.');
        $this->assertStringContainsString('<b>DETAIL TIKET E-ULT</b>', $copyHtml);
        $this->assertStringContainsString('<b>Nomor Tiket:</b> TK-2026-901', $copyHtml);
        $this->assertStringContainsString('<b>Nama:</b> Rina Kartika', $copyHtml);
        $this->assertStringContainsString('<b>No. HP:</b> 081234567890', $copyHtml);
        $this->assertStringContainsString('<b>Email:</b> rina@unmul.ac.id', $copyHtml);
        $this->assertStringContainsString('<b>Data MHS:</b> Rina Kartika - 2001015002 - Fakultas Teknik', $copyHtml);
        $this->assertStringContainsString('<b>Layanan:</b> Legalisir Ijazah (Layanan Akademik)', $copyHtml);
        $this->assertStringContainsString('<b>Subjek/Judul:</b> Permohonan Legalisir Ijazah S1', $copyHtml);
        $this->assertStringContainsString('<b>Pesan:</b> Mohon proses legalisir untuk keperluan CPNS.', $copyHtml);
        $this->assertStringContainsString('<b>Tgl Tiket:</b> 13 September 2026 11:00 WITA', $copyHtml);
        $this->assertStringContainsString('<b>Status Tiket:</b> Dalam Proses', $copyHtml);
        $this->assertStringContainsString("<b>DETAIL TIKET E-ULT</b><br><br>\n<b>Nomor Tiket:</b> TK-2026-901<br><br>\n<b>Nama:</b> Rina Kartika", $copyHtml);

        $copyText = $copyBtn->getAttribute('data-copy-text');
        $this->assertNotEmpty($copyText, 'Atribut data-copy-text tidak boleh kosong.');
        $this->assertStringContainsString('DETAIL TIKET E-ULT', $copyText);
        $this->assertStringContainsString('Nomor Tiket: TK-2026-901', $copyText);
        $this->assertStringContainsString('Nama: Rina Kartika', $copyText);
        $this->assertStringContainsString('No. HP: 081234567890', $copyText);
        $this->assertStringContainsString('Email: rina@unmul.ac.id', $copyText);
        $this->assertStringContainsString('Data MHS: Rina Kartika - 2001015002 - Fakultas Teknik', $copyText);
        $this->assertStringContainsString('Layanan: Legalisir Ijazah (Layanan Akademik)', $copyText);
        $this->assertStringContainsString('Subjek/Judul: Permohonan Legalisir Ijazah S1', $copyText);
        $this->assertStringContainsString('Pesan: Mohon proses legalisir untuk keperluan CPNS.', $copyText);
        $this->assertStringContainsString('Tgl Tiket: 13 September 2026 11:00 WITA', $copyText);
        $this->assertStringContainsString('Status Tiket: Dalam Proses', $copyText);
        $this->assertStringContainsString("DETAIL TIKET E-ULT\n\nNomor Tiket: TK-2026-901\n\nNama: Rina Kartika", $copyText);

        // Pastikan handler JS clipboard disertakan
        $this->assertStringContainsString('navigator.clipboard', $htmlFull);
        $this->assertStringContainsString('ClipboardItem', $htmlFull);
        $this->assertStringContainsString('Tersalin', $htmlFull);

        // Pastikan tata letak banner ringkasan tiket memiliki jarak vertikal & horizontal (gap: 14px 24px)
        // dan sejajar di sebelah kanan ikon agar tombol tidak mepet dengan detail saat turun baris
        $bannerContentWrap = $xpath->query('//*[@id="ticket-banner-content"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $bannerContentWrap, 'Container #ticket-banner-content harus ada untuk mengatur jarak (gap) antara detail dan tombol.');
        $this->assertStringContainsString('gap: 14px 24px', $bannerContentWrap->getAttribute('style'));

        // 2. Skenario fallback ketika mhs bernilai false dan ticketMessage kosong
        $renderer->resetData();
        $htmlFallback = $renderer->setData([
            'page_judul' => 'Rincian Permohonan Tiket',
            'datas' => [
                'ticketTrackingId' => 'TK-2026-902',
                'ticketName' => 'Andi Wijaya',
                'ticketEmail' => 'andi@unmul.ac.id',
                'ticketPhone' => '081199887766',
                'ticketCreated' => '2026-09-13 14:30:00',
                'ticketSubject' => 'Permohonan Informasi Umum',
                'ticketMessage' => '   ',
                'ticketStatus' => 1,
                'statusNama' => 'Baru',
                'categoryNama' => '-',
                'sCatNama' => 'Informasi Umum',
            ],
            'mhs' => false,
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
        ])->render('pages/ticketing/detail');

        $domFallback = new \DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $domFallback->loadHTML($htmlFallback);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        $xpathFallback = new \DOMXPath($domFallback);

        $copyBtnFallback = $xpathFallback->query('//*[@id="btn-copy-detail"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $copyBtnFallback);

        $copyHtmlFallback = $copyBtnFallback->getAttribute('data-copy-html');
        $this->assertStringContainsString('<b>Data MHS:</b> -', $copyHtmlFallback);
        $this->assertStringContainsString('<b>Pesan:</b> -', $copyHtmlFallback);
        $this->assertStringContainsString('<b>Layanan:</b> Informasi Umum', $copyHtmlFallback);

        $copyTextFallback = $copyBtnFallback->getAttribute('data-copy-text');
        $this->assertStringContainsString('Data MHS: -', $copyTextFallback);
        $this->assertStringContainsString('Pesan: -', $copyTextFallback);
        $this->assertStringContainsString('Layanan: Informasi Umum', $copyTextFallback);
    }

    public function testValidasifileViewRendersSecurityCardsAndManifestTable(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Validasi & Keamanan Berkas Digital',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
        ])->render('pages/validasifile/index');

        $this->assertStringContainsString('Integritas Berkas', $html);
        $this->assertStringContainsString('Berkas Aman', $html);
        $this->assertStringContainsString('Berkas Dikarantina', $html);
    }

    public function testHakaksesuserViewRendersGroupListWithoutDeadForm(): void
    {
        $renderer = service('renderer');
        $renderer->resetData();
        $html = $renderer->setData([
            'page_judul' => 'Hak Akses User',
            'datas'      => [
                ['sgroupNama' => 'ADMIN', 'sgroupUnit' => '01', 'sgroupKeterangan' => 'Administrator'],
            ],
        ])->render('pages/hakaksesuser/index');

        // Regresi: view lama memakai $show_url/$s_user_group yang tidak pernah
        // dikirim controller (Undefined variable) dan form tanpa handler JS.
        $this->assertStringNotContainsString('Undefined variable', $html);
        $this->assertStringNotContainsString('form_show', $html);
        $this->assertStringContainsString('ADMIN', $html);
        $this->assertStringContainsString('Administrator', $html);
    }

    public function testMasterDataViewsUseConsistentPortletStructure(): void
    {
        $renderer = service('renderer');

        // 1. Refkategori Index
        $renderer->resetData();
        $htmlKategori = $renderer->setData([
            'page_judul' => 'Master Kategori Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('refkategori/create'),
            'show_url' => base_url('refkategori/show'),
            'edit_url' => base_url('refkategori/edit'),
            's_user_group' => [],
            'datas' => [],
        ])->render('pages/refkategori/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlKategori);
        $this->assertStringContainsString('Tambah Data', $htmlKategori);
        $this->assertStringContainsString('btn-brand', $htmlKategori);
        $this->assertStringContainsString('flaticon2-plus', $htmlKategori);

        // 2. Refsurat Index
        $renderer->resetData();
        $htmlSurat = $renderer->setData([
            'page_judul' => 'Master Format Surat',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('refsurat/create'),
            'update_url' => base_url('refsurat/edit/'),
            'delete_url' => base_url('refsurat/delete/'),
            'datas' => [],
        ])->render('pages/refsurat/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlSurat);
        $this->assertStringContainsString('Tambah Data', $htmlSurat);
        $this->assertStringContainsString('btn-brand', $htmlSurat);
        $this->assertStringContainsString('thead-light', $htmlSurat);
        $this->assertStringContainsString('text-uppercase text-muted font-weight-bold', $htmlSurat);
        $this->assertStringContainsString('Belum ada data yang tersedia', $htmlSurat);

        // 3. Refsyarat Index
        $renderer->resetData();
        $htmlSyarat = $renderer->setData([
            'page_judul' => 'Master Persyaratan Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('refsyarat/create'),
            'update_url' => base_url('refsyarat/edit/'),
            'delete_url' => base_url('refsyarat/delete/'),
            'datas' => [],
        ])->render('pages/refsyarat/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlSyarat);
        $this->assertStringContainsString('Tambah Data', $htmlSyarat);
        $this->assertStringContainsString('thead-light', $htmlSyarat);
        $this->assertStringContainsString('Belum ada persyaratan', $htmlSyarat);

        // 4. Unit Index
        $renderer->resetData();
        $htmlUnit = $renderer->setData([
            'page_judul' => 'Master Unit Kerja',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('unit/create'),
            'update_url' => base_url('unit/edit/'),
            'delete_url' => base_url('unit/delete/'),
            'datas' => [],
        ])->render('pages/unit/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlUnit);
        $this->assertStringContainsString('Tambah Data', $htmlUnit);
        $this->assertStringContainsString('thead-light', $htmlUnit);
        $this->assertStringContainsString('Belum ada data yang tersedia', $htmlUnit);

        // 5. Pengguna Index
        $renderer->resetData();
        $htmlPengguna = $renderer->setData([
            'page_judul' => 'Manajemen Pengguna',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('pengguna/create'),
            'update_url' => base_url('pengguna/edit/'),
            'delete_url' => base_url('pengguna/delete/'),
            'resetpassword_url' => base_url('pengguna/resetpassword/'),
            'datas' => [],
        ])->render('pages/pengguna/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlPengguna);
        $this->assertStringContainsString('Tambah Data', $htmlPengguna);
        $this->assertStringContainsString('thead-light', $htmlPengguna);
        $this->assertStringContainsString('Belum ada data yang tersedia', $htmlPengguna);

        // 6. Hakakses Index
        $renderer->resetData();
        $htmlHakakses = $renderer->setData([
            'page_judul' => 'Manajemen Hak Akses',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('hakakses/create'),
            'update_url' => base_url('hakakses/edit/'),
            'delete_url' => base_url('hakakses/delete/'),
            'datas' => [],
        ])->render('pages/hakakses/index');

        $this->assertStringContainsString('kt-portlet__head-title', $htmlHakakses);
        $this->assertStringContainsString('Tambah Data', $htmlHakakses);
        $this->assertStringContainsString('thead-light', $htmlHakakses);
        $this->assertStringContainsString('Belum ada data yang tersedia', $htmlHakakses);
    }

    public function testMasterDataViewsRenderStandardActionButtonsWithData(): void
    {
        $renderer = service('renderer');

        // Test Unit with data
        $renderer->resetData();
        $htmlUnit = $renderer->setData([
            'page_judul' => 'Master Unit Kerja',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('unit/create'),
            'update_url' => base_url('unit/edit/'),
            'delete_url' => base_url('unit/delete/'),
            'datas' => [
                ['unitId' => 1, 'unitKode' => 'FT', 'unitNama' => 'Fakultas Teknik']
            ],
        ])->render('pages/unit/index');

        $this->assertStringContainsString('btn-label-brand', $htmlUnit);
        $this->assertStringContainsString('btn-label-danger', $htmlUnit);
        $this->assertStringContainsString('ts_remove_row', $htmlUnit);
        $this->assertStringContainsString('Ubah', $htmlUnit);
        $this->assertStringContainsString('Hapus', $htmlUnit);

        // Test Pengguna with data
        $renderer->resetData();
        $htmlPengguna = $renderer->setData([
            'page_judul' => 'Manajemen Pengguna',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('pengguna/create'),
            'update_url' => base_url('pengguna/edit/'),
            'delete_url' => base_url('pengguna/delete/'),
            'resetpassword_url' => base_url('pengguna/resetpassword/'),
            'datas' => [
                [
                    'susrNama' => 'admin_test',
                    'susrSgroupNama' => 'ADMIN',
                    'susrProfil' => 'Admin Utama',
                    'susrLastLogin' => '2026-09-13 10:00:00',
                ]
            ],
        ])->render('pages/pengguna/index');

        $this->assertStringContainsString('btn-label-brand', $htmlPengguna);
        $this->assertStringContainsString('btn-label-danger', $htmlPengguna);
        $this->assertStringContainsString('btn-label-warning', $htmlPengguna);
        $this->assertStringContainsString('ts_remove_row', $htmlPengguna);
        $this->assertStringContainsString('ts_reset_row', $htmlPengguna);
    }

    /**
     * Memastikan modulgroup index dan form menggunakan standar portlet, tombol, dan lokalisasi terpadu.
     */
    public function testModulgroupViewsUseConsistentPortletAndTableStructure(): void
    {
        $renderer = \Config\Services::renderer();

        // 1. Modulgroup Index dengan Data
        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Modul Group',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('modulgroup/create/'),
            'update_url' => base_url('modulgroup/update/'),
            'delete_url' => base_url('modulgroup/delete/'),
            'datas' => [
                [
                    'susrmdgroupNama' => 'admin',
                    'susrmdgroupDisplay' => 'Administrator',
                    'susrmdgroupIcon' => '<i class="la la-desktop"></i>',
                ]
            ],
        ])->render('pages/modulgroup/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tambah Data', $htmlIndex);
        $this->assertStringContainsString('thead-light', $htmlIndex);
        $this->assertStringContainsString('btn-label-brand', $htmlIndex);
        $this->assertStringContainsString('btn-label-danger', $htmlIndex);
        $this->assertStringContainsString('ts_remove_row', $htmlIndex);
        $this->assertStringContainsString('Ubah', $htmlIndex);
        $this->assertStringContainsString('Hapus', $htmlIndex);

        // 2. Modulgroup Index saat Data Kosong
        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'page_judul' => 'Modul Group',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('modulgroup/create/'),
            'update_url' => base_url('modulgroup/update/'),
            'delete_url' => base_url('modulgroup/delete/'),
            'datas' => false,
        ])->render('pages/modulgroup/index');

        $this->assertStringContainsString('Belum ada data', $htmlEmpty);

        // 3. Modulgroup Form
        $renderer->resetData();
        $htmlForm = $renderer->setData([
            'page_judul' => 'Modul Group',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'save_url' => base_url('modulgroup/save/'),
            'status_page' => 'Create',
            'datas' => false,
        ])->render('pages/modulgroup/form');

        $this->assertStringContainsString('Simpan', $htmlForm);
        $this->assertStringContainsString('Batal', $htmlForm);
        $this->assertStringContainsString('btn-brand', $htmlForm);
    }

    /**
     * Memastikan modul index dan form menggunakan standar portlet, tombol, dan lokalisasi terpadu.
     */
    public function testModulViewsUseConsistentPortletAndTableStructure(): void
    {
        $renderer = \Config\Services::renderer();

        // 1. Modul Index dengan Data
        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Modul',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('modul/create/'),
            'update_url' => base_url('modul/update/'),
            'delete_url' => base_url('modul/delete/'),
            'datas' => [
                [
                    'susrmodulNama' => 'modul',
                    'susrmdgroupDisplay' => 'Administrator',
                    'susrmodulNamaDisplay' => 'Manajemen Modul',
                    'susrmodulIsLogin' => 1,
                    'susrmodulUrut' => 2,
                ]
            ],
        ])->render('pages/modul/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tambah Data', $htmlIndex);
        $this->assertStringContainsString('thead-light', $htmlIndex);
        $this->assertStringContainsString('btn-label-brand', $htmlIndex);
        $this->assertStringContainsString('btn-label-danger', $htmlIndex);
        $this->assertStringContainsString('ts_remove_row', $htmlIndex);
        $this->assertStringContainsString('Ubah', $htmlIndex);
        $this->assertStringContainsString('Hapus', $htmlIndex);
        $this->assertStringContainsString('Wajib Login', $htmlIndex);

        // 2. Modul Index saat Data Kosong
        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'page_judul' => 'Modul',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('modul/create/'),
            'update_url' => base_url('modul/update/'),
            'delete_url' => base_url('modul/delete/'),
            'datas' => false,
        ])->render('pages/modul/index');

        $this->assertStringContainsString('Belum ada data', $htmlEmpty);

        // 3. Modul Form
        $renderer->resetData();
        $htmlForm = $renderer->setData([
            'page_judul' => 'Modul',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'save_url' => base_url('modul/save/'),
            'status_page' => 'Create',
            'datas' => false,
            's_user_modul_group_ref' => [
                ['susrmdgroupNama' => 'admin', 'susrmdgroupDisplay' => 'Administrator']
            ],
        ])->render('pages/modul/form');

        $this->assertStringContainsString('Simpan', $htmlForm);
        $this->assertStringContainsString('Batal', $htmlForm);
        $this->assertStringContainsString('btn-brand', $htmlForm);
    }

    /**
     * Memastikan layout template menyertakan eult-datatable.js dan tabel khusus memiliki guard no-datatable.
     */
    public function testTemplateIncludesEultDataTableScriptAndExcludesSpecificTables(): void
    {
        $renderer = \Config\Services::renderer();

        // 1. Periksa file template.php
        $renderer->resetData();
        $htmlTemplate = $renderer->setData([
            'content' => '<p>Konten Tes</p>',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'notiftiket' => [],
            'menus' => [],
            'susrProfil' => 'Admin',
            'susrSgroupNama' => 'ADMIN',
        ])->render('layouts/template');

        $this->assertStringContainsString('datatables.bundle.js', $htmlTemplate);
        $this->assertStringContainsString('eult-datatable.js', $htmlTemplate);

        // 2. Periksa dashboard urgent memiliki guard no-datatable
        $renderer->resetData();
        $htmlUrgent = $renderer->setData([
            'tiket_urgent' => [
                [
                    'ticketTrackingId' => 'URG-001',
                    'ticketName' => 'Budi',
                    'unitNama' => 'Fakultas Teknik',
                    'statusNama' => 'Baru',
                    'ticketCreated' => '2026-09-13 10:00:00',
                ]
            ],
        ])->render('pages/home/dashboard_urgent');

        $this->assertStringContainsString('no-datatable', $htmlUrgent);

        // 3. Periksa tabel matriks ber-checkbox (hakakseslayanan/modul/unit/pengguna) memiliki guard no-datatable
        $renderer->resetData();
        $htmlLayanan = $renderer->setData([
            'save_url' => '#',
            'datas' => [],
            'dt_modul' => [],
        ])->render('pages/hakakseslayanan/response');
        $this->assertStringContainsString('no-datatable', $htmlLayanan);

        $renderer->resetData();
        $htmlUnit = $renderer->setData([
            'save_url' => '#',
            'datas' => [],
            'dt_modul' => [],
        ])->render('pages/hakaksesunit/response');
        $this->assertStringContainsString('no-datatable', $htmlUnit);

        // 4. Periksa script eult-datatable.js secara eksplisit mengecualikan input[type="checkbox"]
        $jsContent = file_get_contents(FCPATH . 'assets/js/pages/eult-datatable.js');
        $this->assertStringContainsString('input[type="checkbox"]', $jsContent);
    }

    /**
     * Memastikan hakaksesmodul index dan response menggunakan standar portlet, tombol, dan checkbox terpadu.
     */
    public function testHakaksesmodulViewsUseConsistentPortletAndCheckboxStructure(): void
    {
        $renderer = \Config\Services::renderer();

        // 1. Hakaksesmodul Index
        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Hak Akses Modul',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'show_url' => base_url('hakaksesmodul/response/'),
            's_user_group' => [
                ['sgroupNama' => 'ADMIN', 'sgroupKeterangan' => 'Administrator Sistem']
            ],
        ])->render('pages/hakaksesmodul/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tampilkan Hak Akses', $htmlIndex);
        $this->assertStringContainsString('flaticon2-search-1', $htmlIndex);
        $this->assertStringContainsString('Pilih Grup Pengguna', $htmlIndex);

        // 2. Hakaksesmodul Response dengan Data
        $renderer->resetData();
        $htmlResponse = $renderer->setData([
            'save_url' => base_url('hakaksesmodul/save/'),
            'sgroupNama' => 'ADMIN',
            'datas' => [
                [
                    'susrmodulNama' => 'modulgroup',
                    'susrmodulNamaDisplay' => 'Modul Group',
                    'susrmdgroupDisplay' => 'Administrator',
                    'sgroupmodulSgroupNama' => 'ADMIN',
                ],
                [
                    'susrmodulNama' => 'modul',
                    'susrmodulNamaDisplay' => 'Modul',
                    'susrmdgroupDisplay' => 'Administrator',
                    'sgroupmodulSgroupNama' => '',
                ],
            ],
        ])->render('pages/hakaksesmodul/response');

        $this->assertStringContainsString('kt-portlet', $htmlResponse);
        $this->assertStringContainsString('no-datatable', $htmlResponse);
        $this->assertStringContainsString('btn-brand', $htmlResponse);
        $this->assertStringContainsString('Simpan Perubahan Hak Akses', $htmlResponse);
        $this->assertStringContainsString('kt-checkbox', $htmlResponse);
        $this->assertStringContainsString('check_all_modul', $htmlResponse);
        $this->assertStringContainsString('kt-badge--unified-brand', $htmlResponse);
        $this->assertStringContainsString('modulgroup', $htmlResponse);
        $this->assertStringContainsString('checked', $htmlResponse);

        // 3. Hakaksesmodul Response saat Data Kosong
        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'save_url' => base_url('hakaksesmodul/save/'),
            'sgroupNama' => 'ADMIN',
            'datas' => false,
        ])->render('pages/hakaksesmodul/response');

        $this->assertStringContainsString('Belum ada modul', $htmlEmpty);
    }

    /**
     * Memastikan hakaksesunit index dan response menggunakan standar portlet, tombol, dan checkbox terpadu.
     */
    public function testHakaksesunitViewsUseConsistentPortletAndCheckboxStructure(): void
    {
        $renderer = \Config\Services::renderer();

        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Hak Akses Unit',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'show_url' => base_url('hakaksesunit/response/'),
            's_user_group' => [
                ['sgroupNama' => 'ADMIN', 'sgroupKeterangan' => 'Administrator Sistem', 'sgroupUnit' => '01']
            ],
        ])->render('pages/hakaksesunit/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tampilkan Hak Akses', $htmlIndex);
        $this->assertStringContainsString('flaticon2-search-1', $htmlIndex);
        $this->assertStringContainsString('Pilih Grup Pengguna', $htmlIndex);
        $this->assertStringContainsString('id="response"', $htmlIndex);

        $renderer->resetData();
        $htmlResponse = $renderer->setData([
            'save_url' => base_url('hakaksesunit/save/'),
            'sgroupNama' => 'ADMIN',
            'datas' => [
                [
                    'unitId' => '1',
                    'unitKode' => '01',
                    'unitNama' => 'Rektorat',
                    'sgroupunitUnitId' => '1',
                    'sgroupunitIsHome' => 1,
                ],
                [
                    'unitId' => '2',
                    'unitKode' => '02',
                    'unitNama' => 'Fakultas Teknik',
                    'sgroupunitUnitId' => '',
                    'sgroupunitIsHome' => 0,
                ],
            ],
        ])->render('pages/hakaksesunit/response');

        $this->assertStringContainsString('kt-portlet', $htmlResponse);
        $this->assertStringContainsString('no-datatable', $htmlResponse);
        $this->assertStringContainsString('btn-brand', $htmlResponse);
        $this->assertStringContainsString('Simpan Perubahan Hak Akses', $htmlResponse);
        $this->assertStringContainsString('kt-checkbox', $htmlResponse);
        $this->assertStringContainsString('check_all_unit', $htmlResponse);
        $this->assertStringContainsString('check-unit-item', $htmlResponse);
        $this->assertStringContainsString('check-ishome-item', $htmlResponse);
        $this->assertStringContainsString('Unit Utama', $htmlResponse);
        $this->assertStringContainsString('Rektorat', $htmlResponse);
        $this->assertStringContainsString('checked', $htmlResponse);
        $this->assertStringNotContainsString('Is Home', $htmlResponse);

        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'save_url' => base_url('hakaksesunit/save/'),
            'sgroupNama' => 'ADMIN',
            'datas' => false,
        ])->render('pages/hakaksesunit/response');

        $this->assertStringContainsString('Belum ada unit', $htmlEmpty);
    }

    /**
     * Memastikan hakaksespengguna index dan response menggunakan standar portlet, tombol, dan checkbox terpadu.
     */
    public function testHakaksespenggunaViewsUseConsistentPortletAndCheckboxStructure(): void
    {
        $renderer = \Config\Services::renderer();

        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Hak Akses Pengguna',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'show_url' => base_url('hakaksespengguna/response/'),
            's_user' => [
                ['susrNama' => 'admin_test', 'susrProfil' => 'Administrator Testing'],
            ],
        ])->render('pages/hakaksespengguna/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tampilkan Hak Akses', $htmlIndex);
        $this->assertStringContainsString('flaticon2-search-1', $htmlIndex);
        $this->assertStringContainsString('Pilih Pengguna', $htmlIndex);
        $this->assertStringContainsString('id="select_pengguna"', $htmlIndex);
        $this->assertStringContainsString('id="btn_show"', $htmlIndex);
        $this->assertStringContainsString('id="response"', $htmlIndex);

        $renderer->resetData();
        $htmlResponse = $renderer->setData([
            'save_url' => base_url('hakaksespengguna/save/'),
            'pengguna' => 'admin_test',
            'datas' => [
                [
                    'sgroupNama' => 'ADMIN',
                    'sgroupKeterangan' => 'Administrator Sistem',
                    'sgroupSgroupNama' => 'ADMIN',
                ],
                [
                    'sgroupNama' => 'OPERATOR',
                    'sgroupKeterangan' => 'Operator Layanan',
                    'sgroupSgroupNama' => '',
                ],
            ],
        ])->render('pages/hakaksespengguna/response');

        $this->assertStringContainsString('kt-portlet', $htmlResponse);
        $this->assertStringContainsString('no-datatable', $htmlResponse);
        $this->assertStringContainsString('btn-brand', $htmlResponse);
        $this->assertStringContainsString('Simpan Perubahan Hak Akses', $htmlResponse);
        $this->assertStringContainsString('kt-checkbox', $htmlResponse);
        $this->assertStringContainsString('check_all_grup', $htmlResponse);
        $this->assertStringContainsString('check-grup-item', $htmlResponse);
        $this->assertStringContainsString('badge_counter_wrapper', $htmlResponse);
        $this->assertStringContainsString('selected_count', $htmlResponse);
        $this->assertStringContainsString('admin_test', $htmlResponse);

        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'save_url' => base_url('hakaksespengguna/save/'),
            'pengguna' => 'admin_test',
            'datas' => false,
        ])->render('pages/hakaksespengguna/response');

        $this->assertStringContainsString('Belum ada grup pengguna', $htmlEmpty);
    }

    /**
     * Memastikan laporan index dan response menggunakan standar portlet, daterange picker, dan tabel rekapitulasi.
     */
    public function testLaporanViewsUseConsistentPortletAndTableStructure(): void
    {
        $renderer = \Config\Services::renderer();

        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Laporan',
            'user_group' => 'ADMIN',
            'show_url' => base_url('laporan/response/'),
            'tanggal' => '01-01-2026 / 31-01-2026',
        ])->render('pages/laporan/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tampilkan Laporan', $htmlIndex);
        $this->assertStringContainsString('Rentang Tanggal', $htmlIndex);
        $this->assertStringContainsString('flaticon2-search-1', $htmlIndex);
        $this->assertStringContainsString('kt_daterangepicker_2', $htmlIndex);
        $this->assertStringContainsString('id="btn_show"', $htmlIndex);
        $this->assertStringContainsString('id="response"', $htmlIndex);
        $this->assertStringContainsString('laporan_empty_hint', $htmlIndex);

        $renderer->resetData();
        $htmlResponse = $renderer->setData([
            'awal' => '2026-01-01',
            'akhir' => '2026-01-31',
            'datas' => [
                [
                    'unitNama' => 'Bidang Kemahasiswaan',
                    'Jumlah' => 10,
                    'TERIMA' => 5,
                    'TOLAK' => 1,
                    'PROSES' => 2,
                    'SELESAI' => 2,
                ],
            ],
        ])->render('pages/laporan/response');

        $this->assertStringContainsString('kt-portlet', $htmlResponse);
        $this->assertStringContainsString('Rekapitulasi Tiket per Bidang', $htmlResponse);
        $this->assertStringContainsString('table_export', $htmlResponse);
        $this->assertStringContainsString('no-datatable', $htmlResponse);
        $this->assertStringContainsString('Unduh Excel', $htmlResponse);
        $this->assertStringContainsString('thead-light', $htmlResponse);
        $this->assertStringContainsString('laporan-total', $htmlResponse);
        $this->assertStringContainsString('laporan-num', $htmlResponse);
        $this->assertStringContainsString('Bidang Kemahasiswaan', $htmlResponse);

        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'awal' => '2026-01-01',
            'akhir' => '2026-01-31',
            'datas' => [],
        ])->render('pages/laporan/response');

        $this->assertStringContainsString('Tidak ada tiket pada periode', $htmlEmpty);
    }

    /**
     * Memastikan refsyarat index dan form memakai standar portlet, aksi, dan lokalisasi terpadu.
     */
    public function testRefsyaratViewsUseConsistentPortletAndTableStructure(): void
    {
        $renderer = \Config\Services::renderer();

        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Master Persyaratan Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('refsyarat/create/'),
            'update_url' => base_url('refsyarat/update/'),
            'delete_url' => base_url('refsyarat/delete/'),
            'datas' => [
                [
                    'berkasId' => 1,
                    'layananNama' => 'Legalisir Ijazah',
                    'berkasNama' => 'Fotokopi Ijazah',
                    'berkasKeterangan' => 'Scan berwarna, maksimal 2 MB',
                ],
                [
                    'berkasId' => 2,
                    'layananNama' => 'Legalisir Ijazah',
                    'berkasNama' => 'KTP Pemohon',
                    'berkasKeterangan' => 'Masih berlaku',
                ],
            ],
        ])->render('pages/refsyarat/index');

        $this->assertStringContainsString('kt-portlet', $htmlIndex);
        $this->assertStringContainsString('btn-brand', $htmlIndex);
        $this->assertStringContainsString('Tambah Data', $htmlIndex);
        $this->assertStringContainsString('thead-light', $htmlIndex);
        $this->assertStringContainsString('btn-label-brand', $htmlIndex);
        $this->assertStringContainsString('btn-label-danger', $htmlIndex);
        $this->assertStringContainsString('ts_remove_row1', $htmlIndex);
        $this->assertStringContainsString('ts_remove_row2', $htmlIndex);
        $this->assertStringContainsString('id="ref_table"', $htmlIndex);
        $this->assertStringContainsString('Ubah', $htmlIndex);
        $this->assertStringContainsString('Hapus', $htmlIndex);
        $this->assertStringContainsString('Legalisir Ijazah', $htmlIndex);
        $this->assertStringContainsString('Fotokopi Ijazah', $htmlIndex);
        $this->assertStringContainsString('kt-portlet__head flex-wrap', $htmlIndex);
        $this->assertStringContainsString('kt-portlet__head-icon', $htmlIndex);
        $this->assertMatchesRegularExpression('/#ref_table\s*\{\s*min-width:\s*720px;\s*\}/', $htmlIndex);
        $this->assertMatchesRegularExpression('/#ref_table col\.refsyarat-col-aksi\s*\{\s*width:\s*190px;\s*\}/', $htmlIndex);
        $this->assertStringContainsString('<colgroup>', $htmlIndex);

        $dom = new \DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $dom->loadHTML($htmlIndex);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        $xpath = new \DOMXPath($dom);
        $table = $xpath->query('//*[@id="ref_table"]')->item(0);

        $this->assertInstanceOf(\DOMElement::class, $table);
        $this->assertSame(1, $xpath->query('ancestor::div[contains(concat(" ", normalize-space(@class), " "), " table-responsive ")]', $table)->length);

        $actionHeader = $xpath->query('.//thead//th[normalize-space(.)="Aksi"]', $table)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $actionHeader);
        $this->assertSame('1', $actionHeader->getAttribute('data-priority'));
        $this->assertMatchesRegularExpression('/(?:^|\s)all(?:\s|$)/', $actionHeader->getAttribute('class'));

        $actionCells = $xpath->query('.//tbody/tr/td[contains(concat(" ", normalize-space(@class), " "), " refsyarat-actions ")]', $table);
        $this->assertSame(2, $actionCells->length);

        foreach ($actionCells as $actionCell) {
            if (!$actionCell instanceof \DOMElement) {
                $this->fail('Sel aksi harus berupa elemen DOM.');
            }

            $this->assertMatchesRegularExpression('/(?:^|\s)text-nowrap(?:\s|$)/', $actionCell->getAttribute('class'));
            $this->assertSame(0, $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " btn-group ")]', $actionCell)->length);

            $actionButtons = $xpath->query('./a[contains(concat(" ", normalize-space(@class), " "), " btn ")]', $actionCell);
            $this->assertSame(2, $actionButtons->length);
            $editButton = $actionButtons->item(0);
            $deleteButton = $actionButtons->item(1);

            if (!$editButton instanceof \DOMElement || !$deleteButton instanceof \DOMElement) {
                $this->fail('Tombol Ubah dan Hapus harus berupa elemen DOM.');
            }

            $this->assertSame('Ubah', trim($editButton->textContent));
            $this->assertSame('Hapus', trim($deleteButton->textContent));
            $this->assertMatchesRegularExpression('/(?:^|\s)ml-1(?:\s|$)/', $deleteButton->getAttribute('class'));

            $actionIcons = $xpath->query('./a/i', $actionCell);
            $this->assertSame(2, $actionIcons->length);
            $editIcon = $actionIcons->item(0);
            $deleteIcon = $actionIcons->item(1);

            if (!$editIcon instanceof \DOMElement || !$deleteIcon instanceof \DOMElement) {
                $this->fail('Ikon tombol aksi harus berupa elemen DOM.');
            }

            $this->assertSame('true', $editIcon->getAttribute('aria-hidden'));
            $this->assertSame('true', $deleteIcon->getAttribute('aria-hidden'));
        }

        $renderer->resetData();
        $htmlEmpty = $renderer->setData([
            'page_judul' => 'Master Persyaratan Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('refsyarat/create/'),
            'update_url' => base_url('refsyarat/update/'),
            'delete_url' => base_url('refsyarat/delete/'),
            'datas' => false,
        ])->render('pages/refsyarat/index');

        $this->assertStringContainsString('Belum ada persyaratan', $htmlEmpty);

        $renderer->resetData();
        $htmlForm = $renderer->setData([
            'page_judul' => 'Master Persyaratan Layanan',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'save_url' => base_url('refsyarat/save/'),
            'status_page' => 'Create',
            'datas' => false,
            'ref_layanan' => [
                ['layananId' => 10, 'layananNama' => 'Legalisir Ijazah'],
            ],
        ])->render('pages/refsyarat/form');

        $this->assertStringContainsString('Simpan Data', $htmlForm);
        $this->assertStringContainsString('Batal', $htmlForm);
        $this->assertStringContainsString('Kembali', $htmlForm);
        $this->assertStringContainsString('btn-brand', $htmlForm);
        $this->assertStringContainsString('Nama Persyaratan', $htmlForm);
        $this->assertStringContainsString('Pilih Layanan', $htmlForm);
        $this->assertStringNotContainsString('placeholder="berkasNama"', $htmlForm);
        $this->assertStringNotContainsString('placeholder="berkasKeterangan"', $htmlForm);
        $this->assertStringContainsString('Legalisir Ijazah', $htmlForm);
        $this->assertStringContainsString('required', $htmlForm);
        $this->assertStringContainsString('kt-portlet__head flex-wrap', $htmlForm);
        $this->assertStringContainsString('col-xl-8 col-lg-10', $htmlForm);
        $this->assertStringContainsString('col-md-5', $htmlForm);
        $this->assertStringContainsString('col-md-7', $htmlForm);
        $this->assertStringContainsString('for="berkasidLayanan"', $htmlForm);
        $this->assertStringContainsString('id="berkasidLayanan"', $htmlForm);
        $this->assertStringContainsString('for="berkasNama"', $htmlForm);
        $this->assertStringContainsString('id="berkasNama"', $htmlForm);
        $this->assertStringContainsString('for="berkasKeterangan"', $htmlForm);
        $this->assertStringContainsString('id="berkasKeterangan"', $htmlForm);
    }

    /**
     * Memastikan Master Unit menampilkan data pejabat penandatangan pada daftar dan form edit.
     */
    public function testUnitViewsRenderPejabatPenandatanganFields(): void
    {
        $renderer = service('renderer');

        // 1. Halaman daftar unit menampilkan kolom pejabat penandatangan & fallback kosong
        $renderer->resetData();
        $htmlIndex = $renderer->setData([
            'page_judul' => 'Unit Kerja',
            'user_group' => ['susrSgroupNama' => 'ADMIN'],
            'create_url' => base_url('unit/create/'),
            'update_url' => base_url('unit/update/'),
            'delete_url' => base_url('unit/delete/'),
            'datas' => [
                [
                    'unitId'             => 2,
                    'unitKode'           => '0101',
                    'unitNama'           => 'Bidang Akademik',
                    'unitPejabatJabatan' => 'Wakil Rektor Bidang Akademik',
                    'unitPejabatNama'    => 'Prof. Dr. Pejabat Baru, M.Si',
                    'unitPejabatNIP'     => '197001012000011001',
                    'unitDisplay'        => 1,
                ],
                [
                    'unitId'             => 3,
                    'unitKode'           => '010101',
                    'unitNama'           => 'Unit Tanpa Pejabat',
                    'unitPejabatJabatan' => null,
                    'unitPejabatNama'    => null,
                    'unitPejabatNIP'     => null,
                    'unitDisplay'        => null,
                ],
            ],
        ])->render('pages/unit/index');

        $this->assertStringContainsString('Pejabat Penandatangan', $htmlIndex);
        $this->assertStringContainsString('Prof. Dr. Pejabat Baru, M.Si', $htmlIndex);
        $this->assertStringContainsString('Wakil Rektor Bidang Akademik', $htmlIndex);
        $this->assertStringContainsString('NIP. 197001012000011001', $htmlIndex);
        $this->assertStringContainsString('Aktif di Hak Akses Unit', $htmlIndex);
        $this->assertStringContainsString('Unit Tanpa Pejabat', $htmlIndex);

        // 2. Form ubah unit merender seluruh field pejabat (di-trim) & checkbox unitDisplay
        $renderer->resetData();
        $htmlForm = $renderer->setData([
            'page_judul'  => 'Unit Kerja',
            'user_group'  => ['susrSgroupNama' => 'ADMIN'],
            'save_url'    => base_url('unit/save/'),
            'back_url'    => base_url('unit'),
            'status_page' => 'Update',
            'datas'       => [
                'unitId'             => 2,
                'unitKode'           => '0101',
                'unitNama'           => 'Bidang Akademik',
                'unitPejabatJabatan' => "\tWakil Rektor Bidang Akademik ",
                'unitPejabatNama'    => ' Prof. Dr. Pejabat Baru, M.Si ',
                'unitPejabatNIP'     => ' 197001012000011001 ',
                'unitPejabatGol'     => ' IV/c ',
                'unitDisplay'        => 1,
            ],
        ])->render('pages/unit/form');

        $dom = new \DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $dom->loadHTML($htmlForm);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        $xpath = new \DOMXPath($dom);

        $nilaiInput = static function (string $name) use ($xpath): string {
            $node = $xpath->query('//input[@name="' . $name . '" and @type!="hidden"]')->item(0)
                ?? $xpath->query('//input[@name="' . $name . '"]')->item(0);

            return $node instanceof \DOMElement ? $node->getAttribute('value') : '';
        };

        $this->assertSame('2', $nilaiInput('unitIdOld'));
        $this->assertSame('0101', $nilaiInput('unitKode'));
        $this->assertSame('Bidang Akademik', $nilaiInput('unitNama'));
        $this->assertSame('Wakil Rektor Bidang Akademik', $nilaiInput('unitPejabatJabatan'));
        $this->assertSame('Prof. Dr. Pejabat Baru, M.Si', $nilaiInput('unitPejabatNama'));
        $this->assertSame('197001012000011001', $nilaiInput('unitPejabatNIP'));
        $this->assertSame('IV/c', $nilaiInput('unitPejabatGol'));

        $checkboxDisplay = $xpath->query('//input[@type="checkbox" and @name="unitDisplay"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $checkboxDisplay);
        $this->assertTrue($checkboxDisplay->hasAttribute('checked'));
        $this->assertStringContainsString('Kembali ke Daftar Unit', $htmlForm);
    }
}



