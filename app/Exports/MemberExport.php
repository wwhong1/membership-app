<?php

namespace App\Exports;

use App\Models\Member;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MemberExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param array $filters  Accepted keys: name, email, referral_code
     */
    public function __construct(private array $filters = []) {}

    /**
     * Return the filtered query used to build the export.
     */
    public function query()
    {
        $query = Member::query();

        if (!empty($this->filters['name'])) {
            $query->where('name', 'like', '%' . $this->filters['name'] . '%');
        }

        if (!empty($this->filters['email'])) {
            $query->where('email', 'like', '%' . $this->filters['email'] . '%');
        }

        if (!empty($this->filters['referral_code'])) {
            $query->where('referral_code', 'like', '%' . $this->filters['referral_code'] . '%');
        }

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc');
    }

    /**
     * CSV column headings.
     */
    public function headings(): array
    {
        return ['ID', 'Name', 'Email', 'Referral Code', 'Status', 'Registered At'];
    }

    /**
     * Map each Member row to a CSV row.
     *
     * @param Member $member
     */
    public function map($member): array
    {
        return [
            $member->id,
            $member->name,
            $member->email,
            $member->referral_code,
            $member->status,
            $member->created_at?->toDateTimeString(),
        ];
    }
}
