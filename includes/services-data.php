<?php
declare(strict_types=1);

/**
 * Central service catalog, workflow steps, and FAQs for services.php.
 * Turnarounds/prices marked "Quote after diagnosis" are listed in TODO_CONFIRM.md.
 */

const SERVICES_LIST = [
    [
        'id' => 'pc-laptop-repairs',
        'name' => 'PC & Laptop Repairs',
        'description' => 'Motherboard, power jack, screen, hinge, keyboard, and cooling repairs for desktops and laptops.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/refurbished-computers-1000.webp',
        'alt' => 'Business laptop ready for hardware inspection and repair',
    ],
    [
        'id' => 'hardware-upgrades',
        'name' => 'Hardware Upgrades',
        'description' => 'NVMe SSD, RAM, graphics card, and power supply upgrades with compatibility checks.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/graphics-cards-1000.webp',
        'alt' => 'Dedicated graphics card ready for desktop hardware upgrade',
    ],
    [
        'id' => 'custom-pc-assembly',
        'name' => 'Custom PC Assembly',
        'description' => 'Full gaming or rendering rig assembly, clean cable routing, BIOS setup, and thermal stress testing.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/gaming-computers-1000.webp',
        'alt' => 'Custom-built gaming desktop PC with airflow mesh front panel',
    ],
    [
        'id' => 'hardware-trade-ins',
        'name' => 'Hardware Trade-Ins',
        'description' => 'Bring in eligible working laptops, desktops, GPUs, or consoles for bench valuation toward an upgrade.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/processors-1000.webp',
        'alt' => 'Desktop processor hardware evaluated for trade-in',
    ],
    [
        'id' => 'os-software-install',
        'name' => 'Operating System & Software Installation',
        'description' => 'Clean Windows or Linux installation, genuine driver setup, and essential productivity software.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/services/os-install.svg',
        'alt' => 'Operating system and driver installation progress illustration',
    ],
    [
        'id' => 'virus-removal-cleaning',
        'name' => 'Virus Removal & Cleaning',
        'description' => 'Malware cleanup, browser hijack removal, internal dust cleaning, and fresh thermal paste.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/services/virus-cleaning.svg',
        'alt' => 'Security shield representing virus removal and system cleaning',
    ],
    [
        'id' => 'diagnostics',
        'name' => 'Diagnostics',
        'description' => 'Bench testing for no-boot, overheating, random shutdowns, and failing storage or memory.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/services/diagnostics.svg',
        'alt' => 'Hardware diagnostic waveform and bench test readout',
    ],
    [
        'id' => 'data-backup-recovery',
        'name' => 'Data Backup & Recovery',
        'description' => 'Safe file transfer before upgrades and recovery from formatted, slow, or unreadable drives.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/storage-1000.webp',
        'alt' => 'NVMe SSD storage drive for data backup and recovery',
    ],
    [
        'id' => 'console-repairs',
        'name' => 'Console Repairs',
        'description' => 'PlayStation and Xbox HDMI port, thermal servicing, fan replacement, and controller stick drift fixes.',
        'turnaround' => 'Quote after diagnosis',
        'image' => 'assets/img/categories/gamepads-wheels-1000.webp',
        'alt' => 'Gaming console controller and racing wheel hardware',
    ],
];

const SERVICE_STEPS = [
    [
        'step' => '1',
        'title' => 'Bring it in',
        'detail' => 'Book online or walk into Shop 501, Veteran House, Moi Avenue with your device.',
    ],
    [
        'step' => '2',
        'title' => 'We diagnose',
        'detail' => 'Our technicians run bench checks to pinpoint the exact fault or upgrade path.',
    ],
    [
        'step' => '3',
        'title' => 'You approve the quote',
        'detail' => 'We share a clear cost and turnaround estimate before any work begins.',
    ],
    [
        'step' => '4',
        'title' => 'We fix it',
        'detail' => 'Once approved, we complete the repair, stress-test it, and notify you for pickup.',
    ],
];

const SERVICE_FAQS = [
    [
        'q' => 'Do I need an appointment before visiting Shop 501?',
        'a' => 'Walk-ins are welcome Monday to Saturday, 8:30 AM to 6:30 PM. Booking online lets us reserve bench time and parts ahead of your visit.',
    ],
    [
        'q' => 'Will you repair or replace parts without my approval?',
        'a' => 'No. We always share the diagnosis and quote first, and only proceed after you confirm.',
    ],
    [
        'q' => 'How does a hardware trade-in work?',
        'a' => 'Bring your working component, laptop, or console to Veteran House. We test its condition on the bench and apply its value toward your next build or upgrade.',
    ],
    [
        'q' => 'Is my data safe during repairs or OS installs?',
        'a' => 'Let us know before we begin if you need files preserved. We can run a full backup before any OS reinstall or drive swap.',
    ],
];
