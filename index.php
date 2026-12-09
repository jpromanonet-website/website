<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = $site['name'];
$pageDescription = 'Juan P. Romano — Engineering Manager at Hybrid Bee Technology, Packt author, and polyglot software engineer based in Buenos Aires.';
$activeNav = 'home';

// Newest projects first — take the latest 9
$featuredProjects = array_slice(load_catalog('projects'), 0, 9);
$mediumPosts = fetch_medium_posts();
$latestMedium = $mediumPosts[0] ?? null;
$writingArticles = writing_catalog_with_medium();
$githubStats = github_commit_stats();
$githubCommits = (int) ($githubStats['count'] ?? 0);
$githubStreak = (int) ($githubStats['streak'] ?? 0);

$proStats = [
    [
        'label' => 'Projects in my portfolio',
        'count' => count(load_catalog('projects')),
        'path' => '/portfolio/',
        'tone' => 'blue',
    ],
    [
        'label' => 'Books written',
        'count' => count(load_catalog('books')),
        'path' => '/books/',
        'tone' => 'amber',
    ],
    [
        'label' => 'Publications',
        'count' => count($writingArticles),
        'path' => '/writing/',
        'tone' => 'teal',
    ],
    [
        'label' => 'Ventures launched',
        'count' => count(load_catalog('ventures')),
        'path' => '/ventures/',
        'tone' => 'green',
    ],
    [
        'label' => 'Times I made the news',
        'count' => count(load_catalog('news')),
        'path' => '/news/',
        'tone' => 'coral',
    ],
];

$hobbyStats = [];

// Custom CMS pages appear with professional stats; hobbies stay separate
if (class_exists(\MicroCMS\Content::class)) {
    try {
        foreach (\MicroCMS\Content::customPageStats() as $customStat) {
            $proStats[] = $customStat;
        }
        foreach (\MicroCMS\Content::lifestyleStats() as $lifeStat) {
            $hobbyStats[] = $lifeStat;
        }
    } catch (Throwable $e) {
        // ignore
    }
}

$goodreadsStats = goodreads_read_stats();
$hobbyStats[] = [
    'label' => 'Books read',
    'count' => (int) $goodreadsStats['books'],
    'path' => '/reading/',
    'tone' => 'amber',
];

$teachingPathCount = 0;
foreach ($navItems as $navItem) {
    if (($navItem['key'] ?? '') !== 'teaching') {
        continue;
    }
    foreach (($navItem['children'] ?? []) as $child) {
        if (!empty($child['divider']) || !empty($child['heading'])) {
            continue;
        }
        if (trim((string) ($child['url'] ?? '')) === '') {
            continue;
        }
        $teachingPathCount++;
    }
    break;
}
if ($teachingPathCount > 0) {
    $proStats[] = [
        'label' => 'Learning paths',
        'count' => $teachingPathCount,
        'tone' => 'indigo',
        'nolink' => true,
    ];
}

$proStats[] = [
    'label' => 'Resumes ready',
    'count' => count(load_catalog('resumes')),
    'path' => '/resumes/',
    'tone' => 'slate',
];

$proStats = array_values(array_filter(
    $proStats,
    static fn(array $stat): bool => (int) ($stat['count'] ?? 0) > 0
));
$hobbyStats = array_values(array_filter(
    $hobbyStats,
    static fn(array $stat): bool => (int) ($stat['count'] ?? 0) > 0
));

$hero = $homeBlocks['hero'] ?? [];
$about = $homeBlocks['about'] ?? [];
$signals = $homeBlocks['signals'] ?? [];
$skills = $homeBlocks['skills'] ?? [];
$contact = $homeBlocks['contact'] ?? [];

$heroKicker = (string) ($hero['kicker'] ?? 'Engineering Manager Â· Writer Â· Polyglot');
$heroSubtitle = (string) ($hero['subtitle'] ?? $site['tagline']);
$primaryLabel = (string) ($hero['primary_cta_label'] ?? 'Connect on LinkedIn');
$primaryKey = (string) ($hero['primary_cta_url'] ?? 'linkedin');
$secondaryLabel = (string) ($hero['secondary_cta_label'] ?? 'View portfolio');
$secondaryPath = (string) ($hero['secondary_cta_path'] ?? '/portfolio/');

if ($primaryKey === 'email') {
    $primaryHref = 'mailto:' . $site['email'];
    $primaryExternal = false;
} else {
    $primaryHref = (string) ($site[$primaryKey] ?? $site['linkedin']);
    $primaryExternal = true;
}

$aboutParagraphs = $about['paragraphs'] ?? [];
if ($aboutParagraphs === []) {
    $aboutParagraphs = [
        'I’m Juan, a software engineer and Engineering Manager based in Buenos Aires.',
    ];
}
$signalItems = normalize_signal_items($signals['items'] ?? []);
$skillsLead = (string) ($skills['lead'] ?? '');
$skillGroups = $skills['groups'] ?? [];
$contactLead = (string) ($contact['lead'] ?? 'Ideas, collaborations, or a good conversation about building things.');

require APP_ROOT . '/includes/header.php';
?>

<section class="hero" aria-label="Introduction">
    <div class="hero__inner">
        <p class="hero__kicker"><?= e($heroKicker) ?></p>
        <h1 class="hero__title"><?= e($site['name']) ?></h1>
        <p class="hero__subtitle"><?= e($heroSubtitle) ?></p>
        <div class="hero__actions">
            <a class="btn btn--primary" href="<?= e($primaryHref) ?>"<?= $primaryExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($primaryLabel) ?></a>
            <a class="btn btn--ghost" href="<?= e(url($secondaryPath)) ?>"><?= e($secondaryLabel) ?></a>
        </div>
    </div>
</section>

<main id="main" class="layout">
    <div>
        <section class="section reveal" id="about">
            <h2 class="section-heading">About</h2>
            <div class="prose">
                <?php foreach ($aboutParagraphs as $paragraph): ?>
                    <p><?= e((string) $paragraph) ?></p>
                <?php endforeach; ?>
                <p>
                    See the full path on
                    <a href="<?= e($site['linkedin']) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>,
                    browse the <a href="<?= e(url('/portfolio/')) ?>">portfolio</a>,
                    or read on <a href="<?= e($site['blog']) ?>" target="_blank" rel="noopener noreferrer">Medium</a>.
                </p>
            </div>

            <?php if ($signalItems): ?>
            <ul class="signal-list">
                <?php foreach ($signalItems as $signal):
                    $signalLabel = (string) ($signal['label'] ?? '');
                    $entries = $signal['entries'] ?? [];
                    if ($entries === []) {
                        continue;
                    }
                    $presentation = signal_group_presentation($signalLabel);
                ?>
                    <li class="signal-card">
                        <span class="signal-list__label"><?= e($presentation['title']) ?></span>
                        <ul class="signal-list__entries">
                            <?php foreach ($entries as $entry):
                                $role = trim((string) ($entry['role'] ?? ''));
                                $name = trim((string) ($entry['name'] ?? ''));
                                $entryUrl = trim((string) ($entry['url'] ?? ''));
                                if ($name === '') {
                                    continue;
                                }
                                $nameHtml = $entryUrl !== ''
                                    ? '<a href="' . e($entryUrl) . '" target="_blank" rel="noopener noreferrer">' . e($name) . '</a>'
                                    : e($name);
                            ?>
                                <li class="signal-entry">
                                    <span class="signal-entry__icon" aria-hidden="true"><?= $presentation['bullet'] ?></span>
                                    <span class="signal-entry__text">
                                        <?php if ($role !== ''): ?>
                                            <strong><?= e($role) ?></strong> at <?= $nameHtml ?>
                                        <?php else: ?>
                                            <?= $nameHtml ?>
                                        <?php endif; ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <section class="section reveal" id="at-a-glance" aria-label="Myself in numbers">
            <h2 class="section-heading">Myself in numbers</h2>
            <div class="stat-grid">
                <?php foreach ($proStats as $stat):
                    $statClass = 'stat-card stat-card--' . e((string) $stat['tone']);
                    $isStatic = !empty($stat['nolink']);
                ?>
                    <?php if ($isStatic): ?>
                        <div class="<?= $statClass ?> stat-card--static">
                            <span class="stat-card__count"><?= e(number_format((int) $stat['count'])) ?></span>
                            <span class="stat-card__label"><?= e((string) $stat['label']) ?></span>
                        </div>
                    <?php else: ?>
                        <a
                            class="<?= $statClass ?>"
                            href="<?= e(stat_href($stat)) ?>"
                            <?= !empty($stat['url']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                        >
                            <span class="stat-card__count"><?= e(number_format((int) $stat['count'])) ?></span>
                            <span class="stat-card__label"><?= e((string) $stat['label']) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($hobbyStats): ?>
                <div class="stat-divider" role="separator" aria-label="Hobbies"></div>
                <div class="stat-grid">
                    <?php foreach ($hobbyStats as $stat): ?>
                        <a
                            class="stat-card stat-card--<?= e((string) $stat['tone']) ?>"
                            href="<?= e(stat_href($stat)) ?>"
                        >
                            <span class="stat-card__count"><?= e(number_format((int) $stat['count'])) ?></span>
                            <span class="stat-card__label"><?= e((string) $stat['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($latestMedium): ?>
        <section class="section reveal" id="latest-writing">
            <div class="section-heading-row">
                <div>
                    <h2 class="section-heading">Latest on Medium</h2>
                    <p class="section-lead">The most recent post from my blog.</p>
                </div>
                <a class="btn btn--soft" href="<?= e(url('/writing/')) ?>">All writing</a>
            </div>

            <a
                class="medium-latest"
                href="<?= e((string) $latestMedium['url']) ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                <div class="medium-latest__logo" aria-hidden="true">
                    <img src="<?= e(media_url('writing', 'medium.svg')) ?>" alt="" />
                </div>
                <div class="medium-latest__body">
                    <span class="medium-latest__meta">Medium · <?= e(number_format(count($mediumPosts))) ?> posts</span>
                    <h3 class="medium-latest__title"><?= e((string) $latestMedium['title']) ?></h3>
                    <span class="medium-latest__cta">Read on Medium &rarr;</span>
                </div>
            </a>
        </section>
        <?php endif; ?>

        <?php if ($githubCommits > 0): ?>
        <section class="section reveal" id="github-commits">
            <div class="section-heading-row">
                <div>
                    <h2 class="section-heading">On GitHub</h2>
                    <p class="section-lead">Every commit since I opened the account, public and private &amp; plus the current streak.</p>
                </div>
                <a class="btn btn--soft" href="<?= e(github_profile_url()) ?>" target="_blank" rel="noopener noreferrer">View profile</a>
            </div>

            <div class="github-latest-grid">
                <a
                    class="medium-latest github-latest"
                    href="<?= e(github_profile_url()) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <div class="medium-latest__logo" aria-hidden="true">
                        <img src="<?= e(media_url('github', 'github.svg')) ?>" alt="" />
                    </div>
                    <div class="medium-latest__body">
                        <span class="medium-latest__meta">Total commits</span>
                        <h3 class="github-latest__count"><?= e(number_format($githubCommits)) ?></h3>
                        <span class="medium-latest__cta">Commits and counting &rarr;</span>
                    </div>
                </a>

                <a
                    class="medium-latest github-latest github-latest--streak"
                    href="<?= e(github_profile_url()) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <div class="medium-latest__logo" aria-hidden="true">
                        <img src="<?= e(media_url('github', 'github.svg')) ?>" alt="" />
                    </div>
                    <div class="medium-latest__body">
                        <span class="medium-latest__meta">Commit streak</span>
                        <h3 class="github-latest__count"><?= e(number_format($githubStreak)) ?></h3>
                        <span class="medium-latest__cta"><?= $githubStreak === 1 ? 'Day in a row' : 'Days in a row' ?> &rarr;</span>
                    </div>
                </a>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($featuredProjects): ?>
        <section class="section reveal" id="featured">
            <div class="section-heading-row">
                <div>
                    <h2 class="section-heading">Recent work</h2>
                    <p class="section-lead">A snapshot of the latest projects.</p>
                </div>
                <a class="btn btn--soft" href="<?= e(url('/portfolio/')) ?>">Full portfolio</a>
            </div>

            <div class="project-carousel" data-carousel data-carousel-desktop="3" data-carousel-mobile="1">
                <div class="project-carousel__viewport">
                    <div class="project-carousel__track" data-carousel-track>
                        <?php foreach ($featuredProjects as $project):
                            $title = (string) ($project['title'] ?? 'Untitled');
                            $category = (string) ($project['category'] ?? '');
                            $image = (string) ($project['imageSrc'] ?? '');
                            $live = (string) ($project['liveUrl'] ?? '');
                            $github = (string) ($project['githubUrl'] ?? '');
                            $href = ($live !== '' && $live !== '#') ? $live : (($github !== '' && $github !== '#') ? $github : url('/portfolio/'));
                            $external = is_external($href);
                        ?>
                            <a
                                class="catalog-item project-carousel__card"
                                data-carousel-item
                                href="<?= e($href) ?>"
                                <?= $external ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                            >
                                <div class="catalog-item__media">
                                    <?php if ($image !== ''): ?>
                                        <img src="<?= e(media_url('portfolio', $image)) ?>" alt="<?= e($title) ?>" loading="lazy" />
                                    <?php endif; ?>
                                </div>
                                <div class="catalog-item__body">
                                    <?php if ($category !== ''): ?>
                                        <span class="catalog-item__meta"><?= e($category) ?></span>
                                    <?php endif; ?>
                                    <h3 class="catalog-item__title"><?= e($title) ?></h3>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="project-carousel__controls">
                    <button type="button" class="project-carousel__btn" data-carousel-prev aria-label="Previous projects">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <div class="project-carousel__dots" data-carousel-dots role="tablist" aria-label="Carousel pages"></div>
                    <button type="button" class="project-carousel__btn" data-carousel-next aria-label="Next projects">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <section class="section reveal" id="skills">
            <h2 class="section-heading">Skills &amp; technologies</h2>
            <?php if ($skillsLead !== ''): ?>
                <p class="section-lead"><?= e($skillsLead) ?></p>
            <?php endif; ?>
            <div class="skills-grid">
                <?php foreach ($skillGroups as $group): ?>
                    <div class="skill-block">
                        <h3><?= e((string) ($group['title'] ?? '')) ?></h3>
                        <ul class="skill-list">
                            <?php foreach (($group['items'] ?? []) as $item): ?>
                                <li><?= e((string) $item) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="section reveal" id="contact">
            <h2 class="section-heading">Contact</h2>
            <p class="section-lead"><?= e($contactLead) ?></p>
            <div class="contact-list">
                <a class="contact-row" href="<?= e($site['linkedin']) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="contact-row__meta">LinkedIn</span>
                    <span class="contact-row__value">linkedin.com/in/jpromanonet</span>
                </a>
                <a class="contact-row" href="mailto:<?= e($site['email']) ?>">
                    <span class="contact-row__meta">Email</span>
                    <span class="contact-row__value"><?= e($site['email']) ?></span>
                </a>
                <?php if (!empty($site['phone'])): ?>
                <a class="contact-row" href="tel:<?= e(preg_replace('/\s+/', '', $site['phone']) ?? $site['phone']) ?>">
                    <span class="contact-row__meta">Phone</span>
                    <span class="contact-row__value"><?= e($site['phone']) ?></span>
                </a>
                <?php endif; ?>
                <a class="contact-row" href="<?= e($site['blog']) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="contact-row__meta">Blog</span>
                    <span class="contact-row__value">jpromanonet.medium.com</span>
                </a>
                <?php if (!empty($site['linktree'])): ?>
                <a class="contact-row" href="<?= e($site['linktree']) ?>" target="_blank" rel="noopener noreferrer">
                    <span class="contact-row__meta">Linktree</span>
                    <span class="contact-row__value">linktr.ee/jpromanonet</span>
                </a>
                <?php endif; ?>
            </div>
            <div class="social-row" aria-label="Social links">
                <?php if (!empty($site['linkedin'])): ?>
                <a href="<?= e($site['linkedin']) ?>" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">in</a>
                <?php endif; ?>
                <?php if (!empty($site['github'])): ?>
                <a href="<?= e($site['github']) ?>" target="_blank" rel="noopener noreferrer" aria-label="GitHub">gh</a>
                <?php endif; ?>
                <?php if (!empty($site['x'])): ?>
                <a href="<?= e($site['x']) ?>" target="_blank" rel="noopener noreferrer" aria-label="X">x</a>
                <?php endif; ?>
                <?php if (!empty($site['instagram'])): ?>
                <a href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">ig</a>
                <?php endif; ?>
                <?php if (!empty($site['linktree'])): ?>
                <a href="<?= e($site['linktree']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Linktree">lt</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<?php require APP_ROOT . '/includes/footer.php'; ?>
