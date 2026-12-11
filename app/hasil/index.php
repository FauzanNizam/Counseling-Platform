<?= $this->extend('Modules\Shared\Views\layouts\client') ?>
<?= $this->section('content') ?>

<style>
.result-page { max-width: 1100px; }
.result-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
.result-card { padding:24px; border:1px solid #ebe5f3; border-radius:14px; background:#fff; }
.result-card h2 { color:#381878; font-size:18px; margin:0 0 8px; }
.result-card p { color:#827a94; }
.result-actions { display:flex; gap:10px; margin-top:16px; flex-wrap:wrap; }
.result-btn { display:inline-flex; align-items:center; gap:7px; padding:10px 14px; border-radius:8px; text-decoration:none; font-weight:600; }
.result-btn-primary { background:#6d28d9; color:#fff; }
.result-btn-secondary { background:#f5f0fc; color:#5722a6; }
@media(max-width:720px){ .result-grid{grid-template-columns:1fr;} }
</style>

<header class="dashboard-header">
    <h1>Hasil Konsultasi</h1>
    <p>Ringkasan hasil konsultasi yang telah selesai.</p>
</header>

<div class="result-page">
<?php if (empty($consultations)): ?>
    <section class="schedule-card"><p>Belum ada hasil konsultasi.</p></section>
<?php else: ?>
    <div class="result-grid">
    <?php foreach ($consultations as $item): ?>
        <article class="result-card">
            <h2><?= esc($item['nama_konsultan']) ?></h2>
            <p><?= esc(date('d/m/Y', strtotime($item['tanggal']))) ?> - <?= esc(substr((string) $item['waktu_mulai'], 0, 5)) ?></p>
            <div class="result-actions">
                <a class="result-btn result-btn-primary" href="<?= site_url('client/hasil/' . (int) $item['id_konsultasi']) ?>">Baca Ringkasan</a>
                <a class="result-btn result-btn-secondary" href="<?= site_url('client/hasil/' . (int) $item['id_konsultasi'] . '/download') ?>">Unduh PDF</a>
            </div>
        </article>
    <?php endforeach ?>
    </div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
