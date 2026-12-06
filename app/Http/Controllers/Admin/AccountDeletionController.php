<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountDeletionRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    public function index(Request $request)
    {
        AccountDeletionRequest::ensureTableExists();

        $status = $request->query('status', 'all');
        $query = AccountDeletionRequest::with(['user', 'processor'])->latest();

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => AccountDeletionRequest::count(),
            'pending' => AccountDeletionRequest::where('status', 'pending')->count(),
            'completed' => AccountDeletionRequest::where('status', 'completed')->count(),
            'rejected' => AccountDeletionRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.account_deletions.index', compact('requests', 'status', 'counts'));
    }

    public function approve(Request $request, AccountDeletionRequest $accountDeletion)
    {
        AccountDeletionRequest::ensureTableExists();

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $targetUser = $accountDeletion->user_id
            ? User::find($accountDeletion->user_id)
            : User::where('email', $accountDeletion->email)->first();

        if ($targetUser) {
            if ($targetUser->id === Auth::id()) {
                return back()->with('error', 'You cannot delete your own currently logged-in administrator account from here.');
            }
            $targetUser->delete();
        }

        $accountDeletion->update([
            'user_id' => null,
            'status' => 'completed',
            'admin_notes' => $validated['admin_notes'] ?? ($targetUser ? 'Account permanently deleted by administrator.' : 'No matching active user account found; request marked completed.'),
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        return back()->with('success', $targetUser
            ? "Account for {$accountDeletion->email} has been permanently deleted and request marked completed."
            : "No active user account matched {$accountDeletion->email}; request marked completed.");
    }

    public function reject(Request $request, AccountDeletionRequest $accountDeletion)
    {
        AccountDeletionRequest::ensureTableExists();

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $accountDeletion->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'] ?: 'Request rejected by administrator.',
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        return back()->with('success', "Account deletion request for {$accountDeletion->email} has been marked as rejected.");
    }

    public function destroy(AccountDeletionRequest $accountDeletion)
    {
        $accountDeletion->delete();
        return back()->with('success', 'Account deletion log removed.');
    }
}
