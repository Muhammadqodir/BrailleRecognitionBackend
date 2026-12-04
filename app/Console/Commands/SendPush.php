<?php

namespace App\Console\Commands;

use App\Models\PushToken;
use App\Services\Push\FcmSender;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sends a push notification to app installs.
 *
 * Without --user it goes to every install that allowed notifications,
 * narrowed by --lang (the app's language when it posted the token) and
 * --platform. Write one message per language and send each with its --lang.
 * Always try --dry-run first: it prints how many installs would get it.
 *
 *   php artisan push:send --user=123 --title="Hi" --body="Test"
 *   php artisan push:send --lang=ru --title="…" --body="…" --dry-run
 */
class SendPush extends Command
{
    protected $signature = 'push:send
        {--title= : Notification title}
        {--body= : Notification text}
        {--user=* : Only these user ids (any permission state, for testing)}
        {--lang= : Only installs whose app language starts with this, e.g. ru}
        {--platform= : ios or android}
        {--data=* : key=value pairs the app receives with the push}
        {--dry-run : Count the installs, send nothing}';

    protected $description = 'Send a push notification to app installs through Firebase';

    public function handle(FcmSender $fcm): int
    {
        $title = trim((string) $this->option('title'));
        $body = trim((string) $this->option('body'));
        if ($title === '' || $body === '') {
            $this->error('Both --title and --body are needed.');

            return self::FAILURE;
        }

        $users = array_filter(array_map('intval', (array) $this->option('user')));
        $query = PushToken::query()
            ->when($users !== [], fn ($q) => $q->whereIn('user_id', $users), fn ($q) => $q->where('allowed', true))
            ->when($this->option('lang'), fn ($q, $lang) => $q->where('locale', 'like', strtolower($lang).'%'))
            ->when($this->option('platform'), fn ($q, $p) => $q->where('platform', $p));

        $count = (clone $query)->count();
        $this->info("{$count} install(s) match.");
        if ($this->option('dry-run') || $count === 0) {
            return self::SUCCESS;
        }
        if (!FcmSender::configured()) {
            $this->error('FCM is not configured: set FCM_SERVICE_ACCOUNT_PATH (or PLAY_SERVICE_ACCOUNT_PATH).');

            return self::FAILURE;
        }

        $data = [];
        foreach ((array) $this->option('data') as $pair) {
            [$k, $v] = array_pad(explode('=', (string) $pair, 2), 2, '');
            if ($k !== '') {
                $data[$k] = $v;
            }
        }

        $tally = [FcmSender::OK => 0, FcmSender::GONE => 0, FcmSender::FAILED => 0];
        $query->orderBy('id')->chunkById(200, function ($tokens) use ($fcm, $title, $body, $data, &$tally) {
            foreach ($tokens as $t) {
                try {
                    [$status, $detail] = $fcm->send($t->token, $title, $body, $data);
                } catch (Throwable $e) {
                    [$status, $detail] = [FcmSender::FAILED, $e->getMessage()];
                }
                $tally[$status]++;
                if ($status === FcmSender::OK) {
                    $t->forceFill(['last_sent_at' => now()])->save();
                } elseif ($status === FcmSender::GONE) {
                    $t->delete();
                } else {
                    $this->warn("token #{$t->id}: {$detail}");
                }
            }
        });

        $this->info("Sent {$tally['ok']}, removed {$tally['gone']} expired token(s), failed {$tally['failed']}.");

        return $tally[FcmSender::FAILED] > 0 && $tally[FcmSender::OK] === 0 ? self::FAILURE : self::SUCCESS;
    }
}
