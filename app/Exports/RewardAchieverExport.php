<?php

namespace App\Exports;

use App\Models\RewardAchiever;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RewardAchieverExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param array $filters  Accepted keys: date_from, date_to, member_id, promotion_id
     */
    public function __construct(private array $filters = []) {}

    /**
     * Return the filtered query used to build the export.
     */
    public function query()
    {
        $query = RewardAchiever::with([
            'member' => function ($q) {
                $q->withCount('referrals');
            },
            'promotion',
            'rewardTier',
        ]);

        if (!empty($this->filters['date_from'])) {
            $query->whereDate('recorded_date', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('recorded_date', '<=', $this->filters['date_to']);
        }

        if (!empty($this->filters['member_id'])) {
            $query->where('member_id', $this->filters['member_id']);
        }

        if (!empty($this->filters['promotion_id'])) {
            $query->where('promotion_id', $this->filters['promotion_id']);
        }

        return $query->orderBy('recorded_date', 'desc');
    }

    /**
     * CSV/Excel column headings.
     */
    public function headings(): array
    {
        return ['Member Name', 'Email', 'Referrals', 'Promotion', 'Tier Type', 'Tier Detail', 'Reward Amount', 'Recorded Date'];
    }

    /**
     * Map each RewardAchiever row to an export row.
     *
     * @param RewardAchiever $record
     */
    public function map($record): array
    {
        $tierType = '—';
        $tierDetail = '—';
        if ($record->rewardTier) {
            if ($record->rewardTier->is_incremental) {
                $tierType = "Repeating #{$record->tier_increment_index}";
                $step = $record->rewardTier->increment_step ?? 10;
                $tierDetail = "Every {$step} after {$record->rewardTier->referral_threshold}";
            } else {
                $tierType = 'One-time';
                $tierDetail = "At {$record->rewardTier->referral_threshold} referrals";
            }
        }

        return [
            $record->member->name ?? '—',
            $record->member->email ?? '—',
            $record->member->referrals_count ?? 0,
            $record->promotion->name ?? '—',
            $tierType,
            $tierDetail,
            number_format($record->reward_amount, 2),
            $record->recorded_date instanceof \Carbon\Carbon
                ? $record->recorded_date->format('Y-m-d')
                : $record->recorded_date,
        ];
    }
}
