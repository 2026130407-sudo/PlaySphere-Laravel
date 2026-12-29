{{-- Choosing a ZIP file, with drag and drop and the progress of the upload (resources/js/games.js) --}}
<div class="game-drop @error('package') is-invalid @enderror" data-drop>
    <label class="form-label fw-semibold" for="package">ZIP file of the game</label>
    <input class="form-control @error('package') is-invalid @enderror" id="package" name="package" type="file" accept=".zip,application/zip" data-max="{{ App\Services\Games\PackageCheck::maxBytes() }}" aria-describedby="package-help package-error" @error('package') aria-invalid="true" @enderror>
    <div class="form-text" id="package-help">Choose a file or drop it here. Format: .zip, at most {{ Number::fileSize(App\Services\Games\PackageCheck::maxBytes()) }}, {{ Number::fileSize(config('games.package.max_unpacked_bytes')) }} unpacked and {{ number_format(config('games.package.max_files')) }} files. The game must start with <code>index.html</code> at the top of the ZIP file or in the one folder that contains everything.</div>
    <div class="fw-semibold mt-2" data-chosen hidden></div>
</div>
<div class="text-danger small mt-1" id="package-error" data-error-for="package" role="alert">@error('package'){{ $message }}@enderror</div>
<div class="mt-3" data-progress hidden>
    <div class="progress" role="progressbar" aria-label="Upload" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="progress-bar" style="width: 0"></div></div>
    <p class="mb-0 mt-1" data-state role="status"></p>
</div>
