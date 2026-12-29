@if ($game->trashed())<span class="badge text-bg-dark">Deleted</span>@else<x-status :status="$game->status" />@endif
