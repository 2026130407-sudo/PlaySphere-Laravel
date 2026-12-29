@extends('admin.layouts.app')
@section('title', 'Uploads and versions')

@section('content')
@include('admin.games.tabs')
<p class="text-secondary">Every ZIP file that was uploaded, also refused ones. To upload a file, add a new game or open an uploaded game.</p>
<form class="card card-body mb-3" method="GET" action="{{ route('admin.games.uploads') }}">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <x-select filter name="status" label="Result" empty="All results" :options="collect(App\Enums\VersionStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" :value="$status?->value" />
        <button class="btn btn-primary" type="submit">Filter</button>
    </div>
</form>
@if ($versions->isEmpty())
    <div class="card card-body text-center py-5"><p class="mb-0">{{ $status ? 'No upload has this result.' : 'No ZIP file has been uploaded yet.' }}</p></div>
@else
    <div class="card overflow-hidden mb-3">
        <table class="table table-stack align-middle mb-0">
            <thead><tr><th scope="col">Game</th><th scope="col">Version</th><th scope="col">Result</th><th scope="col">ZIP file</th><th scope="col">Uploaded</th></tr></thead>
            <tbody>
                @foreach ($versions as $version)
                    <tr>
                        <td class="text-break"><a class="fw-semibold" href="{{ route('admin.games.show', $version->parent) }}#versions">{{ $version->parent->title }}</a></td>
                        <td data-label="Version">{{ $version->number }}{{ $version->id === $version->parent->active_version_id ? ' (active)' : '' }}</td>
                        <td data-label="Result"><div><x-status :status="$version->status" />@if ($version->problems)<div class="small text-break mt-1">{{ $version->problems[0] }}</div>@endif</div></td>
                        <td data-label="ZIP file"><div class="text-break">{{ $version->file_name }}<div class="small text-secondary">{{ Number::fileSize($version->zip_bytes) }}@if ($version->file_count), {{ $version->file_count }} {{ Str::plural('file', $version->file_count) }}@endif</div></div></td>
                        <td data-label="Uploaded"><div><x-date :value="$version->created_at" /><div class="small text-secondary">{{ $version->uploader?->name ?? 'Unknown' }}</div></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $versions->links() }}
@endif
@endsection
