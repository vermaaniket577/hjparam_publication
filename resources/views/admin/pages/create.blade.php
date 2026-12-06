@extends('layouts.admin')
@section('title', 'Create Page')
@section('breadcrumb', 'Add Pages')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Create New Static Page</h3>

            <form action="{{ route('admin.pages.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Page Title</label>
                        <input type="text" name="title"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category (Menu
                            Section)</label>
                        <select name="category"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            required>
                            <option value="policies">Journal Policies</option>
                            <option value="info">Information</option>
                            <option value="author">Author Services</option>
                            <option value="initiatives">Initiatives</option>
                            <option value="about">About</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Slug (URL)</label>
                        <input type="text" name="slug"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Optional - auto-generated from title">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sort Order</label>
                        <input type="number" name="sort_order"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            value="0">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description /
                        Status</label>
                    <div class="flex items-center space-x-2">
                        <input type="checkbox" name="active" value="1"
                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" checked>
                        <span class="text-sm text-gray-600">Active (Visible in Menu)</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meta Title (SEO)</label>
                        <input type="text" name="meta_title"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            value="{{ old('meta_title') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meta Description (SEO)</label>
                        <input type="text" name="meta_description"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            value="{{ old('meta_description') }}">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Page Content</label>
                    <textarea name="content" rows="10"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 font-mono text-sm"></textarea>
                    <p class="text-xs text-gray-500 mt-1">HTML is allowed.</p>
                </div>

                <div class="flex justify-end">
                    <a href="{{ route('admin.pages.index') }}"
                        class="px-4 py-2 border border-gray-300 rounded text-gray-700 mr-2 hover:bg-gray-50">Cancel</a>
                    <button type="submit"
                        class="px-6 py-2 bg-blue-600 text-white font-bold rounded hover:bg-blue-700 shadow btn-loading-trigger">Create
                        Page</button>
                </div>
            </form>
        </div>
    </div>
@endsection