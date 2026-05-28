<?php

namespace App\Http\Controllers;

use App\Exports\MemberExport;
use App\Helpers\ReferralCodeGenerator;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Repositories\Interfaces\DocumentRepositoryInterface;
use App\Repositories\Interfaces\MemberRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Note: run `php artisan storage:link` once after initial setup to create the public/storage symlink.

class MemberController extends Controller
{
    public function __construct(
        private MemberRepositoryInterface   $members,
        private DocumentRepositoryInterface $documents,
    ) {}

    /**
     * Display a paginated, searchable list of members.
     */
    public function index(Request $request): View
    {
        $members = $this->members->search(
            $request->only(['name', 'email', 'referral_code', 'status', 'date_from', 'date_to'])
        );

        return view('members.index', compact('members'));
    }

    /**
     * Show the member registration form.
     */
    public function create(): View
    {
        return view('members.create');
    }

    /**
     * Store a newly registered member.
     *
     * Generates a unique referral code, creates the member record, and
     * optionally stores a profile image document.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        // Resolve the referrer (if a valid referral code was supplied)
        $referrerId = null;
        if ($request->filled('referral_code')) {
            $referrer   = $this->members->findByReferralCode($request->input('referral_code'));
            $referrerId = $referrer?->id;
        }

        // Generate a unique referral code for the new member
        $referralCode = ReferralCodeGenerator::generate();

        // Create the member via the repository
        $member = $this->members->create([
            'name'          => $request->input('name'),
            'email'         => $request->input('email'),
            'password'      => $request->input('password'),
            'referral_code' => $referralCode,
            'referrer_id'   => $referrerId,
            // status defaults to 'pending' at the database level
        ]);

        // Handle optional profile image upload
        if ($request->hasFile('profile_image')) {
            $file      = $request->file('profile_image');
            $uuid      = Str::uuid()->toString();
            $extension = $file->getClientOriginalExtension();
            $path      = "members/profile-images/{$member->id}/{$uuid}.{$extension}";

            Storage::disk('public')->putFileAs(
                "members/profile-images/{$member->id}",
                $file,
                "{$uuid}.{$extension}"
            );

            $this->documents->createForMorphable(Member::class, $member->id, [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'file_size'         => $file->getSize(),
                'storage_path'      => $path,
            ]);
        }

        return redirect()
            ->route('members.show', $member)
            ->with('success', 'Member registered successfully.');
    }

    /**
     * Display a single member's profile.
     */
    public function show(Member $member): View
    {
        $referrer            = $member->referrer;
        $addresses           = $member->addresses()->with('addressType')->get();
        $documents           = $this->documents->findByMorphable(Member::class, $member->id);
        $referralTree        = $this->members->getReferralTree($member->id);
        $directReferralCount = $this->members->countDirectReferrals($member->id);

        return view('members.show', compact(
            'member',
            'referrer',
            'addresses',
            'documents',
            'referralTree',
            'directReferralCount',
        ));
    }

    /**
     * Show the form for editing a member.
     */
    public function edit(Member $member): View
    {
        return view('members.edit', compact('member'));
    }

    /**
     * Update an existing member's details.
     */
    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $data = $request->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        // Handle optional profile image upload
        if ($request->hasFile('profile_image')) {
            $file      = $request->file('profile_image');
            $uuid      = Str::uuid()->toString();
            $extension = $file->getClientOriginalExtension();
            $path      = "members/profile-images/{$member->id}/{$uuid}.{$extension}";

            Storage::disk('public')->putFileAs(
                "members/profile-images/{$member->id}",
                $file,
                "{$uuid}.{$extension}"
            );

            $this->documents->createForMorphable(Member::class, $member->id, [
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'file_size'         => $file->getSize(),
                'storage_path'      => $path,
            ]);
        }

        $this->members->update($member->id, $data);

        return redirect()
            ->route('members.show', $member)
            ->with('success', 'Member updated successfully.');
    }

    /**
     * Soft-delete a member.
     */
    public function destroy(Member $member): RedirectResponse
    {
        $this->members->delete($member->id);

        return redirect()
            ->route('members.index')
            ->with('success', 'Member deleted successfully.');
    }

    /**
     * Update a member's status.
     */
    public function updateStatus(Request $request, Member $member): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:pending,approved,rejected,terminated'],
        ]);

        $this->members->changeStatus($member->id, $request->input('status'));

        return redirect()
            ->back()
            ->with('success', 'Member status updated successfully.');
    }

    /**
     * Stream a CSV export of the filtered member list.
     *
     * Uses MemberExport (maatwebsite/excel) so the same filter logic is shared
     * between the paginated list and the download.
     *
     * Run: php artisan storage:link
     */
    public function exportCsv(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['name', 'email', 'referral_code', 'status', 'date_from', 'date_to']);

        return Excel::download(new MemberExport($filters), 'members.csv');
    }
}
