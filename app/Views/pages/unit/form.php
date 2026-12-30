<!-- BEGIN: Subheader -->
<?= $this->include('layouts/subheader') ?>
<!-- END: Subheader -->

<!--Begin::Row-->
<!-- begin:: Content -->
<div class="kt-container  kt-container--fluid  kt-grid__item kt-grid__item--fluid">
    <div class="row">
        <div class="col-md-12">
            <div id="response"></div>
            <!--begin::Portlet-->
            <div class="kt-portlet">
                <div class="kt-portlet__head">
                    <div class="kt-portlet__head-label">
                        <h3 class="kt-portlet__head-title">
                            <?= esc(strtoupper((string) ($page_judul ?? ''))) ?>
                            <?php if (!empty($status_page)): ?>
                                <small class="text-muted ml-2"><?= esc($status_page === 'Update' ? 'Ubah Data' : 'Tambah Data') ?></small>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="kt-portlet__head-toolbar">
                        <div class="kt-portlet__head-actions">
                            <a href="<?= esc($back_url ?? site_url('unit')) ?>" class="btn btn-secondary btn-sm btn-bold">
                                <i class="la la-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>

                <!--begin::Form-->
                <form class="kt-form" action="<?= esc($save_url ?? '') ?>" method="post" id="form_form">
                    <?= csrf_field() ?>
                    <div class="kt-portlet__body">
                        <input type="hidden" name="unitIdOld" value="<?= $datas != false ? esc((string) ($datas['unitId'] ?? ''), 'attr') : '' ?>">

                        <h5 class="font-weight-bold text-dark mb-3">Identitas Unit Kerja</h5>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Kode Unit <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="unitKode" maxlength="20" required placeholder="Contoh: 0101" aria-describedby="Kode Unit" value="<?= $datas != false ? esc(trim((string) ($datas['unitKode'] ?? '')), 'attr') : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Nama Unit <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="unitNama" maxlength="75" required placeholder="Contoh: Bidang Akademik" aria-describedby="Nama Unit" value="<?= $datas != false ? esc(trim((string) ($datas['unitNama'] ?? '')), 'attr') : '' ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <input type="hidden" name="unitDisplay" value="0">
                            <label class="kt-checkbox kt-checkbox--brand mb-0">
                                <input type="checkbox" name="unitDisplay" value="1" <?= ($datas != false && (int) ($datas['unitDisplay'] ?? 0) === 1) ? 'checked' : '' ?>>
                                Tampilkan unit ini pada matriks <strong>Hak Akses Unit</strong>
                                <span></span>
                            </label>
                            <span class="form-text text-muted">Aktifkan bila unit ini terlibat dalam alur disposisi atau penandatanganan surat.</span>
                        </div>

                        <hr class="my-4">

                        <h5 class="font-weight-bold text-dark mb-1">Pejabat Penandatangan Dokumen</h5>
                        <p class="text-muted mb-4" style="font-size: 12.5px;">
                            Data pejabat di bawah ini muncul pada pilihan <strong>Pejabat Tandatangan</strong> saat pembuatan draf surat dan otomatis tercetak pada dokumen resmi saat unit ini melakukan validasi tanda tangan. Arsip surat lama yang sudah terbit tidak ikut berubah.
                        </p>

                        <div class="form-group">
                            <label>Jabatan Pejabat</label>
                            <input type="text" class="form-control" name="unitPejabatJabatan" maxlength="255" placeholder="Contoh: Wakil Rektor Bidang Akademik" value="<?= $datas != false ? esc(trim((string) ($datas['unitPejabatJabatan'] ?? '')), 'attr') : '' ?>">
                            <span class="form-text text-muted">Ditampilkan di atas QR tanda tangan surat dan di dropdown Pejabat Atas Nama / Pejabat Tandatangan.</span>
                        </div>

                        <div class="row">
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label>Nama Pejabat (beserta gelar)</label>
                                    <input type="text" class="form-control" name="unitPejabatNama" maxlength="255" placeholder="Contoh: Prof. Dr. Nama Pejabat, M.Si" value="<?= $datas != false ? esc(trim((string) ($datas['unitPejabatNama'] ?? '')), 'attr') : '' ?>">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>NIP Pejabat</label>
                                    <input type="text" class="form-control" name="unitPejabatNIP" maxlength="255" placeholder="Contoh: 196605201991031006" value="<?= $datas != false ? esc(trim((string) ($datas['unitPejabatNIP'] ?? '')), 'attr') : '' ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label>Pangkat / Golongan <span class="text-muted font-weight-normal">(Opsional)</span></label>
                            <input type="text" class="form-control" name="unitPejabatGol" maxlength="255" placeholder="Contoh: IV/c - Pembina Utama Muda" value="<?= $datas != false ? esc(trim((string) ($datas['unitPejabatGol'] ?? '')), 'attr') : '' ?>">
                        </div>

                    </div>
                    <div class="kt-portlet__foot">
                        <div class="kt-form__actions d-flex align-items-center">
                            <button type="submit" id="btn_save" class="btn btn-primary">Simpan</button>
                            <button type="reset" class="btn btn-secondary ml-2">Reset</button>
                            <a href="<?= esc($back_url ?? site_url('unit')) ?>" class="btn btn-clean btn-bold ml-auto">Kembali ke Daftar Unit</a>
                        </div>
                    </div>
                </form>

                <!--end::Form-->
            </div>

            <!--end::Portlet-->
        </div>
    </div>
</div>
<!--End::Row-->