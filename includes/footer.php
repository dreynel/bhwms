<?php
if (is_spa_request() || defined('INSIDE_MAIN_CONTAINER')): ?>
    </div> <!-- /#spa-page-fragment -->
    <?php include __DIR__ . '/swal.php'; ?>
<?php return; endif; ?>

            </div> <!-- /#app-dynamic-container -->
        </main>
    </div>

    <!-- Modular SweetAlert2 Notifications & Confirmation Handler -->
    <?php include __DIR__ . '/swal.php'; ?>
    <script src="<?= asset_url('assets/js/spa-router.js') ?>"></script>
</body>
</html>
