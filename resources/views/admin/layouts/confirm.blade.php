{{-- One confirmation window for every delete button, filled in by resources/js/confirm.js --}}
<div class="modal fade" id="confirm" tabindex="-1" aria-labelledby="confirm-title" aria-describedby="confirm-text" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title h5" id="confirm-title"></h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-break" id="confirm-text"></div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" type="submit">Confirm</button>
            </div>
        </form>
    </div>
</div>
