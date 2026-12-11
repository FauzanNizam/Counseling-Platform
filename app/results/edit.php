<?= $this->extend('Modules\Shared\Views\layouts\psychologist') ?>
<?= $this->section('content') ?>

<div class="dashboard-header">
    <h1>Ringkasan Hasil Konsultasi</h1>
    <p><?= esc($consultation['nama_klien']) ?> - <?= esc(date('d/m/Y', strtotime($consultation['tanggal']))) ?></p>
</div>

<section class="schedule-card psychologist-schedule">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif ?>

    <form method="post" action="<?= site_url('psychologist/results/' . (int) $consultation['id_konsultasi']) ?>">
        <?= csrf_field() ?>
        <div style="margin-bottom:20px;">
            <label for="catatan" style="display:block;font-weight:700;margin-bottom:8px;">Ringkasan Hasil *</label>
            <textarea id="catatan" name="catatan" required maxlength="10000" rows="8"
                style="width:100%;padding:12px;border:1px solid #ddd;border-radius:10px;"
            ><?= esc(old('catatan', $report['catatan'] ?? '')) ?></textarea>
        </div>
        <div style="margin-bottom:24px;">
            <label for="rekomendasi" style="display:block;font-weight:700;margin-bottom:8px;">Rekomendasi</label>
            <textarea id="rekomendasi" name="rekomendasi" maxlength="10000" rows="6"
                style="width:100%;padding:12px;border:1px solid #ddd;border-radius:10px;"
            ><?= esc(old('rekomendasi', $report['rekomendasi'] ?? '')) ?></textarea>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="psy-btn psy-btn--primary">Simpan Ringkasan</button>
            <?php if (!empty($report)): ?>
                <a class="psy-btn psy-btn--secondary" href="<?= site_url('psychologist/results/' . (int) $consultation['id_konsultasi'] . '/download') ?>">Unduh PDF</a>
            <?php endif ?>
            <a class="psy-btn psy-btn--secondary" href="<?= site_url('psychologist/results') ?>">Kembali</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
