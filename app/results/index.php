<?= $this->extend('Modules\Shared\Views\layouts\psychologist') ?>
<?= $this->section('content') ?>

<div class="dashboard-header">
    <h1>Hasil Konsultasi</h1>
    <p>Kelola ringkasan hasil konsultasi yang telah selesai.</p>
</div>

<section class="schedule-card psychologist-schedule">
    <div class="psychologist-schedule__header">
        <div>
            <h2>Daftar Konsultasi Selesai</h2>
            <p>Ringkasan dapat dilihat oleh klien yang bersangkutan.</p>
        </div>
    </div>

    <?php if (empty($consultations)): ?>
        <div class="psychologist-schedule__empty">
            Belum ada konsultasi selesai.
        </div>
    <?php else: ?>
        <div class="psychologist-schedule__table-wrap">
            <table class="psychologist-schedule__table">
                <thead>
                    <tr>
                        <th>Klien</th>
                        <th>Tanggal</th>
                        <th>Status Ringkasan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($consultations as $item): ?>
                    <tr>
                        <td><?= esc($item['nama_klien']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($item['tanggal']))) ?></td>
                        <td>
                            <?= !empty($item['catatan']) ? 'Sudah dibuat' : 'Belum dibuat' ?>
                        </td>
                        <td>
                            <a class="psy-btn psy-btn--primary" href="<?= site_url('psychologist/results/' . (int) $item['id_konsultasi']) ?>">
                                <?= !empty($item['catatan']) ? 'Lihat/Edit' : 'Isi Ringkasan' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
