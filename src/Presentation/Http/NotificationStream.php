<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Http;

use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Notifications\NotificationService;

/** New notifications as they are made (server-sent events), for apps and for the bell on the site. Ends after 25 seconds; the browser connects again. */
final class NotificationStream
{
    private const SECONDS = 25;

    public static function open(Request $request, NotificationService $notifications, int $userId): Response
    {
        $last = $request->header('Last-Event-ID');
        $after = ctype_digit($last) ? (int) $last : (int) ($notifications->page($userId, null, 1)[0]['id'] ?? 0);

        return Response::stream(static function () use ($notifications, $userId, $after): void {
            $end = microtime(true) + self::SECONDS;
            echo "retry: 3000\n\n";
            do {
                foreach ($notifications->since($userId, $after) as $n) {
                    $after = (int) $n['id'];
                    echo "id: $after\nevent: notification\ndata: " . json_encode(Shapes::notification($n), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
                }
                echo ": here\n\n";
                flush();
                if (connection_aborted() === 1) {
                    return;
                }
                sleep(2);
            } while (microtime(true) < $end);
        }, 'text/event-stream')->withHeader('X-Accel-Buffering', 'no');
    }
}
