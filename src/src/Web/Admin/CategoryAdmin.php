<?php

declare(strict_types=1);

namespace App\Web\Admin;

use App\Blog\CategoryRepository;
use App\I18n\LocaleRegistry;
use App\Web\Portal\Locale;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Db\Exception\IntegrityException;
use Yiisoft\Http\Header;
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final readonly class CategoryAdmin
{
    public const TRANSLATIONS = 'translations';
    public const ID = 'id';
    public const CONTENT_LOCALE = 'content_locale';
    private const MISSING_INPUT = '';
    private const LAYOUT = '/layout.php';
    private const CATEGORY_VIEW = '/categories';
    private const CATEGORY_LIST = 'categories';
    private const VALIDATION_ERROR = 'error';

    public function __construct(
        private CategoryRepository $categories,
        private WebViewRenderer $renderer,
        private ResponseFactoryInterface $responses,
        private Locale $locale,
        private LocaleRegistry $locales,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $error = null;

        if ($request->getMethod() === Method::POST) {
            $body = (array) $request->getParsedBody();
            $idValue = $body[CategoryRepository::CATEGORY_ID] ?? null;
            $localeValue = $body[self::CONTENT_LOCALE] ?? null;
            $nameValue = $body[CategoryRepository::NAME] ?? null;
            $rawId = is_string($idValue) ? trim($idValue) : self::MISSING_INPUT;
            $rawLocale = is_string($localeValue) ? $localeValue : self::MISSING_INPUT;
            $contentLocale = $this->locales->normalize($rawLocale);
            $name = is_string($nameValue) ? trim($nameValue) : self::MISSING_INPUT;
            $categoryId = $rawId === self::MISSING_INPUT ? null : filter_var(
                $rawId,
                FILTER_VALIDATE_INT,
            );

            $validCategory = $categoryId === null
                || (is_int($categoryId) && $this->categories->exists($categoryId));

            if ($contentLocale === null || $name === self::MISSING_INPUT || mb_strlen($name) > CategoryRepository::MAX_NAME_LENGTH || !$validCategory) {
                $error = $this->locale->translate('validation.category_translation');
            } else {
                try {
                    if ($categoryId === null) {
                        $this->categories->findOrCreateId(
                            $contentLocale,
                            $name,
                        );
                    } else {
                        $this->categories->saveTranslation(
                            $categoryId,
                            $contentLocale,
                            $name,
                        );
                    }

                    return $this->responses->createResponse(Status::SEE_OTHER)
                        ->withHeader(
                            Header::LOCATION,
                            $this->locale->adminPath(AdminRoute::CATEGORIES),
                        );
                } catch (IntegrityException) {
                    $error = $this->locale->translate('validation.category_name_exists');
                }
            }
        }

        $categories = [];

        foreach ($this->categories->allTranslations() as $translation) {
            $id = (string) $translation[CategoryRepository::CATEGORY_ID];
            $categories[$id] ??= [
                self::ID => $id,
                CategoryRepository::ORIGINAL_LOCALE => $translation[CategoryRepository::ORIGINAL_LOCALE],
                self::TRANSLATIONS => [],
            ];
            $categories[$id][self::TRANSLATIONS][$translation[CategoryRepository::LOCALE]] = $translation[CategoryRepository::NAME];
        }

        return $this->renderer->withLayout(__DIR__ . self::LAYOUT)->render(
            __DIR__ . self::CATEGORY_VIEW,
            [
                self::CATEGORY_LIST => array_values($categories),
                self::VALIDATION_ERROR => $error,
            ],
        )->withStatus($error === null ? Status::OK : Status::UNPROCESSABLE_ENTITY);
    }
}
