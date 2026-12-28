<?php

declare(strict_types=1);

namespace App\Web\OperationalMode;

/** Values shared by the admin form and the operational mode file. */
enum Mode: string
{
    case Normal = 'normal';
    case Maintenance = 'maintenance';
    case Lockdown = 'lockdown';

    public const FIELD = 'mode';
    public const MESSAGES = 'messages';
    public const LEGACY_MESSAGE = 'legacy_message';
    public const UNLOCALIZED_MESSAGE = 'message';
    public const MAX_MESSAGE_LENGTH = 1000;
    public const NO_MESSAGE = '';
    private const SOURCE_DEPTH = 3;
    private const STATE_FILE = '/runtime/app-mode.json';

    private const NORMAL_LABEL = 'operational.normal';
    private const MAINTENANCE_LABEL = 'operational.maintenance';
    private const LOCKDOWN_LABEL = 'operational.lockdown';

    public static function stateFile(): string
    {
        return dirname(
            __DIR__,
            self::SOURCE_DEPTH,
        ) . self::STATE_FILE;
    }

    public function label(): string
    {
        return match ($this) {
            self::Normal => self::NORMAL_LABEL,
            self::Maintenance => self::MAINTENANCE_LABEL,
            self::Lockdown => self::LOCKDOWN_LABEL,
        };
    }

    /**
     * @param list<string> $supported
     * @return array<string, string>
     */
    public static function localizedMessages(mixed $saved, array $supported): array
    {
        $messages = [];

        if (is_array($saved)) {
            foreach ($supported as $locale) {
                $message = $saved[$locale] ?? null;

                if (is_string($message)) {
                    $messages[$locale] = $message;
                }
            }
        }

        return $messages;
    }
}
