<?php
/**
 * Pusher WebSocket Integration
 * Triggers real-time events to connected clients
 */
class PusherService
{
    private static ?object $instance = null;

    private static function getInstance(): ?object
    {
        if (self::$instance !== null) return self::$instance;

        if (!class_exists('\Pusher\Pusher')) return null;

        self::$instance = new Pusher\Pusher(
            Env::get('PUSHER_KEY'),
            Env::get('PUSHER_SECRET'),
            Env::get('PUSHER_APP_ID'),
            [
                'cluster'   => Env::get('PUSHER_CLUSTER'),
                'useTLS'    => true,
                'encrypted' => true,
            ]
        );

        return self::$instance;
    }

    public static function trigger(string $channel, string $event, array $data): bool
    {
        $pusher = self::getInstance();
        if (!$pusher) return false;

        try {
            $pusher->trigger($channel, $event, $data);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    // Convenience methods
    public static function stockUpdated(array $data): void
    {
        self::trigger('inventory-channel', 'stock-updated', $data);
    }

    public static function lowStockAlert(array $data): void
    {
        self::trigger('alerts-channel', 'low-stock-alert', $data);
    }

    public static function dashboardRefresh(array $data): void
    {
        self::trigger('dashboard-channel', 'dashboard-refresh', $data);
    }

    public static function activityFeed(array $data): void
    {
        self::trigger('activity-channel', 'new-activity', $data);
    }
}