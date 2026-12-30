        </main>
    </div>
</div>

<!-- Mobile Fixed Glass Bottom Navigation (< 768px) -->
<nav class="bottom-nav glass-surface" aria-label="Navigasi bawah">
    <?php if (!empty($isAdminArea)): ?>
        <a href="<?= e(url('admin/index.php')) ?>" class="bottom-nav-item <?= $currentNav === 'admin_dashboard' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('chart_bar', 20) ?>
            <span>Statistik</span>
        </a>
        <a href="<?= e(url('admin/pengguna.php')) ?>" class="bottom-nav-item <?= $currentNav === 'admin_pengguna' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('users', 20) ?>
            <span>Pengguna</span>
        </a>
        <a href="<?= e(url('admin/kategori.php')) ?>" class="bottom-nav-item <?= $currentNav === 'admin_kategori' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('kategori', 20) ?>
            <span>Kategori</span>
        </a>
        <form action="<?= e(url('logout.php')) ?>" method="post" class="bottom-nav-form">
            <?= csrf_field() ?>
            <button type="submit" class="bottom-nav-item">
                <?= finara_icon('logout', 20) ?>
                <span>Keluar</span>
            </button>
        </form>
    <?php else: ?>
        <?php $inMoreMenu = in_array($currentNav, ['tabungan', 'tagihan', 'laporan', 'notifikasi', 'kategori', 'profil'], true); ?>
        <a href="<?= e(url('dashboard.php')) ?>" class="bottom-nav-item <?= $currentNav === 'dashboard' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('dashboard', 20) ?>
            <span>Dashboard</span>
        </a>
        <a href="<?= e(url('transaksi.php')) ?>" class="bottom-nav-item <?= $currentNav === 'transaksi' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('transaksi', 20) ?>
            <span>Transaksi</span>
        </a>
        <button type="button" class="bottom-nav-fab" data-open-modal="quickTxModal" aria-label="Catat transaksi baru">
            <?= finara_icon('plus', 22) ?>
        </button>
        <a href="<?= e(url('anggaran.php')) ?>" class="bottom-nav-item <?= $currentNav === 'anggaran' ? 'active' : '' ?>" data-prefetch>
            <?= finara_icon('anggaran', 20) ?>
            <span>Anggaran</span>
        </a>
        <button type="button" class="bottom-nav-item <?= $inMoreMenu ? 'active' : '' ?>" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileMenuSheet">
            <span class="bottom-ico-wrap">
                <?= finara_icon('more', 20) ?>
                <span class="mini-dot" data-unread-minidot <?= !empty($unreadCount) && $unreadCount > 0 ? '' : 'hidden' ?>></span>
            </span>
            <span>Lainnya</span>
        </button>
    <?php endif; ?>
</nav>

<?php if (empty($isAdminArea) && !empty($activeUser)): ?>
<div class="sheet" id="mobileMenuSheet" aria-hidden="true">
    <div class="sheet-backdrop" data-close-sheet></div>
    <div class="sheet-panel glass-surface" role="dialog" aria-modal="true" aria-labelledby="sheetMenuTitle">
        <div class="sheet-handle" aria-hidden="true"></div>
        <div class="sheet-head">
            <div class="user-mini">
                <div class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($activeUser['nama'] ?? 'U', 0, 1))) ?></div>
                <div class="user-meta">
                    <div class="user-name" id="sheetMenuTitle"><?= e($activeUser['nama'] ?? '') ?></div>
                    <div class="user-email"><?= e(label_profil($activeUser['profil'] ?? null)) ?></div>
                </div>
            </div>
            <button type="button" class="icon-close" data-close-sheet aria-label="Tutup menu">
                <?= finara_icon('x', 18) ?>
            </button>
        </div>
        <div class="sheet-grid">
            <a href="<?= e(url('tabungan.php')) ?>" class="sheet-tile <?= $currentNav === 'tabungan' ? 'active' : '' ?>">
                <?= finara_icon('tabungan', 20) ?>
                <span>Tabungan</span>
            </a>
            <a href="<?= e(url('tagihan.php')) ?>" class="sheet-tile <?= $currentNav === 'tagihan' ? 'active' : '' ?>">
                <?= finara_icon('tagihan', 20) ?>
                <span>Tagihan</span>
            </a>
            <a href="<?= e(url('laporan.php')) ?>" class="sheet-tile <?= $currentNav === 'laporan' ? 'active' : '' ?>">
                <?= finara_icon('laporan', 20) ?>
                <span>Laporan</span>
            </a>
            <a href="<?= e(url('notifikasi.php')) ?>" class="sheet-tile <?= $currentNav === 'notifikasi' ? 'active' : '' ?>" data-no-prefetch>
                <span class="sheet-ico-wrap">
                    <?= finara_icon('notifikasi', 20) ?>
                    <span class="sheet-badge" data-unread-badge <?= !empty($unreadCount) && $unreadCount > 0 ? '' : 'hidden' ?>><?= !empty($unreadCount) ? ($unreadCount > 99 ? '99+' : $unreadCount) : '0' ?></span>
                </span>
                <span>Notifikasi</span>
            </a>
            <a href="<?= e(url('kategori.php')) ?>" class="sheet-tile <?= $currentNav === 'kategori' ? 'active' : '' ?>">
                <?= finara_icon('kategori', 20) ?>
                <span>Kategori</span>
            </a>
            <a href="<?= e(url('profil.php')) ?>" class="sheet-tile <?= $currentNav === 'profil' ? 'active' : '' ?>">
                <?= finara_icon('profil', 20) ?>
                <span>Profil</span>
            </a>
        </div>
        <form action="<?= e(url('logout.php')) ?>" method="post" class="sheet-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-block">
                <?= finara_icon('logout', 16) ?>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="rail-tooltip" id="railTooltip" role="tooltip" aria-hidden="true"></div>
<div class="toast-stack" id="finaraToasts" aria-live="polite" aria-atomic="true"></div>

<div class="modal" id="confirmModal" aria-hidden="true">
    <div class="modal-backdrop" data-confirm-cancel></div>
    <div class="modal-dialog modal-sm glass-surface" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
        <div class="modal-header">
            <h2 id="confirmTitle">Konfirmasi</h2>
            <button type="button" class="icon-close" data-confirm-cancel aria-label="Tutup">
                <?= finara_icon('x', 18) ?>
            </button>
        </div>
        <p id="confirmMessage" class="modal-desc">Lanjutkan tindakan ini?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" data-confirm-cancel>Batal</button>
            <button type="button" class="btn btn-danger" id="confirmOkBtn">Hapus</button>
        </div>
    </div>
</div>

<?php if (!empty($activeUser) && ($activeUser['peran'] ?? '') === 'PENGGUNA'): ?>
<div class="modal" id="quickTxModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog glass-surface" role="dialog" aria-labelledby="quickTxTitle" aria-modal="true">
        <div class="modal-header">
            <h2 id="quickTxTitle">Catat transaksi</h2>
            <button type="button" class="icon-close" data-close-modal aria-label="Tutup">
                <?= finara_icon('x', 18) ?>
            </button>
        </div>
        <form action="<?= e(url('transaksi.php')) ?>" method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="tambah">
            <input type="hidden" name="redirect_to" value="<?= e($_SERVER['REQUEST_URI'] ?? url('dashboard.php')) ?>">

            <div class="segmented" data-jenis-toggle="quick">
                <label class="seg-option">
                    <input type="radio" name="jenis" value="PENGELUARAN" checked>
                    <span>Pengeluaran</span>
                </label>
                <label class="seg-option">
                    <input type="radio" name="jenis" value="PEMASUKAN">
                    <span>Pemasukan</span>
                </label>
            </div>

            <div class="form-group">
                <label for="quick_jumlah">Nominal</label>
                <div class="nominal-hero-wrap">
                    <span class="nominal-hero-prefix" aria-hidden="true">Rp</span>
                    <input type="text" id="quick_jumlah" name="jumlah" class="nominal-hero-input tabular" inputmode="numeric" enterkeyhint="next" placeholder="0" data-rupiah="1" data-autofocus="1" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="quick_kategori">Kategori</label>
                    <select id="quick_kategori" name="id_kategori" required data-kat-filter="quick">
                        <option value="">Pilih kategori</option>
                        <?php foreach ($quickKategori as $kat): ?>
                            <option value="<?= e($kat['id']) ?>" data-jenis="<?= e($kat['jenis']) ?>">
                                <?= e($kat['nama']) ?><?= (int)$kat['is_bawaan'] === 0 ? ' (Pribadi)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="quick_tanggal">Tanggal</label>
                    <input type="date" id="quick_tanggal" name="tanggal" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="quick_catatan">Catatan (opsional)</label>
                <input type="text" id="quick_catatan" name="catatan" maxlength="500" enterkeyhint="done" placeholder="Keterangan singkat">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="<?= e(url('assets/js/app.js?v=24')) ?>" defer></script>
<?php if (!empty($inlineScripts)): ?>
    <?= $inlineScripts ?>
<?php endif; ?>
</body>
</html>
