<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Repositories\MemberRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Property 7: Pagination Consistency
 *
 * For any search filter, the sum of record counts across all pages equals
 * the total count returned by the paginator.
 *
 * Validates: Requirements 2.1, 10.4
 */
class PaginationConsistencyPropertyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Provides varied member counts to exercise boundary conditions:
     * - 0: empty result set
     * - 1: single record (well below page size)
     * - 24: one record short of a full page
     * - 25: exactly one full page
     * - 26: one record spills onto a second page
     * - 75: exactly three full pages
     *
     * @return array<string, array{int}>
     */
    public static function memberCountProvider(): array
    {
        return [
            '0 members'  => [0],
            '1 member'   => [1],
            '24 members' => [24],
            '25 members' => [25],
            '26 members' => [26],
            '75 members' => [75],
        ];
    }

    /**
     * Property 7: sum(page items) === paginator->total() for any member count.
     *
     * Seeds $count members, then iterates every page of the default (no-filter)
     * search result, accumulating the item count per page. The accumulated sum
     * must equal the total reported by the first paginator call.
     *
     * Validates: Requirements 2.1, 10.4
     */
    #[DataProvider('memberCountProvider')]
    public function test_sum_of_page_items_equals_paginator_total(int $count): void
    {
        // Seed $count members with unique emails and referral codes.
        for ($i = 0; $i < $count; $i++) {
            Member::create([
                'name'          => "Member {$i}",
                'email'         => "member{$i}@example.com",
                'password'      => bcrypt('password'),
                'referral_code' => strtoupper(substr(md5("member{$i}"), 0, 8)),
                'status'        => 'pending',
            ]);
        }

        $repository = new MemberRepository();
        $perPage    = 25;

        // Fetch page 1 to obtain the authoritative total and lastPage values.
        Paginator::currentPageResolver(fn () => 1);
        $firstPage = $repository->search([], $perPage);
        $total     = $firstPage->total();
        $lastPage  = $firstPage->lastPage();

        // Accumulate item counts across every page.
        $sumOfItems = 0;
        for ($page = 1; $page <= $lastPage; $page++) {
            Paginator::currentPageResolver(fn () => $page);
            $paginator   = $repository->search([], $perPage);
            $sumOfItems += $paginator->count();
        }

        $this->assertEquals(
            $total,
            $sumOfItems,
            "Sum of page items ({$sumOfItems}) does not equal paginator total ({$total}) for {$count} seeded members."
        );
    }
}
