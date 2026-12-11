<?= $this->extend('Modules\Shared\Views\layouts\client') ?>
<?= $this->section('content') ?>

<style>
.result-detail { max-width:900px; background:#fff; border:1px solid #ebe5f3; border-radius:14px; padding:28px; }
.result-detail h2 { color:#381878; }
.result-section { margin-top:22px; padding:20px; border-radius:10px; background:#f9f7fc; }
.result-section h3 { margin:0 0 10px; color:#5722a6; }
.result-section p { white-space:pre-line; line-height:1.7; color:#292436; }
.result-actions { display:flex; gap:10px; margin-top:24px; flex-wrap:wrap; }
.result-btn { display:inline-flex; padding:10px 14px; border-radius:8px; text-decoration:none; font-weight:600; }
.result-btn-primary { background:#6d28d9; color:#fff; }
.result-btn-secondary { background:#f5f0fc; color:#5722a6; }
</style>

<header class="dashboard-header">
    <h1>Ringkasan Hasil Konsultasi</h1>
    <p><?= esc($consultation['nama_konsultan']) ?> - <?= esc(date('d/m/Y', strtotime($consultation['tanggal']))) ?></p>
</header>

<article class="result-detail">
    <section class="result-section">
        <h3>Ringkasan Hasil</h3>
        <p><?= esc($report['catatan'] ?: '-') ?></p>
    </section>
    <section class="result-section">
        <h3>Rekomendasi</h3>
        <p><?= esc($report['rekomendasi'] ?: '-') ?></p>
    </section>
    <div class="result-actions">
        <a class="result-btn result-btn-primary" href="<?= site_url('client/hasil/' . (int) $consultation['id_konsultasi'] . '/download') ?>">Unduh PDF</a>
        <a class="result-btn result-btn-secondary" href="<?= site_url('client/hasil') ?>">Kembali</a>
    </div>
</article>
<?= $this->endSection() ?>
