@extends('layouts.app')
@section('page-title', 'Manage Changelog - ')

@section('cms-main-content')
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Changelog</h4>
            <a href="{{ route('changelog.create') }}" class="btn btn-primary">
                <span class="fas fa-plus me-1"></span>Add Entry
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <x-falcon.card title="Changelog Entries" bodyClass="p-0">
            <x-falcon.table>
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Version</th>
                        <th>Type</th>
                        <th>Title</th>
                        <th>Release Date</th>
                        <th>Published</th>
                        <th>Order</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                            @forelse($changelogs as $log)
                                <tr>
                                    <td class="ps-3"><strong>{{ $log->version }}</strong></td>
                                    <td><span class="badge bg-{{ $log->type_badge_color }}">{{ ucfirst($log->type) }}</span>
                                    </td>
                                    <td>{{ Str::limit($log->title, 50) }}</td>
                                    <td>{{ $log->release_date->format('M d, Y') }}</td>
                                    <td>
                                        <span class="badge {{ $log->is_published ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $log->is_published ? 'Published' : 'Draft' }}
                                        </span>
                                    </td>
                                    <td>{{ $log->order }}</td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('changelog.edit', $log->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <span class="fas fa-edit"></span>
                                        </a>
                                        <form action="{{ route('changelog.destroy', $log->id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('Are you sure?')">
                                                <span class="fas fa-trash"></span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        No changelog entries. <a href="{{ route('changelog.create') }}">Create one</a>
                                    </td>
                                </tr>
                            @endforelse
                </tbody>
            </x-falcon.table>
            @if ($changelogs->hasPages())
                <x-slot name="footer">
                    <x-falcon.pagination>
                        {{ $changelogs->links() }}
                    </x-falcon.pagination>
                </x-slot>
            @endif
        </x-falcon.card>
    </div>
@endsection
