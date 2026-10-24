<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Infrastructure\Persistence;

/**
 * Doctrine сохраняет datetime без пояса, в часах того объекта, что ему передали, а приложение пишет время
 * в поясе по умолчанию. Параметр запроса в другом поясе (например, начало дня пользователя) нужно сначала
 * перевести, иначе границы съедут на разницу поясов.
 */
final class StorageTimezone
{
    public static function convert(\DateTimeImmutable $dateTime): \DateTimeImmutable
    {
        return $dateTime->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }
}
