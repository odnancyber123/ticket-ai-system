<?php

namespace App\Http\Controllers;

use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Queries\DashboardMetricsQuery;
use App\Queries\TicketIndexQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardMetricsQuery $metricsQuery,
        TicketIndexQuery $ticketIndexQuery,
    ): View {
        $user = $request->user();
        $metrics = $user->isStaff()
            ? $metricsQuery->forStaff()
            : $metricsQuery->forCustomer($user);

        $filters = $request->only(['status', 'priority', 'sentiment', 'category', 'search', 'sort', 'needs_recheck']);
        $tickets = $ticketIndexQuery->paginate($user, $filters);

        return view('dashboard', [
            'metrics' => $metrics,
            'tickets' => $tickets,
            'filters' => $filters,
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'sentiments' => SentimentLabel::cases(),
            'categories' => TicketCategory::cases(),
        ]);
    }
}
