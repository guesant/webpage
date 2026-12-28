<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Blog\PostRepository;
use App\Web\Admin\AdminRoute;
use App\Web\Portal\PortalRoute;
use Yiisoft\Html\Html;
use Yiisoft\View\WebView;

/**
 * @var WebView $this
 * @var list<array{slug: string, title: string, published_at: ?string, locale: string}> $posts
 * @var \App\Web\Portal\Locale $locale
 */

$this->setTitle($locale->translate('admin.manage_posts'));
?>
<div class="d-flex justify-content-between align-items-center gap-3 mb-4">
    <h1 class="h2 mb-0"><?= $locale->text('admin.manage_posts') ?></h1>
    <a class="btn btn-primary" href="<?= Html::encode($locale->adminPath(AdminRoute::POSTS_CREATE)) ?>"><i class="fas fa-plus me-2" aria-hidden="true"></i><?= $locale->text('admin.new_post') ?></a>
</div>
<?php if ($posts === []) { ?>
    <p class="text-body-secondary"><?= $locale->text('admin.empty_posts') ?></p>
<?php } else { ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th scope="col"><?= $locale->text('form.title') ?></th><th scope="col"><?= $locale->text('form.publication_date') ?></th><th scope="col"><?= $locale->text('common.actions') ?></th></tr></thead>
            <tbody>
            <?php foreach ($posts as $post) { ?>
                <tr>
                    <th scope="row"><?= Html::encode($post[PostField::TITLE]) ?></th>
                    <td><?= Html::encode($locale->date($post[PostField::PUBLISHED_AT])) ?></td>
                    <td>
                        <a class="btn btn-outline-primary btn-sm" href="<?= Html::encode($locale->adminPath(
                            AdminRoute::POSTS_EDIT,
                            [AdminRoute::POST_SLUG => $post[PostField::SLUG]],
                        )) ?>"><?= $locale->text('action.edit') ?></a>
                        <?php if ($post[PostField::PUBLISHED_AT] !== null && $post[PostField::PUBLISHED_AT] <= gmdate(PostRepository::DATABASE_DATE)) { ?>
                            <a class="btn btn-outline-secondary btn-sm" href="<?= Html::encode($locale->pathFor(
                                $post[PostField::LOCALE],
                                PortalRoute::POSTS . $post[PostField::SLUG] . PortalRoute::ROOT,
                            )) ?>"><?= $locale->text('action.view') ?></a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
