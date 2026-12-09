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

    public function updateIsPublicSellable(int $id,string $status) {
        return response()->json(
            app(ScheduleServices::class)->updateIsPublicSellable($id,$status),
            200
        );
    }
}
