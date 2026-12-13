        </main>
    </div>
</div>
<div class="modal" id="modal-logout" role="dialog" aria-modal="true" aria-labelledby="logout-title" hidden>
    <div class="modal-dialog modal-sm modal-center">
        <div class="result-icon result-icon-danger"><?= a_ikon('log-out') ?></div>
        <h2 class="result-title" id="logout-title">Keluar dari Akun?</h2>
        <p class="result-text">Kamu akan keluar dari panel admin Kos Bu Nining.</p>
        <div class="modal-actions modal-actions-split">
            <button type="button" class="btn btn-secondary btn-lg" data-modal-close>Batal</button>
            <a href="<?= e($base) ?>auth/logout.php" class="btn btn-danger btn-lg">Keluar</a>
        </div>
    </div>
</div>
<div class="toast-stack" id="toast-stack" aria-live="polite"></div>
<script src="<?= e($base) ?>assets/js/admin/script.js"></script>
<script src="<?= e($base) ?>assets/js/admin/integrasi.js"></script>
<script src="<?= e($base) ?>assets/js/admin/tabel-ringkas.js"></script>
</body>
</html>
