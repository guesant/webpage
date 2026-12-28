<?php

declare(strict_types=1);

namespace App\Blog;

use App\I18n\LocaleRegistry;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Date\Date as DateRule;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\ValidationContext;
use Yiisoft\Validator\ValidatorInterface;

/**
 * Validates transport data for a post or one of its translations.
 *
 * The configured Yii Validator uses the request-scoped application translator
 * and the application message category.
 */
final readonly class PostInputValidator
{
    private const MAX_SLUG_LENGTH = 160;
    private const MAX_TITLE_LENGTH = 200;
    private const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    private const PUBLICATION_DATE_FORMAT = 'php:Y-m-d';
    private const PUBLICATION_TIME_ZONE = 'UTC';
    private const SLUG_FORMAT_MESSAGE = 'validation.slug_format';
    private const REQUIRED_FIELDS_MESSAGE = 'validation.required_fields';
    private const CATEGORY_LENGTH_MESSAGE = 'validation.category_length';
    private const LOCALE_INVALID_MESSAGE = 'validation.locale_invalid';
    private const STATUS_INVALID_MESSAGE = 'validation.status_invalid';
    private const DATE_INVALID_MESSAGE = 'validation.date_invalid';

    public function __construct(
        private ValidatorInterface $validator,
        private LocaleRegistry $locales,
    ) {}

    /** @param array<string, mixed> $post */
    public function validate(array $post): ?string
    {
        /** @var array<string, list<RuleInterface>> $rules */
        $rules = [
            PostField::SLUG => [
                new Required(
                    message: self::SLUG_FORMAT_MESSAGE,
                    notPassedMessage: self::SLUG_FORMAT_MESSAGE,
                ),
                new Length(
                    max: self::MAX_SLUG_LENGTH,
                    greaterThanMaxMessage: self::SLUG_FORMAT_MESSAGE,
                ),
                new Regex(
                    pattern: self::SLUG_PATTERN,
                    message: self::SLUG_FORMAT_MESSAGE,
                    incorrectInputMessage: self::SLUG_FORMAT_MESSAGE,
                ),
            ],
            PostField::TITLE => [
                new Required(
                    message: self::REQUIRED_FIELDS_MESSAGE,
                    notPassedMessage: self::REQUIRED_FIELDS_MESSAGE,
                ),
                new Length(
                    max: self::MAX_TITLE_LENGTH,
                    greaterThanMaxMessage: self::REQUIRED_FIELDS_MESSAGE,
                ),
            ],
            PostField::SUMMARY => [
                new Required(
                    message: self::REQUIRED_FIELDS_MESSAGE,
                    notPassedMessage: self::REQUIRED_FIELDS_MESSAGE,
                ),
            ],
            PostField::BODY_MARKDOWN => [
                new Required(
                    message: self::REQUIRED_FIELDS_MESSAGE,
                    notPassedMessage: self::REQUIRED_FIELDS_MESSAGE,
                ),
            ],
            PostField::CATEGORY => [
                new Length(
                    max: CategoryRepository::MAX_NAME_LENGTH,
                    greaterThanMaxMessage: self::CATEGORY_LENGTH_MESSAGE,
                ),
            ],
            PostField::LOCALE => [$this->enumRule(
                $this->locales->supported(),
                self::LOCALE_INVALID_MESSAGE,
            )],
            PostField::STATUS => [$this->enumRule(
                PublicationStatus::values(),
                self::STATUS_INVALID_MESSAGE,
            )],
            PostField::PUBLISHED_AT => $this->dateRules(
                PublicationStatus::Published->value,
                $post,
            ),
            PostField::SCHEDULED_AT => $this->dateRules(
                PublicationStatus::Scheduled->value,
                $post,
            ),
        ];
        $result = $this->validator->validate(
            $post,
            $rules,
        );

        $messages = $result->getErrorMessages();

        return $messages === [] ? null : $messages[array_key_first($messages)];
    }

    /** @param list<string> $allowed */
    private function enumRule(array $allowed, string $message): Callback
    {
        return new Callback(callback: static function (
            mixed $value,
            Callback $_rule,
            ValidationContext $_context,
        ) use ($allowed, $message): Result {
            return in_array(
                $value,
                $allowed,
                true,
            ) ? new Result() : (new Result())->addError($message);
        });
    }

    /** @param array<string, mixed> $post @return list<RuleInterface> */
    private function dateRules(string $requiredForStatus, array $post): array
    {
        return [
            new DateRule(
                format: self::PUBLICATION_DATE_FORMAT,
                timeZone: self::PUBLICATION_TIME_ZONE,
                incorrectInputMessage: self::DATE_INVALID_MESSAGE,
                skipOnEmpty: true,
            ),
            new Required(
                message: self::DATE_INVALID_MESSAGE,
                notPassedMessage: self::DATE_INVALID_MESSAGE,
                when: static fn(): bool => ($post[PostField::STATUS] ?? PublicationStatus::Draft->value) === $requiredForStatus,
            ),
        ];
    }
}
