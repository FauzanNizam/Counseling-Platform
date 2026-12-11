<?= $this->extend('Modules\Shared\Views\layouts\psychologist') ?>

<?= $this->section('content') ?>

<?php
$schedules = $schedules ?? [];

$days = [
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu'
];

$serviceTypes = [
    'Online' => 'Konseling Online',
    'Pick-up' => 'Konseling Pick-up'
];

$success = session()->getFlashdata('success');
$error = session()->getFlashdata('error');

$groupedSchedules = [
    'Online' => [],
    'Pick-up' => []
];

foreach ($schedules as $schedule) {
    $type = $schedule['tipe_layanan'] ?? 'Online';

    if (isset($groupedSchedules[$type])) {
        $groupedSchedules[$type][] = $schedule;
    }
}
?>

<div class="dashboard-header">
    <h1>Jadwal Praktik</h1>
    <p>Atur jadwal, kategori layanan, dan tarif konsultasi Anda.</p>
</div>

<div class="psy-practice">

    <?php if ($success): ?>
        <div class="psy-alert psy-alert--success" role="alert">
            <?= esc($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="psy-alert psy-alert--error" role="alert">
            <?= esc($error) ?>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH JADWAL -->
    <section class="psy-practice__card">

        <div class="psy-practice__heading">
            <div>
                <h2>Tambah Jadwal Praktik</h2>
                <p>
                    Tentukan kategori layanan, hari, jam, dan tarif konsultasi.
                </p>
            </div>
        </div>

        <form
            action="<?= site_url('psychologist/practice-schedule/store') ?>"
            method="post"
            class="psy-practice__form">
            <?= csrf_field() ?>

            <div class="psy-practice__fields">

                <!-- KATEGORI -->
                <div class="psy-practice__field">
                    <label for="practiceType">Kategori Konseling</label>

                    <select
                        id="practiceType"
                        name="tipe_layanan"
                        required>
                        <option value="">-- Pilih Kategori --</option>

                        <?php foreach ($serviceTypes as $value => $label): ?>
                            <option
                                value="<?= esc($value, 'attr') ?>"
                                <?= old('tipe_layanan', 'Online') === $value ? 'selected' : '' ?>>
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- HARI -->
                <div class="psy-practice__field">
                    <label for="practiceHari">Hari Praktik</label>

                    <select id="practiceHari" name="hari" required>
                        <option value="">-- Pilih Hari --</option>

                        <?php foreach ($days as $day): ?>
                            <option
                                value="<?= esc($day, 'attr') ?>"
                                <?= old('hari') === $day ? 'selected' : '' ?>>
                                <?= esc($day) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- JAM MULAI -->
                <div class="psy-practice__field">
                    <label for="practiceStart">Jam Mulai</label>

                    <input
                        id="practiceStart"
                        type="time"
                        name="jam_mulai"
                        value="<?= esc(old('jam_mulai', '09:00'), 'attr') ?>"
                        required>
                </div>

                <!-- JAM SELESAI -->
                <div class="psy-practice__field">
                    <label for="practiceEnd">Jam Selesai</label>

                    <input
                        id="practiceEnd"
                        type="time"
                        name="jam_selesai"
                        value="<?= esc(old('jam_selesai', '17:00'), 'attr') ?>"
                        required>
                </div>

                <!-- TARIF -->
                <div class="psy-practice__field">
                    <label for="practiceTarif">Tarif per Jam (Rp)</label>

                    <input
                        id="practiceTarif"
                        type="number"
                        name="tarif_per_jam"
                        min="1"
                        step="0.01"
                        placeholder="Contoh: 100000"
                        value="<?= esc(old('tarif_per_jam'), 'attr') ?>"
                        required>
                </div>

                <!-- KUOTA -->
                <div class="psy-practice__field">
                    <label for="practiceQuota">Kuota Konsultasi</label>

                    <input
                        id="practiceQuota"
                        type="number"
                        name="kuota"
                        min="1"
                        max="100"
                        value="<?= esc(old('kuota', '4'), 'attr') ?>"
                        required>
                </div>

            </div>

            <div class="psy-practice__form-footer">
                <p>
                    Jadwal tidak boleh bertabrakan dengan jadwal layanan lainnya.
                </p>

                <button type="submit" class="psy-btn psy-btn--primary">
                    + Tambah Jadwal
                </button>
            </div>

        </form>

    </section>

    <!-- DAFTAR JADWAL PER KATEGORI -->
    <?php foreach ($serviceTypes as $type => $label): ?>

        <?php $typeSchedules = $groupedSchedules[$type]; ?>

        <section class="psy-practice__card">

            <div class="psy-practice__heading">
                <div>
                    <h2><?= esc($label) ?></h2>
                    <p>
                        Kelola jadwal khusus layanan
                        <?= esc($type) ?>.
                    </p>
                </div>

                <span class="psychologist-schedule__count">
                    <?= count($typeSchedules) ?> Jadwal
                </span>
            </div>

            <?php if (empty($typeSchedules)): ?>

                <div class="psychologist-schedule__empty">
                    Belum ada jadwal <?= esc($label) ?>.
                    Tambahkan melalui formulir di atas.
                </div>

            <?php else: ?>

                <div class="psy-practice__table-wrap">

                    <table class="psy-practice__table">

                        <thead>
                            <tr>
                                <th>Hari</th>
                                <th>Jam Praktik</th>
                                <th>Tarif / Jam</th>
                                <th>Kuota</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($typeSchedules as $schedule): ?>

                                <?php
                                $id = (int) $schedule['id_jadwal'];

                                $active = (int) $schedule['is_aktif'] === 1;

                                $start = substr($schedule['jam_mulai'], 0, 5);
                                $end = substr($schedule['jam_selesai'], 0, 5);

                                $tarif = (float) ($schedule['tarif_per_jam'] ?? 0);
                                ?>

                                <tr>

                                    <td class="psy-practice__day">
                                        <?= esc($schedule['hari']) ?>
                                    </td>

                                    <td>
                                        <?= esc($start) ?>–<?= esc($end) ?>
                                    </td>

                                    <td>
                                        Rp<?= esc(number_format($tarif, 0, ',', '.')) ?>
                                    </td>

                                    <td>
                                        <?= esc($schedule['kuota']) ?>
                                    </td>

                                    <td>
                                        <span class="psy-practice__status <?= $active ? 'is-active' : 'is-inactive' ?>">
                                            <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>

                                    <td>

                                        <div class="psy-actions">

                                            <!-- EDIT -->
                                            <button
                                                type="button"
                                                class="psy-btn psy-btn--secondary js-edit-practice"

                                                data-action="<?= esc(
                                                                    site_url(
                                                                        'psychologist/practice-schedule/' .
                                                                            $id . '/update'
                                                                    ),
                                                                    'attr'
                                                                ) ?>"

                                                data-hari="<?= esc($schedule['hari'], 'attr') ?>"
                                                data-start="<?= esc($start, 'attr') ?>"
                                                data-end="<?= esc($end, 'attr') ?>"
                                                data-quota="<?= esc($schedule['kuota'], 'attr') ?>"
                                                data-tipe-layanan="<?= esc($type, 'attr') ?>"
                                                data-tarif="<?= esc($schedule['tarif_per_jam'] ?? '', 'attr') ?>">
                                                Edit
                                            </button>

                                            <!-- TOGGLE -->
                                            <form
                                                action="<?= site_url(
                                                            'psychologist/practice-schedule/' .
                                                                $id . '/toggle'
                                                        ) ?>"
                                                method="post">
                                                <?= csrf_field() ?>

                                                <button
                                                    type="button"
                                                    class="psy-btn <?= $active ? 'psy-btn--reject' : 'psy-btn--accept' ?> js-toggle-practice"
                                                    data-label="<?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                    <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>


                                            <!-- HAPUS JADWAL -->
                                            <form
                                                action="<?= site_url(
                                                            'psychologist/practice-schedule/' . $id . '/delete'
                                                        ) ?>"
                                                method="post">
                                                <?= csrf_field() ?>

                                                <button
                                                    type="button"
                                                    class="psy-btn psy-btn--reject js-delete-practice"
                                                    data-hari="<?= esc($schedule['hari'], 'attr') ?>"
                                                    data-tipe="<?= esc($type, 'attr') ?>">
                                                    Hapus
                                                </button>
                                            </form>


                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    <?php endforeach; ?>

</div>


<!-- MODAL EDIT JADWAL -->
<div
    class="psy-practice-modal"
    id="practiceEditModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="practiceEditTitle"
    aria-hidden="true">

    <div class="psy-practice-modal__backdrop" data-close-practice-edit></div>

    <div class="psy-practice-modal__dialog">

        <h2 id="practiceEditTitle">Edit Jadwal Praktik</h2>

        <p>Perbarui kategori, hari, jam, tarif, atau kuota konsultasi.</p>

        <form id="practiceEditForm" method="post">

            <?= csrf_field() ?>

            <div class="psy-practice__field">
                <label for="editTipeLayanan">Kategori Konseling</label>

                <select id="editTipeLayanan" name="tipe_layanan" required>
                    <?php foreach ($serviceTypes as $value => $label): ?>
                        <option value="<?= esc($value, 'attr') ?>">
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="psy-practice__field">
                <label for="editHari">Hari Praktik</label>

                <select id="editHari" name="hari" required>
                    <?php foreach ($days as $day): ?>
                        <option value="<?= esc($day, 'attr') ?>">
                            <?= esc($day) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="psy-practice__field">
                <label for="editStart">Jam Mulai</label>

                <input
                    id="editStart"
                    name="jam_mulai"
                    type="time"
                    required>
            </div>

            <div class="psy-practice__field">
                <label for="editEnd">Jam Selesai</label>

                <input
                    id="editEnd"
                    name="jam_selesai"
                    type="time"
                    required>
            </div>

            <div class="psy-practice__field">
                <label for="editTarif">Tarif per Jam (Rp)</label>

                <input
                    id="editTarif"
                    name="tarif_per_jam"
                    type="number"
                    min="1"
                    step="0.01"
                    required>
            </div>

            <div class="psy-practice__field">
                <label for="editQuota">Kuota Konsultasi</label>

                <input
                    id="editQuota"
                    name="kuota"
                    type="number"
                    min="1"
                    max="100"
                    required>
            </div>

            <div class="psy-practice-modal__actions">

                <button
                    type="button"
                    class="psy-btn psy-btn--secondary"
                    data-close-practice-edit>
                    Batal
                </button>

                <button
                    type="submit"
                    class="psy-btn psy-btn--primary">
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>


<!-- MODAL KONFIRMASI AKTIF / NONAKTIF -->
<div
    class="psy-modal"
    id="practiceToggleModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="practiceToggleTitle"
    aria-describedby="practiceToggleMessage"
    aria-hidden="true">

    <div class="psy-modal__backdrop" data-close-practice-toggle></div>

    <div class="psy-modal__dialog">

        <div class="psy-modal__icon" aria-hidden="true">!</div>

        <h2 id="practiceToggleTitle">Konfirmasi</h2>

        <p id="practiceToggleMessage"></p>

        <div class="psy-modal__actions">

            <button
                type="button"
                class="psy-modal__cancel"
                data-close-practice-toggle>
                Batal
            </button>

            <button
                type="button"
                class="psy-modal__confirm"
                id="practiceToggleConfirm">
                Ya, Lanjutkan
            </button>

        </div>

    </div>

</div>


<!-- MODAL KONFIRMASI HAPUS -->
<div
    class="psy-modal"
    id="practiceDeleteModal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="practiceDeleteTitle"
    aria-hidden="true"
>
    <div
        class="psy-modal__backdrop"
        data-close-practice-delete
    ></div>

    <div class="psy-modal__dialog">

        <div class="psy-modal__icon" aria-hidden="true">!</div>

        <h2 id="practiceDeleteTitle">Hapus Jadwal Praktik?</h2>

        <p id="practiceDeleteMessage">
            Apakah Anda yakin ingin menghapus jadwal ini?
            Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="psy-modal__actions">

            <button
                type="button"
                class="psy-modal__cancel"
                data-close-practice-delete
            >
                Batal
            </button>

            <button
                type="button"
                class="psy-modal__confirm"
                id="practiceDeleteConfirm"
            >
                Ya, Hapus
            </button>

        </div>

    </div>
</div>


<?= $this->endSection() ?>