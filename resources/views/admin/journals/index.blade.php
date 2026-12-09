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
                    @foreach($journals as $journal)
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
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-200">
            {{ $journals->links() }}
        </div>
    </div>
@endsection