<?php

namespace App\Notifications;

use App\Models\Game;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class YourTurn extends Notification
{
    public function __construct(public Game $game, public string $mover) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $state = $this->game->state;
        $limit = (int) ($this->game->settings['turn_minutes'] ?? 0);

        return (new MailMessage)
            ->subject("Your turn in campaign #{$this->game->id}")
            ->greeting("Your move, {$notifiable->name}.")
            ->line("{$this->mover} has finished. It's round {$state['round']} and your armies await orders.")
            ->when($limit > 0, fn ($m) => $m->line('You have '.($limit >= 1440 ? '1 day' : "$limit minutes").' before the AI may play this turn for you.'))
            ->action('Take your turn', route('games.show', $this->game))
            ->line('You can switch these emails off on your profile.');
    }
}
