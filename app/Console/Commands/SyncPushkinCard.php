<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FilmCopy;
use App\Models\Schedule;
use App\Services\ProCultureClient;
use Exception;

class SyncPushkinCard extends Command
{
    // Название команды для запуска в консоли
    protected $signature = 'pushkin:sync';
    protected $description = 'Синхронизация фильмов и сеансов с платформой PRO.Культура.РФ';

    public function handle(ProCultureClient $client): int
    {
        $this->info('Старт синхронизации с Пушкинской картой...');

        // -----------------------------------------------------------------
        // ШАГ 1: Регистрируем фильмы (events)
        // -----------------------------------------------------------------
        $filmsToSync = FilmCopy::where('is_pushkin', true)
            ->whereNull('pro_culture_id')
            ->get();

        foreach ($filmsToSync as $film) {
            try {
                $this->info("Выгрузка фильма: {$film->name}");

                // Формируем пакет по документации Swagger
                $items = [
                    [
                        'entity' => [
                            'type' => 'events',
                            'name' => $film->name,
                            'description' => $film->description ?? 'Показ фильма ' . $film->name,
                            'category' => '65b91b8f103b41bf398b456d', // Категория "Кино"
                            'organization' => config('services.pro_culture.org_id'), // ID вашей организации
                            'places' => [config('services.pro_culture.place_id')], // ID "Джаз Кино"
                            'tags' => ['пушкинская карта']
                        ]
                    ]
                ];

                $result = $client->import($items);

                // Из ответа API достаем присвоенный ID (структура зависит от ответа Swagger)
                if (isset($result['status']) && $result['status'] === 'ok') {
                    // Предположим, сервер вернул id в массиве созданных сущностей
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

        // -----------------------------------------------------------------
        // ШАГ 2: Регистрируем сеансы (seances) для уже одобренных фильмов
        // -----------------------------------------------------------------
        // Ищем будущие сеансы, у которых фильм отмечен как "пушкинский", но сам сеанс еще не выгружен
        $schedulesToSync = Schedule::whereNull('pro_culture_event_id')
            ->whereHas('filmCopy', function ($query) {
                $query->where('is_pushkin', true)->whereNotNull('pro_culture_id');
            })
            ->where('start_date', '>=', now())
            ->with('filmCopy')
            ->get();

        foreach ($schedulesToSync as $seance) {
            try {
                $this->info("Выгрузка сеанса ID {$seance->id} на дату {$seance->start_date->format('Y-m-d')}");

                $items = [
                    [
                        'entity' => [
                            'type' => 'seances',
                            'event' => $seance->filmCopy->pro_culture_id, // К какому фильму привязан сеанс
                            'place' => config('services.pro_culture.place_id'), // Ваше Джаз Кино
                            'start' => $seance->start_time->toIso8601String(), // Время старта по ISO
                            'price' => $seance->price,
                            // Ссылка на покупку конкретно этого сеанса у вас на сайте
                            'saleUrl' => "https://jazz-cinema-site.ru" . $seance->id
                        ]
                    ]
                ];

                $result = $client->import($items);

                if (isset($result['status']) && $result['status'] === 'ok') {
                    $eventId = $result['items'][0]['id'] ?? null;
                    if ($eventId) {
                        $seance->update(['pro_culture_event_id' => $eventId]);
                        $this->info("Сеанс успешно зарегистрирован с eventId: {$eventId}");
                    }
                }
            } catch (Exception $e) {
                $this->error("Ошибка при выгрузке сеанса {$seance->id}: " . $e->getMessage());
            }
        }

        $this->info('Синхронизация завершена!');
        return Command::SUCCESS;
    }
}
