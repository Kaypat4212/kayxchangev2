<style>
    .kx-ripple-host { overflow: hidden; -webkit-tap-highlight-color: transparent; }
    .kx-ripple { position: absolute; z-index: 5; display: block; border-radius: 50%; pointer-events: none; background: currentColor; opacity: .2; transform: scale(0); animation: kx-button-ripple .58s ease-out forwards; }
    .kx-ripple-host.kx-pressed { filter: brightness(.88); }
    @keyframes kx-button-ripple { to { transform: scale(1); opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .kx-ripple { display:none!important; animation:none!important; } .kx-ripple-host.kx-pressed { filter:none; } }
</style>
<script src="{{ asset('js/kx-sounds.js') }}?v=20261130-sound-effects-1" defer></script>
<script src="{{ asset('js/kx-interactions.js') }}?v=20261213-ripple-1" defer></script>
