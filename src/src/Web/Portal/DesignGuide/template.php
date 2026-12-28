<?php

declare(strict_types=1);

use App\Web\Portal\DesignGuide\DesignTokens;
use App\Web\Portal\Locale;
use Yiisoft\Html\Html;
use Yiisoft\View\WebView;

/**
 * @var Locale $locale
 * @var WebView $this
 * @var \App\Shared\SiteIdentity $siteIdentity
 */

$this->setTitle($locale->translate('design.title'));
$this->registerCssFile(DesignTokens::STYLESHEET);

?>
<div class="design-guide">
    <h1 class="h2 mb-3"><?= Html::encode($siteIdentity->name) ?> <?= $locale->text('design.system_name') ?></h1>
    <p><?= $locale->text('design.introduction') ?></p>
    <nav class="nav nav-underline mb-4" aria-label="<?= $locale->text('design.title') ?>">
        <a class="nav-link" href="#palettes"><?= $locale->text('design.palettes') ?></a>
        <a class="nav-link" href="#materials"><?= $locale->text('design.materials') ?></a>
        <a class="nav-link" href="#components"><?= $locale->text('design.components') ?></a>
    </nav>

    <section class="mb-5" id="palettes">
        <h2 class="h4"><?= $locale->text('design.palettes') ?></h2>
        <?php foreach (DesignTokens::SCALES as $title => [$scale, $steps]) { ?>
            <h3 class="h6 mt-3"><?= $locale->text($title) ?></h3>
            <ul class="guide-swatches list-unstyled">
                <?php foreach ($steps as $step) { ?>
                    <li><span class="guide-swatch swatch-<?= $scale ?>-<?= $step ?>"></span><code><?= $scale ?>-<?= $step ?></code></li>
                <?php } ?>
            </ul>
        <?php } ?>
        <h3 class="h6 mt-4"><?= $locale->text('design.semantic_tokens') ?></h3>
        <ul class="guide-swatches list-unstyled">
            <?php foreach (DesignTokens::SEMANTICS as $name) { ?>
                <li><span class="guide-swatch swatch-color-<?= $name ?>"></span><code>color-<?= $name ?></code></li>
            <?php } ?>
        </ul>
    </section>

    <section class="mb-5" id="materials">
        <h2 class="h4"><?= $locale->text('design.materials') ?></h2>
        <div class="guide-grid mb-4">
            <?php foreach (DesignTokens::MATERIALS as $class => $label) { ?>
                <div class="surface-<?= $class ?> guide-sample"><?= $locale->text($label) ?></div>
            <?php } ?>
        </div>
        <h3 class="h6"><?= $locale->text('design.elevation_borders') ?></h3>
        <div class="guide-grid mb-4">
            <div class="surface-inset guide-sample"><?= $locale->text('design.material_inset') ?></div>
            <?php foreach (DesignTokens::ELEVATIONS as $level) { ?>
                <div class="surface-raised guide-sample guide-elevation-<?= $level ?>"><?= $locale->text('design.elevation') ?> <?= $level ?></div>
            <?php } ?>
        </div>
        <h3 class="h6"><?= $locale->text('design.finish_experiments') ?></h3>
        <div class="guide-grid">
            <?php foreach (DesignTokens::EXPERIMENTS as $class => $label) { ?>
                <div class="surface-raised guide-sample guide-<?= $class ?>"><?= $locale->text($label) ?></div>
            <?php } ?>
        </div>
    </section>

    <section class="mb-5" id="components">
        <h2 class="h4 mb-3"><?= $locale->text('design.components') ?></h2>
        <div class="row g-3">
            <div class="col-lg-6">
                <article class="card h-100">
                    <header class="card-header surface-chrome"><?= $locale->text('design.publication') ?></header>
                    <div class="surface-secondary px-3 py-2 border-bottom"><?= $locale->text('design.blog_topics') ?></div>
                    <div class="card-body article-body">
                        <h3 class="blog-serif h3"><?= $locale->text('design.material_notebook') ?></h3>
                        <p><?= $locale->text('design.editorial_sample') ?> <a href="#palettes"><?= $locale->text('design.palette_link') ?></a>.</p>
                        <blockquote><?= $locale->text('design.flat_readable_content') ?></blockquote>
                        <pre><code>surface: canvas;</code></pre>
                    </div>
                    <footer class="card-footer surface-chrome surface-footer"><?= $locale->text('accessibility.footer') ?></footer>
                </article>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <header class="card-header"><?= $locale->text('design.demo_panel') ?></header>
                    <div class="row g-0 flex-grow-1">
                        <aside class="surface-secondary col-sm-4 border-end p-2">
                            <nav class="nav nav-pills flex-column" aria-label="<?= $locale->text('design.demo_panel') ?>">
                                <a class="nav-link active" aria-current="location" href="#guide-stats"><?= $locale->text('design.overview') ?></a>
                                <a class="nav-link" href="#guide-controls"><?= $locale->text('design.controls') ?></a>
                            </nav>
                        </aside>
                        <div class="col-sm-8 p-3" id="guide-stats">
                            <div class="card mb-3"><div class="card-body"><strong class="fs-4">24</strong> <?= $locale->text('blog.articles') ?></div></div>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <caption class="caption-top"><?= $locale->text('blog.articles') ?></caption>
                                    <thead><tr><th scope="col"><?= $locale->text('design.status') ?></th><th scope="col"><?= $locale->text('statistics.total') ?></th></tr></thead>
                                    <tbody>
                                        <tr><th scope="row"><?= $locale->text('status.published') ?></th><td><span class="badge text-bg-primary">18</span></td></tr>
                                        <tr><th scope="row"><?= $locale->text('status.scheduled') ?></th><td>6</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-4" aria-labelledby="guide-controls">
            <h3 class="h5" id="guide-controls"><?= $locale->text('design.controls') ?></h3>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <button class="btn btn-primary" type="button"><i class="fas fa-check me-2" aria-hidden="true"></i><?= $locale->text('design.primary') ?></button>
                <button class="btn btn-outline-secondary" type="button"><i class="fas fa-gear me-2" aria-hidden="true"></i><?= $locale->text('design.secondary') ?></button>
                <button class="btn btn-outline-secondary" type="button" disabled><i class="fas fa-ban me-2" aria-hidden="true"></i><?= $locale->text('design.disabled') ?></button>
                <div class="btn-group" role="group" aria-label="<?= $locale->text('design.format') ?>">
                    <input class="btn-check" type="radio" name="guide-format" id="guide-list" checked>
                    <label class="btn btn-outline-secondary" for="guide-list"><i class="fas fa-list me-2" aria-hidden="true"></i><?= $locale->text('design.list') ?></label>
                    <input class="btn-check" type="radio" name="guide-format" id="guide-grid">
                    <label class="btn btn-outline-secondary" for="guide-grid"><i class="fas fa-table-cells me-2" aria-hidden="true"></i><?= $locale->text('design.grid') ?></label>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-list me-2" aria-hidden="true"></i><?= $locale->text('design.dropdown') ?></button>
                    <ul class="dropdown-menu">
                        <li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#guide-dialog"><i class="fas fa-window-restore me-2" aria-hidden="true"></i><?= $locale->text('design.open_dialog') ?></button></li>
                        <li><button class="dropdown-item" type="button" data-bs-toggle="offcanvas" data-bs-target="#guide-panel"><i class="fas fa-table-columns me-2" aria-hidden="true"></i><?= $locale->text('design.offcanvas') ?></button></li>
                    </ul>
                </div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="guide-search" class="form-label"><?= $locale->text('search.label') ?></label>
                    <div class="input-group">
                        <input type="search" class="form-control" id="guide-search">
                        <button class="btn btn-outline-primary" type="button"><i class="fas fa-magnifying-glass me-2" aria-hidden="true"></i><?= $locale->text('search.submit') ?></button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="guide-select" class="form-label"><?= $locale->text('design.format') ?></label>
                    <select class="form-select" id="guide-select">
                        <option><?= $locale->text('design.list') ?></option>
                        <option><?= $locale->text('design.grid') ?></option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="guide-valid" class="form-label"><?= $locale->text('design.valid_field') ?></label>
                    <input class="form-control is-valid" id="guide-valid" value="<?= Html::encode($siteIdentity->name) ?>">
                </div>
                <div class="col-md-6">
                    <label for="guide-invalid" class="form-label"><?= $locale->text('design.invalid_field') ?></label>
                    <input class="form-control is-invalid" id="guide-invalid" aria-invalid="true" aria-describedby="guide-feedback">
                    <div class="invalid-feedback" id="guide-feedback"><?= $locale->text('validation.required') ?></div>
                </div>
                <div class="col-md-6">
                    <label for="guide-editor" class="form-label"><?= $locale->text('design.editor') ?></label>
                    <textarea class="form-control" id="guide-editor" rows="3"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="guide-check" checked>
                        <label class="form-check-label" for="guide-check"><?= $locale->text('design.checkbox') ?></label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="guide-radio" id="guide-radio" checked>
                        <label class="form-check-label" for="guide-radio"><?= $locale->text('design.radio') ?></label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="guide-switch" checked>
                        <label class="form-check-label" for="guide-switch"><?= $locale->text('design.switch') ?></label>
                    </div>
                    <label for="guide-range" class="form-label"><?= $locale->text('design.range') ?></label>
                    <input class="form-range" type="range" id="guide-range">
                </div>
            </div>
            <div class="alert alert-info" role="status"><?= $locale->text('design.fictitious_data') ?></div>
            <div class="accordion" id="guide-accordion">
                <div class="accordion-item">
                    <h4 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#guide-keyboard" aria-expanded="false" aria-controls="guide-keyboard">
                            <?= $locale->text('design.keyboard_focus') ?>
                        </button>
                    </h4>
                    <div class="accordion-collapse collapse" id="guide-keyboard" data-bs-parent="#guide-accordion">
                        <p class="accordion-body mb-0"><?= $locale->text('design.keyboard_instructions') ?></p>
                    </div>
                </div>
            </div>
        </section>
    </section>
</div>

<div class="modal fade" id="guide-dialog" tabindex="-1" aria-labelledby="guide-dialog-title">
    <div class="modal-dialog">
        <div class="modal-content">
            <header class="modal-header">
                <h2 class="modal-title h5" id="guide-dialog-title"><?= $locale->text('design.dialog') ?></h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="<?= $locale->text('action.close') ?>"></button>
            </header>
            <div class="modal-body"><?= $locale->text('design.fictitious_data') ?></div>
            <footer class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal"><i class="fas fa-xmark me-2" aria-hidden="true"></i><?= $locale->text('action.close') ?></button>
            </footer>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-start" id="guide-panel" tabindex="-1" aria-labelledby="guide-panel-title">
    <header class="offcanvas-header">
        <h2 class="offcanvas-title h5" id="guide-panel-title"><?= $locale->text('design.offcanvas') ?></h2>
        <button class="btn-close" type="button" data-bs-dismiss="offcanvas" aria-label="<?= $locale->text('action.close') ?>"></button>
    </header>
    <div class="offcanvas-body"><?= $locale->text('design.fictitious_data') ?></div>
</div>
