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
                            <?= strtoupper(esc($page_judul ?? 'Master Unit Kerja')) ?>
                        </h3>
                    </div>
                    <div class="kt-portlet__head-toolbar">
                        <div class="kt-portlet__head-actions">
                            <a href="<?= $create_url ?? '#' ?>" class="btn btn-brand btn-elevate btn-icon-sm" id="btn-create">
                                <i class="flaticon2-plus"></i>
                                Tambah Data
                            </a>
                        </div>
                    </div>
                </div>

                <div class="kt-portlet__body">
                    <!--begin::Section-->
                    <div class="kt-section">
                        <div class="kt-section__content">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="text-uppercase text-muted font-weight-bold text-center" style="width: 5%; font-size: 11px; letter-spacing: 0.5px;">No</th>
                                            <th class="text-uppercase text-muted font-weight-bold" style="width: 12%; font-size: 11px; letter-spacing: 0.5px;">Kode Unit</th>
                                            <th class="text-uppercase text-muted font-weight-bold" style="width: 28%; font-size: 11px; letter-spacing: 0.5px;">Nama Unit</th>
                                            <th class="text-uppercase text-muted font-weight-bold" style="width: 37%; font-size: 11px; letter-spacing: 0.5px;">Pejabat Penandatangan</th>
                                            <th class="text-uppercase text-muted font-weight-bold text-center" style="width: 18%; font-size: 11px; letter-spacing: 0.5px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($datas)): ?>
                                            <?php
                                            $i = 1;
                                            foreach ($datas as $row):
                                                $key        = service('enkripsi')->encode((string) ($row['unitId'] ?? ''));
                                                $pejabatNama = trim((string) ($row['unitPejabatNama'] ?? ''));
                                                $pejabatJab  = trim((string) ($row['unitPejabatJabatan'] ?? ''));
                                                $pejabatNip  = trim((string) ($row['unitPejabatNIP'] ?? ''));
                                                $tampilAkses = (int) ($row['unitDisplay'] ?? 0) === 1;
                                            ?>
                                                <tr>
                                                    <td class="text-center font-weight-bold"><?= $i++ ?></td>
                                                    <td><span class="font-weight-bold text-primary"><?= esc((string) ($row['unitKode'] ?? '')) ?></span></td>
                                                    <td>
                                                        <div class="font-weight-bold text-dark"><?= esc((string) ($row['unitNama'] ?? '')) ?></div>
                                                        <?php if ($tampilAkses): ?>
                                                            <span class="kt-badge kt-badge--unified-success kt-badge--inline kt-badge--pill mt-1" style="font-size: 10px;">Aktif di Hak Akses Unit</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($pejabatNama !== '' || $pejabatJab !== '' || $pejabatNip !== ''): ?>
                                                            <?php if ($pejabatNama !== ''): ?>
                                                                <div class="font-weight-bold text-dark"><?= esc($pejabatNama) ?></div>
                                                            <?php endif; ?>
                                                            <?php if ($pejabatJab !== ''): ?>
                                                                <div class="text-muted" style="font-size: 12px;"><?= esc($pejabatJab) ?></div>
                                                            <?php endif; ?>
                                                            <?php if ($pejabatNip !== ''): ?>
                                                                <div class="text-muted" style="font-size: 11.5px; font-family: monospace;">NIP. <?= esc($pejabatNip) ?></div>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted" style="font-size: 12px;">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <a href="<?= ($update_url ?? '#') . $key ?>" title="Ubah Data" class="btn btn-sm btn-label-brand btn-bold">
                                                            <i class="flaticon2-edit"></i> Ubah
                                                        </a>
                                                        <a href="<?= ($delete_url ?? '#') . $key ?>" title="Hapus Data" id="ts_remove_row<?= $i; ?>" class="ts_remove_row btn btn-sm btn-label-danger btn-bold ml-1">
                                                            <i class="flaticon2-trash"></i> Hapus
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">
                                                    <i class="flaticon2-information d-block mb-2" style="font-size: 2rem; color: #a1a5b7;"></i>
                                                    Belum ada data yang tersedia.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!--end::Section-->
                </div>
            </div>
            <!--end::Portlet-->
        </div>
    </div>
</div>
<!--End::Row-->