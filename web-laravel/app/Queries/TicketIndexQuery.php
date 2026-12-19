<?php

namespace App\Queries;

use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TicketIndexQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Ticket>
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = Ticket::query()
            ->with(['user:id,name,email', 'assignee:id,name', 'latestAnalysis']);

        if ($user->isCustomer()) {
            $query->where('user_id', $user->id);
        }

        $status = is_string($filters['status'] ?? null) ? $filters['status'] : null;
        if ($status !== null && TicketStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $priority = is_string($filters['priority'] ?? null) ? $filters['priority'] : null;
        if ($priority !== null && TicketPriority::tryFrom($priority) !== null) {
            $query->where('priority', $priority);
        }

        $sentiment = is_string($filters['sentiment'] ?? null) ? $filters['sentiment'] : null;
        if ($sentiment !== null && SentimentLabel::tryFrom($sentiment) !== null) {
            $query->where('sentiment', $sentiment);
        }

        $category = is_string($filters['category'] ?? null) ? $filters['category'] : null;
        if ($category !== null && TicketCategory::tryFrom($category) !== null) {
            $query->where('category', $category);
        }

        if (($filters['needs_recheck'] ?? null) === '1' || ($filters['needs_recheck'] ?? null) === true) {
            $query->where('needs_ai_recheck', true);
        }

        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $sub) use ($like): void {
                $sub->where('ticket_code', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like);
            });
        }

        $sort = is_string($filters['sort'] ?? null) ? $filters['sort'] : 'priority';
        if ($sort === 'newest') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        } else {
            // Default SLA-fair priority queue: highest priority first, oldest ticket first
            $query->orderByDesc('priority_rank')->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginate(User $user, array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $limit = $perPage ?? (int) config('ai.pagination.per_page', 15);

        return $this->build($user, $filters)
            ->paginate($limit)
            ->withQueryString();
    }
}
