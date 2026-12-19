<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Tickets\ReanalyzeFallbackTicketsAction;
use App\Contracts\TicketClassifierInterface;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Queries\DashboardMetricsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiMonitorController extends Controller
{
    public function index(
        TicketClassifierInterface $classifier,
        DashboardMetricsQuery $metricsQuery,
    ): View {
        $this->authorize('reanalyze', Ticket::class);

        $health = $classifier->health();
        $modelMetrics = $health['online'] ? $classifier->metrics() : null;
        $systemMetrics = $metricsQuery->forStaff();

        return view('admin.ai-monitor', [
            'health' => $health,
            'modelMetrics' => $modelMetrics,
            'systemMetrics' => $systemMetrics,
            'thresholds' => config('ai.thresholds'),
            'cacheConfig' => config('ai.prediction_cache'),
        ]);
    }

    public function reanalyze(ReanalyzeFallbackTicketsAction $action): RedirectResponse
    {
        $this->authorize('reanalyze', Ticket::class);

        $count = $action->execute();

        if ($count === 0) {
            return redirect()
                ->route('admin.ai-monitor.index')
                ->with('success', 'Tidak ada tiket fallback yang perlu dianalisis ulang.');
        }

        return redirect()
            ->route('admin.ai-monitor.index')
            ->with('success', sprintf('%d tiket fallback telah dimasukkan ke antrean untuk dianalisis ulang oleh AI.', $count));
    }

    public function reloadModel(TicketClassifierInterface $classifier): RedirectResponse
    {
        $this->authorize('reanalyze', Ticket::class);

        $result = $classifier->reloadModel();

        return redirect()
            ->route('admin.ai-monitor.index')
            ->with($result['reloaded'] ? 'success' : 'error', $result['message']);
    }
}
