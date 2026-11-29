<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <?= view('partials/account_sidebar') ?>
            </div>

            <div class="col-lg-9">
                <div class="glow-card p-4 mb-4">
                    <h5 class="font-serif-luxury fw-bold mb-3">Tambah / Edit Alamat Pengiriman</h5>
                    <form action="<?= site_url('account/addresses/save') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="address_id" id="addrIdInput" value="">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Label Alamat</label>
                                <input type="text" name="label" id="addrLabel" class="form-control" placeholder="Rumah / Kantor / Kos" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Nama Penerima</label>
                                <input type="text" name="recipient_name" id="addrName" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">No. WhatsApp</label>
                                <input type="text" name="phone" id="addrPhone" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Provinsi</label>
                                <select name="province" id="addrProv" class="form-select" required>
                                    <?php foreach ($provinces as $pr): ?>
                                        <option value="<?= esc($pr) ?>"><?= esc($pr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kabupaten / Kota</label>
                                <input type="text" name="city" id="addrCity" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kecamatan &amp; Kode Pos</label>
                                <div class="input-group">
                                    <input type="text" name="district" id="addrDist" class="form-control" placeholder="Kecamatan" required>
                                    <input type="text" name="postal_code" id="addrPost" class="form-control" placeholder="Kode Pos" style="max-width: 95px;" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                                <textarea name="address_line" id="addrLine" rows="2" class="form-control" required></textarea>
                            </div>
                            <div class="col-12 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addrDef">
                                    <label class="form-check-label small" for="addrDef">Jadikan alamat utama</label>
                                </div>
                                <button type="submit" class="btn btn-glow btn-sm px-4">Simpan Alamat</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="row g-3">
                    <?php foreach ($addresses as $ad): ?>
                    <div class="col-md-6">
                        <div class="glow-card p-3.5 p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold"><?= esc($ad['label']) ?></span>
                                    <?php if ((int) $ad['is_default'] === 1): ?>
                                        <span class="badge rounded-pill bg-soft-pink text-rose">Utama</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small fw-semibold"><?= esc($ad['recipient_name']) ?> &bull; <?= esc($ad['phone']) ?></div>
                                <div class="small text-muted mt-1">
                                    <?= esc($ad['address_line']) ?>, Kec. <?= esc($ad['district']) ?>, <?= esc($ad['city']) ?>, <?= esc($ad['province']) ?> <?= esc($ad['postal_code']) ?>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-3 pt-2 border-top">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 js-edit-addr"
                                        data-id="<?= (int) $ad['id'] ?>"
                                        data-label="<?= esc($ad['label']) ?>"
                                        data-name="<?= esc($ad['recipient_name']) ?>"
                                        data-phone="<?= esc($ad['phone']) ?>"
                                        data-prov="<?= esc($ad['province']) ?>"
                                        data-city="<?= esc($ad['city']) ?>"
                                        data-dist="<?= esc($ad['district']) ?>"
                                        data-post="<?= esc($ad['postal_code']) ?>"
                                        data-line="<?= esc($ad['address_line']) ?>"
                                        data-def="<?= (int) $ad['is_default'] ?>">Edit</button>
                                <form action="<?= site_url('account/addresses/' . (int) $ad['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus alamat ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-addr').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('addrIdInput').value = btn.dataset.id;
        document.getElementById('addrLabel').value = btn.dataset.label;
        document.getElementById('addrName').value = btn.dataset.name;
        document.getElementById('addrPhone').value = btn.dataset.phone;
        document.getElementById('addrProv').value = btn.dataset.prov;
        document.getElementById('addrCity').value = btn.dataset.city;
        document.getElementById('addrDist').value = btn.dataset.dist;
        document.getElementById('addrPost').value = btn.dataset.post;
        document.getElementById('addrLine').value = btn.dataset.line;
        document.getElementById('addrDef').checked = btn.dataset.def === '1';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});
</script>
<?= $this->endSection() ?>
