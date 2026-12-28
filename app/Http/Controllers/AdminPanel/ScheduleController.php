<?php

namespace App\Http\Controllers\AdminPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Firebase\JWT\JWT;
use App\Services\FilmCopy\ScheduleServices;
use Illuminate\Http\Request;
use App\Http\Requests\AdminPanel\GetScheduleRequest;

class ScheduleController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin-panel/schedule",
     *     tags={"Админ панель"},
     *     summary="Получение списка расписания",
     *     @OA\Parameter(
     *       name="page",
     *       in="query",
     *       @OA\Schema(
     *               type="integer"
     *           )
     *      ),
     *      @OA\Parameter(
     *       name="search",
     *       in="query",
     *       @OA\Schema(
     *               type="string"
     *           )
     *      ),
     *      @OA\Parameter(
     *       name="start",
     *       in="query",
     *       @OA\Schema(
     *               type="string"
     *           )
     *      ),
     *      @OA\Parameter(
     *       name="end",
     *       in="query",
     *       @OA\Schema(
     *               type="string"
     *           )
     *      ),
     *     @OA\Parameter(
     *       name="user_id",
     *       in="query",
     *       @OA\Schema(
     *               type="string"
     *           )
     *      ),
     *     @OA\Response(
     *         response="200",
     *         description="",
     *         @OA\MediaType(
     *              mediaType="application/json"
     *         )
     *     )
     * )
     */
    public function get(GetScheduleRequest $request)
    {

        return response()->json(
            app(ScheduleServices::class)->getScheduleByFilter($request->toDto()),
            200
        );

    }

    /**
     * @OA\Delete(
     *     path="/api/admin-panel/schedule/{id}",
     *     tags={"Админ панель"},
     *     summary="Удаление сеанса по id",
     *     @OA\Response(
     *         response="200",
     *         description="",
     *         @OA\MediaType(
     *              mediaType="application/json"
     *         )
     *     )
     * )
     */
    public function delete(Request $request, $id)
    {
        return response()->json(
            app(ScheduleServices::class)->delete((int)$id),
            200
        );

    }


    /**
     * @OA\Put(
     *     path="/api/admin-panel/schedule/{id}/{status}",
     *     tags={"Админ панель"},
     *     summary="Обновление статуса публичной продажи сеанса",
     *     description="Позволяет включить или выключить возможность покупки билетов без авторизации",
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Внешний ID сеанса (Performance ID)",
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Parameter(
     *         name="status",
     *         in="path",
     *         required=true,
     *         description="Новый статус (true или false)",
     *         @OA\Schema(
     *             type="string",
     *             enum={"true", "false"}
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response="200",
     *         description="Статус успешно обновлен",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Статус изменен")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response="404",
     *         description="Сеанс с таким ID не найден"
     *     )
     * )
     */

    public function getById(int $id)
    {
        $schedule = \App\Models\Schedule::findOrFail($id);
        $filmCopy = \App\Models\FilmCopy::query()->where("external_film_copy_id", $schedule->external_film_copy_id)->first();
        $dateTime = \Carbon\Carbon::parse($schedule->start_date . " " . $schedule->start_time);

        return response()->json([
            "id" => $schedule->id,
            "name" => $filmCopy?->name,
            "hall" => $schedule->hall,
            "dateTime" => $dateTime->format("d.m.Y H:i"),
            "start_date" => $schedule->start_date,
            "start_time" => $schedule->start_time,
            "external_performance_id" => $schedule->external_performance_id,
            "external_film_copy_id" => $schedule->external_film_copy_id,
            "is_public_sellable" => (bool) $schedule->is_public_sellable,
            "pro_culture_event_id" => $schedule->pro_culture_event_id,
            "filmCopy" => [
                "id" => $filmCopy?->id,
                "is_pushkin" => (bool) ($filmCopy?->is_pushkin ?? false),
            ],
        ], 200);
    }

    public function update(\Illuminate\Http\Request $request, ?int $id = null)
    {
        $id = $id ?? $request->input("id");
        if (!is_numeric($id) || (int) $id < 1) {
            abort(404, "Schedule ID is required");
        }
        $id = (int) $id;

        $isPublicSellable = filter_var($request->input("is_public_sellable"), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $proCultureEventId = $request->input("pro_culture_event_id");
        if ($proCultureEventId === "") {
            $proCultureEventId = null;
        }
        $request->merge([
            "is_public_sellable" => $isPublicSellable,
            "pro_culture_event_id" => $proCultureEventId,
        ]);

        $validated = $request->validate([
            "is_public_sellable" => ["required", "boolean"],
            "pro_culture_event_id" => ["nullable", "integer", "min:0"],
        ]);

        $schedule = \App\Models\Schedule::findOrFail($id);
        $schedule->update([
            "is_public_sellable" => (bool) $validated["is_public_sellable"],
            "pro_culture_event_id" => $validated["pro_culture_event_id"] ?? null,
        ]);

        return response()->json([
            "success" => true,
            "message" => "Сеанс обновлен",
            "data" => [
                "id" => $schedule->id,
                "is_public_sellable" => (bool) $schedule->is_public_sellable,
                "pro_culture_event_id" => $schedule->pro_culture_event_id,
            ],
        ], 200);
    }

    public function updateIsPublicSellable(int $id,string $status) {
        return response()->json(
            app(ScheduleServices::class)->updateIsPublicSellable($id,$status),
            200
        );
    }
}
