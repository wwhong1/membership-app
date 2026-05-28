<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePromotionRequest;
use App\Http\Requests\UpdatePromotionRequest;
use App\Models\Promotion;
use App\Repositories\Interfaces\PromotionRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
    ) {}

    /**
     * Display a list of all promotions.
     */
    public function index(): View
    {
        $promotions = $this->promotions->all();

        return view('promotions.index', compact('promotions'));
    }

    /**
     * Show the form for creating a new promotion.
     */
    public function create(): View
    {
        return view('promotions.create');
    }

    /**
     * Store a newly created promotion.
     */
    public function store(StorePromotionRequest $request): RedirectResponse
    {
        $this->promotions->create($request->validated());

        return redirect()
            ->route('promotions.index')
            ->with('success', 'Promotion created successfully.');
    }

    /**
     * Show the form for editing an existing promotion.
     */
    public function edit(Promotion $promotion): View
    {
        return view('promotions.edit', compact('promotion'));
    }

    /**
     * Update an existing promotion.
     */
    public function update(UpdatePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $this->promotions->update($promotion->id, $request->validated());

        return redirect()
            ->route('promotions.index')
            ->with('success', 'Promotion updated successfully.');
    }
}
