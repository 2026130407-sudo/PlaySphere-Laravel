{{-- Light or dark, for both sides of the website: public/js/theme.js --}}
<button {{ $attributes->merge(['class' => 'round-button', 'type' => 'button']) }} data-theme-toggle aria-label="Switch between light and dark mode" title="Switch between light and dark mode">
    <i class="bi bi-sun only-dark" aria-hidden="true"></i><i class="bi bi-moon only-light" aria-hidden="true"></i>
</button>
