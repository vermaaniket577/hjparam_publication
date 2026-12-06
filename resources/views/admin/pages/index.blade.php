@extends('layouts.admin')
@section('title', 'Manage Pages')
@section('breadcrumb', 'Manage Pages')

@section('content')
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Content Pages</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">Manage pages appearing in the main menu.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.account-deletions.index') }}"
                class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold py-2 px-4 rounded shadow-sm text-sm">
                Account Deletion Requests
            </a>
            <a href="{{ route('admin.pages.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded shadow text-sm">
                + Add New Page
            </a>
        </div>
    </div>

    @if(isset($legalPages) && $legalPages->isNotEmpty())
        <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach(['privacy' => ['url' => route('privacy'), 'path' => '/privacy'], 'terms' => ['url' => route('terms'), 'path' => '/terms'], 'delete-account' => ['url' => route('delete-account'), 'path' => '/delete-account']] as $slug => $meta)
                @if(isset($legalPages[$slug]))
                    @php $lp = $legalPages[$slug]; @endphp
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $lp->title }}</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $lp->active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $lp->active ? 'Active' : 'Hidden' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 font-mono mt-0.5">{{ $meta['path'] }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold">
                            <a href="{{ $meta['url'] }}" target="_blank" class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">View</a>
                            <a href="{{ route('admin.pages.edit', $lp->id) }}" class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">Edit</a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Slug</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($pages as $page)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span
                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 uppercase">
                                {{ $page->category }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                            {{ $page->title }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $page->slug }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $page->sort_order }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span
                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $page->active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $page->active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('admin.pages.edit', $page->id) }}"
                                class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                            <form action="{{ route('admin.pages.destroy', $page->id) }}" method="POST" class="inline-block"
                                onsubmit="return confirm('Delete this page?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $pages->appends(['category' => request('category')])->links() }}
        </div>
    </div>
@endsection