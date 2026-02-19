<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Article;

/**
 * Notification Service Interface
 * Contract for notification operations
 */
interface NotificationServiceInterface
{
    /**
     * Notify subscribers about a published article
     *
     * @param Article $article
     * @return int Number of notifications sent
     */
    public function notifyArticlePublished(Article $article): int;

    /**
     * Send email notification
     *
     * @param array $recipients
     * @param string $subject
     * @param array $data
     * @param string|null $view
     * @return int Number of emails sent
     */
    public function sendEmail(
        array $recipients,
        string $subject,
        array $data = [],
        ?string $view = null
    ): int;

    /**
     * Send push notification
     *
     * @param array $userIds
     * @param string $title
     * @param string $message
     * @param array $data
     * @return int Number of notifications sent
     */
    public function sendPushNotification(
        array $userIds,
        string $title,
        string $message,
        array $data = []
    ): int;
}
