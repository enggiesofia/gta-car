</main>
<footer class="site-footer py-4 mt-5">
    <div class="container footer-min">
        <div class="footer-brand">GTA<span>CAR.</span></div>
        <nav class="footer-links">
            <a href="<?= $root_prefix ?? '' ?>index.php">Beranda</a>
            <a href="<?= $root_prefix ?? '' ?>cars.php">Daftar Mobil</a>
            <a href="<?= $root_prefix ?? '' ?>faq.php">FAQ</a>
            <a href="<?= $root_prefix ?? '' ?>ketentuan.php">Informasi</a>
            <a href="https://wa.me/6282232843445" target="_blank" rel="noopener">WhatsApp</a>
        </nav>
        <span class="footer-copy">© <?= date('Y') ?> GTACAR</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js"></script>
<?php if (!preg_match('/Mobi|Android|iPhone|iPad|iPod/i', $_SERVER['HTTP_USER_AGENT'] ?? '')): ?>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.28/dist/lenis.min.js"></script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/motion@14.14.0/dist/motion.js"></script>
<script src="<?= $root_prefix ?? '' ?>assets/app.js?v=<?= @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>

</html>