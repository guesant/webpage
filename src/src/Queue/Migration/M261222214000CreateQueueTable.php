<?php

declare(strict_types=1);

namespace App\Queue\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261222214000CreateQueueTable implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const QUEUE_TABLE = 'queue';
    private const QUEUE_SCHEMA = [
        "id" => "bigserial PRIMARY KEY",
        "channel" => "varchar(255) NOT NULL",
        "job" => "bytea NOT NULL",
        "pushed_at" => "integer NOT NULL",
        "ttr" => "integer NOT NULL",
        "delay" => "integer NOT NULL DEFAULT 0",
        "priority" => "integer NOT NULL DEFAULT 1024",
        "reserved_at" => "integer NULL",
        "attempt" => "integer NULL",
        "done_at" => "integer NULL",
    ];
    private const QUEUE_CHANNEL_INDEX = [
        self::QUEUE_TABLE,
        "queue_channel_idx",
        ["channel"],
    ];
    private const QUEUE_RESERVED_AT_INDEX = [
        self::QUEUE_TABLE,
        "queue_reserved_at_idx",
        ["reserved_at"],
    ];
    private const QUEUE_PRIORITY_INDEX = [
        self::QUEUE_TABLE,
        "queue_priority_idx",
        ["priority"],
    ];

    public function up(MigrationBuilder $b): void
    {
        $b->createTable(
            self::QUEUE_TABLE,
            self::QUEUE_SCHEMA,
        );
        $b->createIndex(...self::QUEUE_CHANNEL_INDEX);
        $b->createIndex(...self::QUEUE_RESERVED_AT_INDEX);
        $b->createIndex(...self::QUEUE_PRIORITY_INDEX);
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable(self::QUEUE_TABLE);
    }
}
