<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\FilmCopy;
use App\Models\Schedule;
use App\Services\ProCultureClient;
use Exception;

class SyncPushkinCard extends Command
{
    protected $signature = 'pushkin:sync {--dry-run : Формировать пакеты без отправки в PRO.Культура.РФ и без записи ID}';
    protected $description = 'Синхронизация фильмов и сеансов с платформой PRO.Культура.РФ';

    public function handle(ProCultureClient $client): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $missingConfig = [];
        if (!config('services.pro_culture.url')) {
            $missingConfig[] = 'PRO_CULTURE_URL';
        }
        if (!config('services.pro_culture.token')) {
            $missingConfig[] = 'PRO_CULTURE_TOKEN';
        }
        if ($missingConfig !== []) {
            $message = 'pushkin:sync пропущена: не заполнены ' . implode(', ', $missingConfig) . ' в .env.';
            Log::info($message, ['missing_config' => $missingConfig]);
            $this->info($message);
            return Command::SUCCESS;
        }

        $this->info('Старт синхронизации с Пушкинской картой...' . ($dryRun ? ' [DRY-RUN]' : ''));

        $filmsToSync = FilmCopy::where('is_pushkin', true)
            ->whereNull('pro_culture_id')
            ->get();

        foreach ($filmsToSync as $film) {
            try {
                $this->info("Выгрузка фильма: {$film->name}");

                $items = [
                    [
                        'entity' => [
                            'type' => 'events',
                            'name' => $film->name,
                            'description' => $film->description ?? 'Показ фильма ' . $film->name,
                            'category' => '65b91b8f103b41bf398b456d',
                            'organization' => config('services.pro_culture.org_id'),
                            'places' => [config('services.pro_culture.place_id')],
                            'tags' => ['пушкинская карта']
                        ]
                    ]
                ];

                if ($dryRun) {
                    $this->line('DRY-RUN package (film): ' . json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    continue;
                }

                $result = $client->import($items);

                if (isset($result['status']) && $result['status'] === 'ok') {
                    $proCultureId = $result['items'][0]['id'] ?? null;

                    if ($proCultureId) {
                        $film->update(['pro_culture_id' => $proCultureId]);
                        $this->info("Фильм успешно зарегистрирован с ID: {$proCultureId}");
                    }
                }
            } catch (Exception $e) {
                $this->error("Ошибка при выгрузке фильма {$film->id}: " . $e->getMessage());
            }
        }

        $schedulesToSync = Schedule::whereNull('pro_culture_event_id')
            ->whereHas('filmCopy', function ($query) {
                $query->where('is_pushkin', true)->whereNotNull('pro_culture_id');
            })
            ->where('start_date', '>=', now())
            ->with('filmCopy')
            ->get();

        foreach ($schedulesToSync as $seance) {
            try {
                $this->info("Выгрузка сеанса ID {$seance->external_performance_id} на дату {$seance->start_date->format('Y-m-d')}");

                $items = [
                    [
                        'entity' => [
                            'type' => 'seances',
                            'event' => $seance->filmCopy->pro_culture_id,
                            'place' => config('services.pro_culture.place_id'),
                            'start' => $seance->start_time->toIso8601String(),
                            'price' => $seance->price,
                            'saleUrl' => rtrim((string) config('services.pro_culture.site_url'), '/') . '/' . $seance->external_performance_id
                        ]
                    ]
                ];

                if ($dryRun) {
                    $this->line('DRY-RUN package (seance): ' . json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    continue;
                }

                $result = $client->import($items);

                if (isset($result['status']) && $result['status'] === 'ok') {
                    $eventId = $result['items'][0]['id'] ?? null;
                    if ($eventId) {
                        $seance->update(['pro_culture_event_id' => $eventId]);
                        $this->info("Сеанс успешно зарегистрирован с eventId: {$eventId}");
                    }
                }
            } catch (Exception $e) {
                $this->error("Ошибка при выгрузке сеанса {$seance->external_performance_id}: " . $e->getMessage());
            }
        }

        $this->info('Синхронизация завершена!');
        return Command::SUCCESS;
    }
}
