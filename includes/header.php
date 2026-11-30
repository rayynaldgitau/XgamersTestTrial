<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? SITE_INFO['name'] . ' | ' . SITE_INFO['tagline'];
$pageDescription = $pageDescription ?? 'Custom gaming & rendering PCs, Ex-UK refurbished laptops & desktops, components, consoles, and games in Nairobi, Kenya.';
$activePage = $activePage ?? 'home';
$headerSearchQuery = $searchQuery ?? '';
$headerCategory = $selectedCategory ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%231d4ed8'/%3E%3Ctext x='16' y='21' font-family='Arial,sans-serif' font-size='14' font-weight='bold' fill='white' text-anchor='middle'%3EXG%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header id="siteHeader" class="site-header border-bottom bg-white sticky-top">
        <div class="container py-2">
            <div class="header-shell">
                <a class="header-brand navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
                    <span class="brand-mark" aria-hidden="true">XG</span>
                    <span>XGAMER<span class="brand-sub d-none d-sm-inline">technologies</span></span>
                </a>

                <nav class="header-nav" aria-label="Primary navigation">
                    <div class="collapse navbar-collapse d-lg-block" id="primaryNav">
                        <ul class="header-nav-list list-unstyled mb-0">
                            <?php foreach (NAV_ITEMS as $item): ?>
                                <?php $isCurrent = ($activePage === $item['key']); ?>
                                <?php if ($item['key'] === 'shop'): ?>
                                    <li class="nav-item nav-dropdown">
                                        <a class="nav-link d-lg-none<?= $isCurrent ? ' active fw-semibold' : '' ?>"
                                           href="shop.php"
                                           <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                            Shop
                                        </a>
                                        <button type="button"
                                                id="shopDropdownBtn"
                                                class="nav-link nav-dropdown-trigger d-none d-lg-inline-flex<?= $isCurrent ? ' active fw-semibold' : '' ?>"
                                                aria-expanded="false"
                                                aria-controls="shopDropdownMenu"
                                                aria-haspopup="true"
                                                <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                            <span>Shop</span>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m6 9 6 6 6-6"/>
                                            </svg>
                                        </button>
                                        <div id="shopDropdownMenu" class="nav-dropdown-menu shadow-lg border bg-white rounded-3 p-2" hidden>
                                            <?php foreach (PRODUCT_CATEGORIES as $slug => $label): ?>
                                                <?php $isCatCurrent = ($isCurrent && $headerCategory === $slug); ?>
                                                <a href="<?= e(build_shop_url(['category' => $slug])) ?>"
                                                   class="nav-dropdown-item<?= $isCatCurrent ? ' is-active' : '' ?>"
                                                   <?= $isCatCurrent ? 'aria-current="page"' : '' ?>>
                                                    <?= e($label) ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </li>
                                <?php else: ?>
                                    <li class="nav-item">
                                        <a class="nav-link<?= $isCurrent ? ' active fw-semibold' : '' ?>"
                                           href="<?= e($item['href']) ?>"
                                           <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                            <?= e($item['label']) ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <li class="nav-item d-lg-none pt-1">
                                <a href="contact.php" class="btn btn-outline-primary btn-sm btn-touch w-100">Login</a>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div class="header-actions d-flex align-items-center gap-2">
                    <form action="shop.php" method="get" role="search" class="header-search-form">
                        <?php if ($headerCategory !== '' && $headerCategory !== 'all'): ?>
                            <input type="hidden" name="category" value="<?= e($headerCategory) ?>">
                        <?php endif; ?>
                        <label class="visually-hidden" for="headerSearchInput">Search games, PCs, and accessories</label>
                        <div class="input-group">
                            <input type="search"
                                   id="headerSearchInput"
                                   name="q"
                                   value="<?= e($headerSearchQuery) ?>"
                                   class="form-control form-control-sm"
                                   placeholder="Search games, GPUs..."
                                   maxlength="100">
                            <button type="submit" class="btn btn-primary btn-sm btn-touch px-2 px-sm-3" aria-label="Search catalog">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path d="m21 21-4.3-4.3"/>
                                </svg>
                            </button>
                        </div>
                    </form>

                    <button type="button"
                            id="cartOpenBtn"
                            class="btn btn-outline-primary btn-sm btn-touch px-2 px-sm-3 text-nowrap"
                            aria-controls="cartDrawer"
                            aria-expanded="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="8" cy="21" r="1"/>
                            <circle cx="19" cy="21" r="1"/>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                        </svg>
                        <span class="d-none d-xl-inline">Cart</span>
                        <span class="visually-hidden">Open shopping cart, items:</span>
                        <span id="cartCountBadge" class="badge rounded-pill bg-primary text-white" aria-live="polite">0</span>
                    </button>

                    <a href="contact.php" class="btn btn-outline-primary btn-sm btn-touch d-none d-lg-inline-flex text-nowrap px-3">
                        Login
                    </a>

                    <button class="navbar-toggler d-lg-none"
                            type="button"
                            id="navToggleBtn"
                            aria-controls="primaryNav"
                            aria-expanded="false"
                            aria-label="Toggle navigation menu">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
