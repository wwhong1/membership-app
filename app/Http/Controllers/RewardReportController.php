<?php

namespace App\Http\Controllers;

use App\Exports\RewardAchieverExport;
use App\Repositories\Interfaces\MemberRepositoryInterface;
use App\Repositories\Interfaces\PromotionRepositoryInterface;
use App\Repositories\Interfaces\RewardAchieverRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RewardReportController extends Controller
{
    public function __construct(
        private RewardAchieverRepositoryInterface $rewardAchievers,
        private MemberRepositoryInterface         $members,
        private PromotionRepositoryInterface      $promotions,
    ) {}

    /**
     * Display the paginated reward report with optional filters.
     *
     * Filters: date_from, date_to, member_id, promotion_id
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['date_from', 'date_to', 'member_id', 'promotion_id']);

        $rewards    = $this->rewardAchievers->search($filters);
        $members    = $this->members->getAllApproved();
        $promotions = $this->promotions->all();

        return view('rewards.index', compact('rewards', 'members', 'promotions', 'filters'));
    }

    /**
     * Export the filtered reward report as a downloadable CSV.
     *
     * Redirects back with an error flash message on failure.
     */
    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'member_id', 'promotion_id']);

        try {
            return Excel::download(
                new RewardAchieverExport($filters),
                'rewards.csv'
            );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to export reward report. Please try again.');
        }
    }
}
