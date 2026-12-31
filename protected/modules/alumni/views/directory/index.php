<?php

use humhub\helpers\Html;
use humhub\modules\alumni\models\Member;
use yii\helpers\Url;

/** @var \humhub\components\View $this */
/** @var Member[] $members */
/** @var int $total */
/** @var \yii\data\Pagination $pagination */
/** @var array $filters */
/** @var array $options */
/** @var bool $hasActiveFilters */

$select = static function (string $name, string $label, array $choices, string $current): string {
    $html = '<div class="dbit-filter-field">';
    $html .= '<label class="dbit-filter-label" for="filter-' . Html::encode($name) . '">' . Html::encode($label) . '</label>';
    $html .= '<select class="dbit-input" id="filter-' . Html::encode($name) . '" name="' . Html::encode($name) . '">';
    $html .= '<option value="">All</option>';
    foreach ($choices as $value => $text) {
        $selected = (string) $value === (string) $current ? ' selected' : '';
        $html .= '<option value="' . Html::encode((string) $value) . '"' . $selected . '>' . Html::encode((string) $text) . '</option>';
    }
    $html .= '</select></div>';
    return $html;
};

$textFilter = static function (string $name, string $label, string $current): string {
    return '<div class="dbit-filter-field"><label class="dbit-filter-label" for="filter-' . Html::encode($name) . '">' . Html::encode($label) . '</label>'
        . '<input class="dbit-input" id="filter-' . Html::encode($name) . '" type="text" name="' . Html::encode($name) . '" value="' . Html::encode($current) . '" placeholder="Any"></div>';
};
?>
<div class="dbit-page dbit-directory-page">
    <header class="dbit-directory-header dbit-card">
        <div>
            <span class="dbit-eyebrow">DBIT Alumni Network</span>
            <h1>All Profiles</h1>
            <p class="dbit-muted mb-0"><strong><?= (int) $total ?></strong> alumni and community members found<?= $hasActiveFilters ? ' matching your filters' : '' ?>.</p>
        </div>
        <form class="dbit-directory-search" method="get" action="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>" role="search">
            <input type="hidden" name="r" value="alumni/directory/index">
            <?php foreach ($filters as $key => $value): ?>
                <?php if ($key !== 'keyword' && $value !== ''): ?>
                    <input type="hidden" name="<?= Html::encode($key) ?>" value="<?= Html::encode($value) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <label class="visually-hidden" for="directory-search">Search alumni</label>
            <div class="dbit-search-wrap">
                <i class="fa fa-search" aria-hidden="true"></i>
                <input id="directory-search" type="search" name="keyword" value="<?= Html::encode($filters['keyword'] ?? '') ?>" placeholder="Search by name, company, skills, city...">
                <button type="submit" class="dbit-btn dbit-btn-accent">Search</button>
            </div>
        </form>
    </header>

    <div class="dbit-directory-layout">
        <aside class="dbit-directory-filters dbit-card" aria-label="Alumni directory filters">
            <div class="dbit-filter-head">
                <h2><i class="fa fa-sliders" aria-hidden="true"></i> Filters</h2>
                <div class="dbit-filter-head-actions">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>" class="dbit-clear-link">Clear all</a>
                    <?php endif; ?>
                    <button type="button" class="dbit-btn dbit-btn-outline dbit-btn-sm dbit-filter-toggle" data-dbit-filter-toggle aria-expanded="false" aria-controls="directory-filter-form">
                        <i class="fa fa-sliders" aria-hidden="true"></i> <span>Filters</span>
                    </button>
                </div>
            </div>
            <form method="get" action="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>" id="directory-filter-form">
                <input type="hidden" name="r" value="alumni/directory/index">
                <div class="dbit-filter-field">
                    <label class="dbit-filter-label" for="filter-keyword">Search by keyword</label>
                    <input class="dbit-input" id="filter-keyword" type="search" name="keyword" value="<?= Html::encode($filters['keyword'] ?? '') ?>" placeholder="Name, company, skill...">
                </div>

                <?= $select('role', 'Role', $options['roles'] ?? [], $filters['role'] ?? '') ?>
                <?= $select('joining_year', 'Year of joining', array_combine($options['joining_years'] ?? [], $options['joining_years'] ?? []) ?: [], $filters['joining_year'] ?? '') ?>
                <?= $select('graduation_year', 'Year of graduation', array_combine($options['graduation_years'] ?? [], $options['graduation_years'] ?? []) ?: [], $filters['graduation_year'] ?? '') ?>
                <?= $select('course_id', 'Course / Degree', $options['courses'] ?? [], $filters['course_id'] ?? '') ?>
                <?= $select('current_city', 'Current city', array_combine($options['current_cities'] ?? [], $options['current_cities'] ?? []) ?: [], $filters['current_city'] ?? '') ?>
                <?= $select('country', 'Country', array_combine($options['countries'] ?? [], $options['countries'] ?? []) ?: [], $filters['country'] ?? '') ?>
                <?= $select('hometown', 'Hometown', array_combine($options['hometowns'] ?? [], $options['hometowns'] ?? []) ?: [], $filters['hometown'] ?? '') ?>
                <?= $select('chapter', 'Chapters', array_combine($options['chapters'] ?? [], $options['chapters'] ?? []) ?: [], $filters['chapter'] ?? '') ?>
                <?= $select('company', 'Company', array_combine($options['companies'] ?? [], $options['companies'] ?? []) ?: [], $filters['company'] ?? '') ?>
                <?= $select('designation', 'Designation', array_combine($options['designations'] ?? [], $options['designations'] ?? []) ?: [], $filters['designation'] ?? '') ?>
                <?= $select('work_industry', 'Work industry', array_combine($options['industries'] ?? [], $options['industries'] ?? []) ?: [], $filters['work_industry'] ?? '') ?>
                <?= $select('skills', 'Skills', array_combine($options['skills'] ?? [], $options['skills'] ?? []) ?: [], $filters['skills'] ?? '') ?>
                <?= $select('other_institute', 'Other institute', array_combine($options['other_institutes'] ?? [], $options['other_institutes'] ?? []) ?: [], $filters['other_institute'] ?? '') ?>
                <?= $select('other_degree', 'Other degree', array_combine($options['other_degrees'] ?? [], $options['other_degrees'] ?? []) ?: [], $filters['other_degree'] ?? '') ?>

                <div class="dbit-filter-actions">
                    <button type="submit" class="dbit-btn dbit-btn-navy dbit-btn-block"><i class="fa fa-filter" aria-hidden="true"></i> Apply Filters</button>
                    <?php if ($hasActiveFilters): ?>
                        <a class="dbit-btn dbit-btn-light dbit-btn-block" href="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>">Reset Filters</a>
                    <?php endif; ?>
                </div>
            </form>
        </aside>

        <section class="dbit-directory-results" aria-live="polite">
            <?php if (empty($members)): ?>
                <div class="dbit-card dbit-empty-state">
                    <div class="dbit-empty-icon"><i class="fa fa-user-o" aria-hidden="true"></i></div>
                    <h2>No alumni profiles found</h2>
                    <?php if ($hasActiveFilters): ?>
                        <p>Try removing a filter or searching with a different keyword.</p>
                        <a class="dbit-btn dbit-btn-navy" href="<?= Html::encode(Url::to(['/alumni/directory/index'])) ?>">Clear Filters</a>
                    <?php else: ?>
                        <p>Alumni profiles will appear here as members complete their DBIT alumni profile.</p>
                        <a class="dbit-btn dbit-btn-navy" href="<?= Html::encode(Url::to(['/alumni/profile/edit'])) ?>">Complete Your Profile</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="dbit-alumni-grid">
                    <?php foreach ($members as $member): ?>
                        <?= $this->render('_card', ['member' => $member, 'user' => $member->user]) ?>
                    <?php endforeach; ?>
                </div>
                <?php $pageCount = $pagination->getPageCount(); $currentPage = $pagination->getPage(); ?>
                <?php if ($pageCount > 1): ?>
                    <nav class="dbit-pagination-wrap" aria-label="Alumni directory pagination">
                        <ul class="dbit-pagination">
                            <li class="<?= $currentPage <= 0 ? 'disabled' : '' ?>">
                                <a href="<?= $currentPage > 0 ? Html::encode($pagination->createUrl($currentPage - 1)) : '#' ?>" aria-label="Previous page">Previous</a>
                            </li>
                            <?php for ($page = max(0, $currentPage - 2); $page < min($pageCount, $currentPage + 3); $page++): ?>
                                <li class="<?= $page === $currentPage ? 'active' : '' ?>">
                                    <a href="<?= Html::encode($pagination->createUrl($page)) ?>"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= $page + 1 ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="<?= $currentPage >= $pageCount - 1 ? 'disabled' : '' ?>">
                                <a href="<?= $currentPage < $pageCount - 1 ? Html::encode($pagination->createUrl($currentPage + 1)) : '#' ?>" aria-label="Next page">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>
