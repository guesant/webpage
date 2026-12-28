<?php

declare(strict_types=1);

namespace App\Web\Admin;

use App\I18n\LocaleRegistry;
use App\Web\OperationalMode\Mode;
use App\Web\Portal\Locale;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Header;
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final readonly class OperationalMode
{
    private const PRIVATE_DIRECTORY_PERMISSIONS = 0700;
    private const PRIVATE_FILE_PERMISSIONS = 0600;
    private const TEMPORARY_PREFIX = '.app-mode-';
    private const FILE_TERMINATOR = "\n";
    private const LAYOUT = '/layout.php';
    private const SETTINGS_VIEW = '/operational-mode';
    private const LEGACY_NOTICE = 'legacyMessage';
    private const FORM_ERROR = 'error';
    private string $modeFile;

    public function __construct(
        private WebViewRenderer $renderer,
        private ResponseFactoryInterface $responses,
        private Locale $locale,
        private LocaleRegistry $locales,
    ) {
        $this->modeFile = Mode::stateFile();
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $settings = $this->read();
        $error = null;

        if ($request->getMethod() === Method::POST) {
            $body = (array) $request->getParsedBody();
            $submittedMode = $body[Mode::FIELD] ?? null;
            $mode = is_string($submittedMode) ? Mode::tryFrom($submittedMode) : null;
            $submittedMessages = $body[Mode::MESSAGES] ?? [];
            $messages = $settings[Mode::MESSAGES];
            $invalidMessages = !is_array($submittedMessages);

            foreach ($this->locales->supported() as $contentLocale) {
                if (!is_array($submittedMessages) || !array_key_exists(
                    $contentLocale,
                    $submittedMessages,
                )) {
                    continue;
                }

                $message = $submittedMessages[$contentLocale];

                if (!is_string($message) || mb_strlen(trim($message)) > Mode::MAX_MESSAGE_LENGTH) {
                    $invalidMessages = true;

                    continue;
                }

                $messages[$contentLocale] = trim($message);
            }

            if ($mode === null || $invalidMessages) {
                $error = $this->locale->translate('validation.operational_mode');
            } else {
                $settings = [
                    Mode::FIELD => $mode->value,
                    Mode::MESSAGES => $messages,
                    Mode::LEGACY_MESSAGE => $settings[self::LEGACY_NOTICE],
                ];

                if ($mode === Mode::Normal) {
                    @unlink($this->modeFile);
                } else {
                    $directory = dirname($this->modeFile);

                    if (!is_dir($directory) && !mkdir(
                        $directory,
                        self::PRIVATE_DIRECTORY_PERMISSIONS,
                        true,
                    ) && !is_dir($directory)) {
                        throw new \RuntimeException($this->locale->translate('errors.operation_mode_storage'));
                    }

                    $temporary = tempnam(
                        $directory,
                        self::TEMPORARY_PREFIX,
                    );

                    if ($temporary === false) {
                        throw new \RuntimeException($this->locale->translate('errors.operation_mode_storage'));
                    }

                    try {
                        file_put_contents(
                            $temporary,
                            json_encode(
                                $settings,
                                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                            ) . self::FILE_TERMINATOR,
                        );
                        chmod(
                            $temporary,
                            self::PRIVATE_FILE_PERMISSIONS,
                        );
                        rename(
                            $temporary,
                            $this->modeFile,
                        );
                    } finally {
                        if (is_file($temporary)) {
                            unlink($temporary);
                        }
                    }
                }

                return $this->responses->createResponse(Status::SEE_OTHER)->withHeader(
                    Header::LOCATION,
                    $this->locale->adminPath(AdminRoute::OPERATIONAL_MODE),
                );
            }
        }

        return $this->renderer->withLayout(__DIR__ . self::LAYOUT)->render(
            __DIR__ . self::SETTINGS_VIEW,
            [
                Mode::FIELD => $settings[Mode::FIELD],
                Mode::MESSAGES => $settings[Mode::MESSAGES],
                self::LEGACY_NOTICE => $settings[self::LEGACY_NOTICE],
                self::FORM_ERROR => $error,
            ],
        );
    }

    /** @return array{mode: string, messages: array<string, string>, legacyMessage: string} */
    private function read(): array
    {
        $content = @file_get_contents($this->modeFile);
        $settings = is_string($content) ? json_decode(
            $content,
            true,
        ) : null;
        $modeName = is_array($settings) ? ($settings[Mode::FIELD] ?? null) : null;

        if (!is_string($modeName) || !is_array($settings)) {
            return [
                Mode::FIELD => Mode::Normal->value,
                Mode::MESSAGES => [],
                self::LEGACY_NOTICE => Mode::NO_MESSAGE,
            ];
        }

        $savedMode = Mode::tryFrom($modeName) ?? Mode::Normal;
        $savedMessage = $settings[Mode::LEGACY_MESSAGE] ?? $settings[Mode::UNLOCALIZED_MESSAGE] ?? null;
        $messages = Mode::localizedMessages(
            $settings[Mode::MESSAGES] ?? null,
            $this->locales->supported(),
        );
        return [
            Mode::FIELD => $savedMode->value,
            Mode::MESSAGES => $messages,
            self::LEGACY_NOTICE => is_string($savedMessage) ? $savedMessage : Mode::NO_MESSAGE,
        ];
    }
}
