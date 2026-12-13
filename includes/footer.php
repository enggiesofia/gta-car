</main>

<style>

.site-footer {
    width: 100%;
    margin-top: 45px;
    padding: 35px 0 18px;
    background: rgba(25, 25, 32, 0.55);
    border-top: 1px solid rgba(255, 255, 255, 0.10);
}

.site-footer .footer-wrapper {
    width: 100%;
}

.site-footer .footer-top {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 40px;
    padding-bottom: 30px;
}

.site-footer .footer-heading {
    color: #fff;
    font-size: clamp(30px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.5px;
    line-height: 1.1;
    margin: 0 0 16px;
}

.site-footer .footer-heading span {
    color: #ed91ad;
}

.site-footer .footer-description {
    max-width: 340px;
    color: rgba(255, 255, 255, 0.58);
    font-size: 13px;
    line-height: 1.8;
    margin: 0;
}

/* INFORMASI PERUSAHAAN */

.site-footer .footer-company {
    align-self: center;
    padding-left: 20px;
}

.site-footer .footer-company h3 {
    color: #fff;
    font-size: 22px;
    font-weight: 750;
    margin: 0 0 8px;
}

.site-footer .footer-company h3 span {
    color: #ed91ad;
}

.site-footer .footer-company p {
    color: rgba(255, 255, 255, 0.58);
    font-size: 13px;
    line-height: 1.8;
    margin: 0;
}

/* GARIS PEMISAH */

.site-footer .footer-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.10);
    margin-bottom: 25px;
}

/* KOLOM NAVIGASI */

.site-footer .footer-columns {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
}

.site-footer .footer-column h4 {
    color: #fff;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin: 0 0 14px;
}

.site-footer .footer-column a {
    display: block;
    width: fit-content;
    color: rgba(255, 255, 255, 0.55);
    font-size: 12px;
    text-decoration: none;
    margin-bottom: 10px;
    transition: color 0.2s ease, transform 0.2s ease;
}

.site-footer .footer-column a:hover {
    color: #ed91ad;
    transform: translateX(3px);
}

/* BAGIAN COPYRIGHT */

.site-footer .footer-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 22px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.site-footer .footer-bottom p {
    color: rgba(255, 255, 255, 0.40);
    font-size: 11px;
    margin: 0;
}

/* RESPONSIVE */

@media (max-width: 768px) {
    .site-footer {
        margin-top: 35px;
        padding-top: 28px;
    }

    .site-footer .footer-top {
        grid-template-columns: 1fr;
        gap: 22px;
    }

    .site-footer .footer-company {
        padding-left: 0;
    }

    .site-footer .footer-columns {
        grid-template-columns: repeat(2, 1fr);
        row-gap: 24px;
    }
}

@media (max-width: 420px) {
    .site-footer .footer-heading {
        font-size: 32px;
    }

    .site-footer .footer-bottom {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>

<footer class="site-footer">
    <div class="container footer-wrapper">

        <!-- BAGIAN ATAS -->
        <div class="footer-top">

            <div class="footer-intro">
                <h2 class="footer-heading">
                    Contact<br>
                    <span>Us.</span>
                </h2>

                <p class="footer-description">
                    Butuh bantuan? Hubungi kami untuk informasi rental mobil.
                </p>
            </div>

            <div class="footer-company">
                <h3>GTA<span>CAR.</span></h3>
                <p>Car Rental Service</p>
            </div>

        </div>

        <div class="footer-divider"></div>

        <!-- NAVIGASI -->
        <div class="footer-columns">

            <div class="footer-column">
                <h4>Explore</h4>
                <a href="/gta_car/index.php">Beranda</a>
                <a href="/gta_car/akun.php">Akun Saya</a>
            </div>

            <div class="footer-column">
                <h4>Services</h4>
                <a href="/gta_car/index.php">Rental Mobil</a>
                <a href="/gta_car/ketentuan.php">Ketentuan</a>
            </div>

            <div class="footer-column">
                <h4>Help</h4>
                <a href="/gta_car/faq.php">FAQ</a>
                <a href="/gta_car/ketentuan.php">Informasi</a>
            </div>

            <div class="footer-column">
                <h4>Connect</h4>
                <a href="/gta_car/akun.php">Akun Saya</a>
            </div>

        </div>

        <!-- COPYRIGHT -->
        <div class="footer-bottom">
            <p>© <?= date('Y') ?> GTA CAR. All rights reserved.</p>
            <p>Made with care.</p>
        </div>

    </div>
</footer>

<!-- JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.28/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@14.14.0/dist/motion.js"></script>

<script src="/gta_car/assets/app.js?v=<?= @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>

</body>
</html>