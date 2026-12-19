<?php

namespace App\Http\Controllers;

use App\Services\UserActivityFeedService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class UserActivityController extends Controller
{
    public function index(Request $request, UserActivityFeedService $feed)
    {
        $all = $feed->forUser($request->user(), 100);
        $perPage = 25;
        $page = LengthAwarePaginator::resolveCurrentPage('page');
        $activities = new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('activity.index', compact('activities'));
    }

    public function statement(Request $request, UserActivityFeedService $feed)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $rows = $feed->forUser($request->user(), 1000);
        if (!empty($filters['from'])) $rows = $rows->filter(fn (array $row) => $row['created_at']->gte(Carbon::parse($filters['from'])->startOfDay()));
        if (!empty($filters['to'])) $rows = $rows->filter(fn (array $row) => $row['created_at']->lte(Carbon::parse($filters['to'])->endOfDay()));

        $filename = 'kayxchange-account-statement-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            $safeText = static function ($value): string {
                $value = (string) ($value ?? '');
                return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
            };
            fputcsv($output, ['Date (WAT)', 'Activity', 'Status', 'Asset', 'Amount', 'Naira value', 'Reference']);
            foreach ($rows as $row) {
                fputcsv($output, [
                    $row['created_at']->timezone('Africa/Lagos')->toIso8601String(),
                    $safeText($row['title'] ?? ''), $safeText($row['status'] ?? ''), $safeText($row['currency'] ?? ''),
                    $row['amount'] ?? '', $row['amount_ngn'] ?? (($row['currency'] ?? '') === 'NGN' ? ($row['amount'] ?? '') : ''),
                    $safeText($row['reference'] ?? ''),
                ]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
