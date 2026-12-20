@extends('layouts.admin')

@section('title', 'Journals Management')
@section('breadcrumb', 'Journals')

@section('content')
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-xl font-semibold text-gray-800">All Journals</h2>
            <a href="{{ route('admin.journals.create') }}"
                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition duration-150 ease-in-out">Add
                New Journal</a>
        </div>

        <!-- Search & Filter Bar -->
        <div class="px-6 py-3 bg-gray-50 border-b border-gray-200">
            <form method="GET" action="{{ route('admin.journals.index') }}" class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[220px]">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search by title, slug, ISSN, or subject..."
                        class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <select name="status"
                    class="py-2 px-3 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>

                <button type="submit"
                    class="px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-900 transition">
                    Filter
                </button>

                @if(request()->filled('search') || request()->filled('status'))
                    <a href="{{ route('admin.journals.index') }}"
                        class="px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 bg-white border border-gray-300 rounded-md hover:bg-gray-100 transition">
                        Clear
                    </a>
                @endif

                <span class="text-xs text-gray-500 ml-auto">
                    {{ $journals->total() }} {{ Str::plural('journal', $journals->total()) }} found
                </span>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ISSN</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Impact
                            Factor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($journals as $journal)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900">{{ $journal->title }}</div>
                                <div class="text-xs text-gray-500">{{ $journal->slug }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $journal->issn ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">{{ $journal->impact_factor ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $journal->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $journal->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="{{ route('admin.journals.authors.index', $journal) }}"
                                    class="text-purple-600 hover:text-purple-900 font-semibold mr-3">Paper Authors ({{ $journal->articles()->count() }})</a>
                                <a href="{{ route('admin.journals.editorial.index', $journal) }}"
                                    class="text-emerald-600 hover:text-emerald-900 font-semibold mr-3">Editorial Team ({{ $journal->editorialBoard()->count() }})</a>
                                <a href="{{ route('admin.journals.volumes.index', $journal) }}"
                                    class="text-blue-600 hover:text-blue-900 font-semibold mr-3">Volumes & Issues ({{ $journal->volumes()->count() }})</a>
                                <a href="{{ route('admin.journals.edit', $journal) }}"
                                    class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                <form action="{{ route('admin.journals.toggle-status', $journal) }}" method="POST"
                                    class="inline-flex items-center align-middle">
                                    @csrf
                                    <button type="submit"
                                        title="{{ $journal->is_active ? 'Click to mark Inactive' : 'Click to mark Active' }}"
                                        class="inline-flex items-center gap-2 focus:outline-none group">
                                        <span class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $journal->is_active ? 'bg-green-500' : 'bg-gray-300' }}">
                                            <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $journal->is_active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                        </span>
                                        <span class="text-xs font-semibold {{ $journal->is_active ? 'text-green-700 group-hover:text-green-900' : 'text-gray-500 group-hover:text-gray-700' }}">
                                            {{ $journal->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                                No journals found{{ request()->filled('search') || request()->filled('status') ? ' matching your filter' : '' }}.
                                @if(request()->filled('search') || request()->filled('status'))
                                    <a href="{{ route('admin.journals.index') }}" class="text-blue-600 hover:underline font-medium ml-1">Clear filter</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-200">
            {{ $journals->links() }}
        </div>
    </div>
@endsection