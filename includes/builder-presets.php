<?php
declare(strict_types=1);

/**
 * Beginner-friendly PC Builder wizard steps, goals, budgets, and suggested builds.
 * Every part ID references an entry in PRODUCTS (includes/data.php).
 */
const BUILDER_STEPS = [
    [
        'key' => 'goal',
        'label' => 'Your goal',
        'title' => 'What will you mainly use this PC for?',
        'plain_term' => 'Your goal',
        'explanation' => 'Pick what you do most and your budget. We will suggest a ready-to-go build you can use right away or change step by step.',
        'whats_this' => 'Different tasks need different parts. Gaming needs a strong graphics card, while study and office work need less.',
        'optional' => false,
    ],
    [
        'key' => 'cpu',
        'label' => 'Processor (CPU)',
        'title' => 'Choose a Processor (CPU)',
        'plain_term' => 'Processor (CPU)',
        'category' => 'processors',
        'explanation' => 'The processor is the brain of the computer. It decides how fast everything runs.',
        'whats_this' => 'CPU stands for Central Processing Unit. A faster processor opens apps quicker and handles more work at once without slowing down.',
        'optional' => false,
    ],
    [
        'key' => 'gpu',
        'label' => 'Graphics card (GPU)',
        'title' => 'Choose a Graphics card (GPU)',
        'plain_term' => 'Graphics card (GPU)',
        'category' => 'graphics-cards',
        'explanation' => 'The graphics card is the artist. It draws games, videos, and 3D images on your screen.',
        'whats_this' => 'GPU stands for Graphics Processing Unit. You need a dedicated graphics card for modern games, video editing, and 3D design.',
        'optional' => true,
    ],
    [
        'key' => 'ram',
        'label' => 'Memory (RAM)',
        'title' => 'Choose Memory (RAM)',
        'plain_term' => 'Memory (RAM)',
        'category' => 'memory',
        'explanation' => 'Memory (RAM) is the desk space your computer works on. More space means more things open at once.',
        'whats_this' => 'RAM holds the apps and browser tabs you are using right now. 16GB is plenty for study and gaming; 32GB helps with heavy video editing.',
        'optional' => false,
    ],
    [
        'key' => 'storage',
        'label' => 'Storage (SSD)',
        'title' => 'Choose Storage (SSD)',
        'plain_term' => 'Storage (SSD)',
        'category' => 'storage',
        'explanation' => 'Storage (SSD) is the filing cabinet. It holds your apps, photos, videos, and games.',
        'whats_this' => 'An SSD (Solid State Drive) is much faster than old spinning hard drives. 1TB holds Windows, office apps, and around 15 big games.',
        'optional' => false,
    ],
    [
        'key' => 'case',
        'label' => 'Case',
        'title' => 'Choose a Case',
        'plain_term' => 'Case',
        'category' => 'cases',
        'explanation' => 'The case is the outer box that holds and protects every part inside.',
        'whats_this' => 'A mesh front lets cool air flow through so your parts stay quiet and healthy. We only show cases that fit your parts.',
        'optional' => false,
    ],
    [
        'key' => 'psu',
        'label' => 'Power supply (PSU)',
        'title' => 'Choose a Power supply (PSU)',
        'plain_term' => 'Power supply (PSU)',
        'category' => 'power-supplies',
        'explanation' => 'The power supply is the heart. It feeds safe, steady electricity to every part.',
        'whats_this' => 'PSU stands for Power Supply Unit. We pick one with enough wattage (power) so your PC runs safely without shutting off.',
        'optional' => false,
    ],
    [
        'key' => 'review',
        'label' => 'Review',
        'title' => 'Review your build',
        'plain_term' => 'Review',
        'explanation' => 'Check your parts below. When you are ready, send your list to our Nairobi team on WhatsApp.',
        'whats_this' => 'We assemble and test every custom PC in Nairobi for free before you pay.',
        'optional' => false,
    ],
];

/**
 * Categories managed automatically for compatibility (editable under Advanced on Review).
 */
const BUILDER_AUTO_STEPS = [
    [
        'key' => 'motherboard',
        'label' => 'Motherboard',
        'category' => 'motherboards',
        'explanation' => 'The motherboard connects every part together so they can talk to each other.',
        'whats_this' => 'Think of it as the nervous system. It must match your processor and memory type, so we pick a compatible one automatically.',
    ],
    [
        'key' => 'cooling',
        'label' => 'Cooling',
        'category' => 'cooling',
        'explanation' => 'Cooling keeps the processor from getting too hot when working hard.',
        'whats_this' => 'An air tower or liquid cooler sits on top of the processor to carry heat away quietly.',
    ],
];

const BUILDER_GOALS = [
    [
        'id' => 'study',
        'label' => 'Everyday and study',
        'description' => 'Homework, browsing, Office, movies, and video calls.',
    ],
    [
        'id' => 'gaming',
        'label' => 'Gaming',
        'description' => 'Smooth games like FIFA, GTA V, Fortnite, and Valorant.',
    ],
    [
        'id' => 'editing',
        'label' => 'Video editing and design',
        'description' => 'Premiere Pro, DaVinci Resolve, Photoshop, and 3D work.',
    ],
    [
        'id' => 'unsure',
        'label' => 'Not sure',
        'description' => 'A reliable all-rounder that handles a bit of everything.',
    ],
];

const BUILDER_BUDGETS = [
    [
        'id' => 'under-110k',
        'label' => 'Under Ksh 110,000',
        'hint' => 'Best value starter',
        'max' => 110000,
    ],
    [
        'id' => '110k-160k',
        'label' => 'Ksh 110,000 – 160,000',
        'hint' => 'Popular sweet spot',
        'max' => 160000,
    ],
    [
        'id' => 'over-160k',
        'label' => 'Ksh 160,000+',
        'hint' => 'High performance',
        'max' => 9999999,
    ],
    [
        'id' => 'any',
        'label' => 'Not sure yet',
        'hint' => 'Show balanced pick',
        'max' => 9999999,
    ],
];

const BUILDER_PRESETS = [
    [
        'id' => 'starter-value',
        'name' => 'Everyday & Starter Build',
        'subtitle' => 'Fast, quiet, and handles study, work, and light 1080p games.',
        'goals' => ['study', 'unsure'],
        'budgets' => ['under-110k'],
        'parts' => [
            'cpu' => 'xg-cpu-r5-5600',
            'motherboard' => 'xg-mb-b550m',
            'gpu' => 'xg-gpu-rx-6600',
            'ram' => 'xg-ram-16-ddr4',
            'storage' => 'xg-ssd-1tb-pcie4',
            'case' => 'xg-case-compact-matx',
            'psu' => 'xg-psu-450w',
        ],
    ],
    [
        'id' => 'smooth-gaming',
        'name' => 'Smooth 1080p Gaming Build',
        'subtitle' => 'Plays modern games smoothly at high settings with room to spare.',
        'goals' => ['gaming'],
        'budgets' => ['under-110k', '110k-160k', 'any'],
        'parts' => [
            'cpu' => 'xg-cpu-r5-5600',
            'motherboard' => 'xg-mb-b550m',
            'gpu' => 'xg-gpu-rtx-4060',
            'ram' => 'xg-ram-16-ddr4',
            'storage' => 'xg-ssd-1tb-pcie4',
            'case' => 'xg-case-nzxt-h5',
            'psu' => 'xg-psu-650w',
            'cooling' => 'xg-cool-ak400',
        ],
    ],
    [
        'id' => 'balanced-allrounder',
        'name' => 'Balanced All-Rounder Build',
        'subtitle' => '10-core processor and 32GB memory for multitasking, study, and games.',
        'goals' => ['study', 'unsure'],
        'budgets' => ['110k-160k', 'any'],
        'parts' => [
            'cpu' => 'xg-cpu-i5-13400f',
            'motherboard' => 'xg-mb-b760m',
            'gpu' => 'xg-gpu-rx-6600',
            'ram' => 'xg-ram-32-ddr5',
            'storage' => 'xg-ssd-1tb-pcie4',
            'case' => 'xg-case-compact-matx',
            'psu' => 'xg-psu-650w',
            'cooling' => 'xg-cool-ak400',
        ],
    ],
    [
        'id' => 'creator-editing',
        'name' => 'Video Editing & Design Build',
        'subtitle' => '32GB fast memory and 4TB storage for big video timelines and design files.',
        'goals' => ['editing'],
        'budgets' => ['under-110k', '110k-160k', 'over-160k', 'any'],
        'parts' => [
            'cpu' => 'xg-cpu-r7-7700x',
            'motherboard' => 'xg-mb-b650-atx',
            'gpu' => 'xg-gpu-rtx-4060',
            'ram' => 'xg-ram-32-ddr5',
            'storage' => 'xg-ssd-4tb-pcie4',
            'case' => 'xg-case-nzxt-h5',
            'psu' => 'xg-psu-650w',
            'cooling' => 'xg-cool-h100-aio',
        ],
    ],
    [
        'id' => 'high-end-gaming',
        'name' => 'High-End 1440p & 4K Gaming Build',
        'subtitle' => 'Top-tier graphics and processor for demanding games at crisp detail.',
        'goals' => ['gaming', 'study', 'unsure'],
        'budgets' => ['over-160k'],
        'parts' => [
            'cpu' => 'xg-cpu-r7-7700x',
            'motherboard' => 'xg-mb-b650-atx',
            'gpu' => 'xg-gpu-rtx-4070s',
            'ram' => 'xg-ram-32-ddr5',
            'storage' => 'xg-ssd-4tb-pcie4',
            'case' => 'xg-case-nzxt-h5',
            'psu' => 'xg-psu-850w',
            'cooling' => 'xg-cool-h100-aio',
        ],
    ],
];
