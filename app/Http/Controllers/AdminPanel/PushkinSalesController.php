<?php

namespace App\Http\Controllers\AdminPanel;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Sale;
use App\Models\Schedule;
use App\Jobs\SendTicketToVtbRegistryJob;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushkinSalesController extends Controller
{
    public function retryVtb(int $id)
    {
        $sale = Sale::findOrFail($id);
        if ($sale->type !== 'tbank_pushkin') return response()->json(['message' => 'Продажа не относится к Пушкинской карте'], 422);
        $schedule = Schedule::where('external_performance_id', $sale->external_performance_id)->first();
        if (!$schedule) return response()->json(['message' => 'Сеанс для продажи не найден'], 422);
        $seats = is_array($sale->seats) ? $sale->seats : (json_decode((string) $sale->seats, true) ?: []);
        $sale->update(['vtb_registry_status' => 'PENDING', 'vtb_registry_error' => null]);
        SendTicketToVtbRegistryJob::dispatch($sale->fresh(), $schedule, $seats);
        return response()->json(['success' => true, 'data' => ['id' => (int) $sale->id, 'vtb_registry_status' => $sale->vtb_registry_status, 'vtb_registry_sent_at' => $sale->vtb_registry_sent_at, 'vtb_registry_error' => $sale->vtb_registry_error]]);
    }
    public function get(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $status = $request->input('payment_status');
        $search = trim((string) $request->input('search', ''));
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));

        $query = $this->baseQuery($dateFrom, $dateTo, $status, $search);
        $summaryRows = (clone $query)->get(['sales.payment_status', 'sales.seats', 'transaction_data.amount']);
        $summary = ['paid_tickets' => 0, 'paid_amount' => 0, 'returns' => 0];
        foreach ($summaryRows as $row) {
            $tickets = $this->seatCount($row->seats);
            if ((string) $row->payment_status === 'PAID') {
                $summary['paid_tickets'] += $tickets;
                $summary['paid_amount'] += (float) ($row->amount ?? 0);
            }
            if ((string) $row->payment_status === 'RETURN') {
                $summary['returns'] += $tickets;
            }
        }
        $summary['paid_amount'] = round($summary['paid_amount'], 2);

        $paginator = $query->orderByDesc('sales.date')->orderByDesc('sales.id')->paginate($perPage);
        $hallIds = $paginator->getCollection()->pluck('structure_element_id')->filter()->unique();
        $halls = Hall::query()->whereIn('structure_id', $hallIds)->get()->keyBy(fn ($hall) => (string) $hall->structure_id);
        $paginator->getCollection()->transform(function ($row) use ($halls) {
            $hall = $halls->get((string) $row->structure_element_id);
            return [
                'id' => (int) $row->id,
                'created_at' => $row->created_at,
                'date' => $row->sale_date,
                'reservation_number' => $row->reservation_number,
                'film_name' => $row->film_name,
                'seance_datetime' => $this->seanceDateTime($row->start_date, $row->start_time),
                'hall_name' => $hall->name ?? $row->hall_name,
                'seats_formatted' => $this->formatSeats($row->seats, $hall),
                'amount' => $row->amount !== null ? (float) $row->amount : null,
                'pro_culture_event_id' => $row->pro_culture_event_id,
                'payment_id' => $row->payment_id,
                'payment_status' => $row->payment_status,
                'repayment_status' => $row->repayment_status,
            ];
        });

        return response()->json([
            'summary' => $summary,
            'items' => $paginator->items(),
            'data' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    private function baseQuery($dateFrom, $dateTo, $status, string $search)
    {
        $latestTransaction = DB::table('transactions as tx_latest')
            ->select('tx_latest.reservation_id', DB::raw('MAX(tx_latest.id) as latest_id'))
            ->groupBy('tx_latest.reservation_id');
        $query = Sale::query()
            ->leftJoin('schedules', 'schedules.external_performance_id', '=', 'sales.external_performance_id')
            ->leftJoin('film_copies', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->leftJoinSub($latestTransaction, 'latest_transaction', fn ($join) => $join->on('latest_transaction.reservation_id', '=', 'sales.reservation_id'))
            ->leftJoin('transactions as transaction_data', 'transaction_data.id', '=', 'latest_transaction.latest_id')
            ->where('sales.type', 'tbank_pushkin')
            ->select([
                'sales.id', 'sales.created_at', 'sales.date as sale_date', 'sales.reservation_number',
                'sales.reservation_id', 'sales.structure_element_id', 'sales.seats', 'sales.payment_status',
                'sales.repayment_status', 'sales.vtb_registry_status', 'sales.vtb_registry_sent_at', 'sales.vtb_registry_error', 'schedules.start_date', 'schedules.start_time', 'schedules.hall as hall_name',
                'schedules.pro_culture_event_id', 'film_copies.name as film_name', 'transaction_data.amount',
                'transaction_data.payment_id',
            ]);
        if ($dateFrom) $query->whereDate('sales.date', '>=', Carbon::parse($dateFrom)->toDateString());
        if ($dateTo) $query->whereDate('sales.date', '<=', Carbon::parse($dateTo)->toDateString());
        if (in_array($status, ['PAID', 'RETURN'], true)) $query->where('sales.payment_status', $status);
        if ($search !== '') {
            $query->where(fn ($builder) => $builder->where('sales.reservation_number', 'like', "%{$search}%")->orWhere('film_copies.name', 'like', "%{$search}%"));
        }
        return $query;
    }

    private function seatCount($seats): int
    {
        if (is_string($seats)) $seats = json_decode($seats, true);
        return is_array($seats) ? count($seats) : 0;
    }

    private function formatSeats($seats, $hall): string
    {
        if (is_string($seats)) $seats = json_decode($seats, true);
        if (!is_array($seats) || !$hall || !$hall->hall_structure) return '';
        $structure = @unserialize($hall->hall_structure);
        if (!is_array($structure)) return '';
        $formatted = [];
        foreach ($seats as $seat) {
            $key = array_search($seat, array_column($structure, 'name'), true);
            $formatted[] = $key !== false && isset($structure[$key])
                ? 'ряд ' . ($structure[$key]['row'] ?? '') . ', место ' . ($structure[$key]['label'] ?? $seat)
                : (string) $seat;
        }
        return implode('; ', $formatted);
    }

    private function seanceDateTime($date, $time): ?string
    {
        if (!$date) return null;
        try {
            $value = Carbon::parse($date);
            if ($time) $value->setTimeFromTimeString((string) $time);
            return $value->format('d.m.Y H:i');
        } catch (\Throwable $exception) {
            return trim((string) $date . ' ' . (string) $time);
        }
    }
}
