<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Article;

/**
 * Article Published Notification
 * Sent to subscribers when a new article is published
 */
class ArticlePublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The article instance
     *
     * @var \App\Models\Article
     */
    public $article;

    /**
     * Create a new notification instance
     *
     * @param \App\Models\Article $article
     */
    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    /**
     * Get the notification's delivery channels
     *
     * @param mixed $notifiable
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        // Add mail channel if user has email notifications enabled
        if ($notifiable->email_notifications ?? true) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification
     *
     * @param mixed $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Article Published: ' . $this->article->title)
            ->greeting('Hello ' . ($notifiable->name ?? 'Subscriber') . '!')
            ->line('A new article has been published that matches your interests.')
            ->line('**' . $this->article->title . '**')
            ->line($this->article->excerpt ?? substr($this->article->content, 0, 100) . '...')
            ->action('Read Article', url('/articles/' . $this->article->slug))
            ->line('Thank you for subscribing to our updates!');
    }

    /**
     * Get the array representation of the notification
     *
     * @param mixed $notifiable
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'article_id' => $this->article->id,
            'article_title' => $this->article->title,
            'article_slug' => $this->article->slug,
            'article_excerpt' => $this->article->excerpt,
            'author_id' => $this->article->author_id,
            'author_name' => $this->article->author?->name,
            'published_at' => $this->article->published_at?->toIso8601String(),
            'notification_type' => 'article_published',
        ];
    }
}
