<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'About Us | XGAMERtechnologies Nairobi';
$pageDescription = 'Learn about XGAMERtechnologies at Veteran House, Moi Avenue, Nairobi — custom PC builds, Ex-UK refurbished computers, repairs, trade-ins, and customer rewards.';
$activePage = 'about';

require __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-light border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="display-6 fw-bold mb-3">About XGAMERtechnologies</h1>
                <p class="lead text-secondary mb-3">
                    We are Nairobi&apos;s home for video games, custom-assembled gaming and rendering PCs, and reliable Ex-UK refurbished hardware.
                </p>
                <p class="text-secondary mb-0">
                    From competitive gamers and 3D animators to graphic designers, students, and businesses, our team at Veteran House helps you match the right hardware to your workload and budget.
                </p>
            </div>
            <div class="col-lg-5">
                <div class="hero-media p-2">
                    <?= render_image(
                        'about-showroom',
                        'XGAMERtechnologies showroom and service bench at Veteran House, Moi Avenue, Nairobi',
                        'img-fluid rounded-3 w-100',
                        true,
                        '(max-width: 991px) 100vw, 40vw'
                    ) ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" aria-labelledby="what-we-do-heading">
    <div class="container">
        <h2 id="what-we-do-heading" class="h2 fw-bold mb-4">What We Do</h2>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="surface-card p-4 h-100">
                    <h3 class="h5 fw-bold mb-2">Custom-Built Gaming &amp; Rendering PCs</h3>
                    <p class="text-secondary mb-0">
                        We assemble brand-new systems from trusted manufacturers including ASUS, Corsair, NZXT, Silverstone, MSI, and Thermaltake—stress-tested so you can game or render without bottlenecks.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="surface-card p-4 h-100">
                    <h3 class="h5 fw-bold mb-2">Ex-UK Refurbished Desktops &amp; Laptops</h3>
                    <p class="text-secondary mb-0">
                        Carefully sourced British corporate hardware from HP, Dell, Stone, and IBM. Every unit undergoes bench diagnostics, SSD/RAM verification, and thermal servicing before sale.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="surface-card p-4 h-100">
                    <h3 class="h5 fw-bold mb-2">Repairs, Upgrades &amp; Trade-Ins</h3>
                    <p class="text-secondary mb-0">
                        Need an NVMe SSD upgrade, GPU swap, thermal repaste, or hardware diagnostic? Bring your machine to Shop 501 or trade in eligible hardware toward your next build.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="surface-card p-4 h-100">
                    <h3 class="h5 fw-bold mb-2">Customer Reward Scheme &amp; Games Library</h3>
                    <p class="text-secondary mb-0">
                        Earn member points on hardware purchases for discounted member pricing, and explore thousands of PC, PlayStation (PS2–PS5), PSP, and Xbox titles.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light border-top" aria-labelledby="visit-heading">
    <div class="container">
        <div class="surface-card p-4 p-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 id="visit-heading" class="h3 fw-bold mb-2">Visit Our Nairobi Showroom</h2>
                    <p class="mb-2"><strong>Location:</strong> <?= e(SITE_INFO['address']) ?></p>
                    <p class="mb-2">
                        <strong>Phone:</strong>
                        <a class="footer-link" href="tel:<?= e(SITE_INFO['phone_primary']) ?>"><?= e(SITE_INFO['phone_primary']) ?></a>
                        /
                        <a class="footer-link" href="tel:<?= e(SITE_INFO['phone_secondary']) ?>"><?= e(SITE_INFO['phone_secondary']) ?></a>
                    </p>
                    <p class="text-secondary mb-0"><strong>Hours:</strong> <?= e(SITE_INFO['hours']) ?></p>
                </div>
                <div class="col-lg-4 d-flex flex-column gap-2">
                    <a href="contact.php" class="btn btn-primary btn-touch">Send Us a Message</a>
                    <a href="pc-builder.php" class="btn btn-outline-primary btn-touch">Launch PC Builder</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
