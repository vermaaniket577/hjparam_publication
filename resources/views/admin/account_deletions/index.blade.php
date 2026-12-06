@extends('layouts.admin')
@section('title', 'Account Deletion Requests')
@section('breadcrumb', 'Account Deletion Requests')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Account Deletion Requests</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Review and process user account deletion requests submitted via <a href="{{ route('delete-account') }}" target="_blank" class="text-blue-600 hover:underline font-medium">/delete-account</a>.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.pages.index') }}"
                class="px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50">
                Manage Legal Pages
            </a>
            <a href="{{ route('delete-account') }}" target="_blank"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow">
                View Public Page &nearr;
            </a>
        </div>
    </div>

    <!-- Status Filter Tabs & Search -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'completed' => 'Completed', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.account-deletions.index', ['status' => $key, 'search' => request('search')]) }}"
                    class="px-4 py-2 rounded-lg text-xs font-bold uppercase tracking-wider transition {{ $status === $key ? 'bg-blue-600 text-white shadow' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50' }}">
                    {{ $label }} ({{ $counts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.account-deletions.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..."
                class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm focus:ring-blue-500 focus:border-blue-500">
            <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold rounded-lg">
                Filter
            </button>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="bg-white dark:bg-gray-800 shadow rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Requester</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Reason / Notes</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Account Match</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Requested</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($requests as $req)
                        @php
                            $matchedUser = $req->user ?? \App\Models\User::where('email', $req->email)->first();
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-4">
                                <div class="text-sm font-bold text-gray-900 dark:text-white">{{ $req->name }}</div>
                                <div class="text-xs text-gray-500 font-mono">{{ $req->email }}</div>
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <p class="text-xs text-gray-700 dark:text-gray-300 line-clamp-2">{{ $req->reason ?: 'No reason specified' }}</p>
                                @if($req->admin_notes)
                                    <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-1">Admin: {{ $req->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs">
                                @if($matchedUser)
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold">
                                        User #{{ $matchedUser->id }} ({{ $matchedUser->role ?? 'user' }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 font-medium">
                                        No active user
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($req->status === 'pending')
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                @elseif($req->status === 'completed')
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-green-100 text-green-800">Completed</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-red-100 text-red-800">Rejected</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                <div>{{ $req->created_at->format('M d, Y H:i') }}</div>
                                @if($req->processed_at)
                                    <div class="text-[11px] text-gray-400">Processed {{ $req->processed_at->format('M d, Y') }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-xs font-semibold space-x-2">
                                @if($req->status === 'pending')
                                    <form action="{{ route('admin.account-deletions.approve', $req) }}" method="POST" class="inline-block"
                                        onsubmit="return confirm('Approve and permanently delete the user account for {{ $req->email }}? This cannot be undone.');">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-sm">
                                            Approve &amp; Delete
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.account-deletions.reject', $req) }}" method="POST" class="inline-block"
                                        onsubmit="return confirm('Reject this account deletion request?');">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg">
                                            Reject
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.account-deletions.destroy', $req) }}" method="POST" class="inline-block"
                                    onsubmit="return confirm('Remove this request log?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-red-600 px-2 py-1">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                No account deletion requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
@endsection
