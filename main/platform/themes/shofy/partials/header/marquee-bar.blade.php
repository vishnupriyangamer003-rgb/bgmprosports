<div class="bgm-marquee-bar" id="bgm-marquee-bar" role="region" aria-label="{{ __('Global delivery announcement') }}">
    <script>
        (function () {
            try {
                if (sessionStorage.getItem('bgm_marquee_dismissed') === '1') {
                    var el = document.getElementById('bgm-marquee-bar');
                    if (el) el.style.display = 'none';
                }
            } catch (e) {}
        })();
    </script>
    <div class="bgm-marquee-viewport">
        <div class="bgm-marquee-track">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="bgm-marquee-group" @if($copy === 1) aria-hidden="true" @endif>
                    <span class="bgm-marquee-text">
                        STORE EXPANDING DAILY <span class="bgm-marquee-pipe">|</span> MORE PRODUCTS ARRIVING SOON <span class="bgm-marquee-pipe">|</span> GLOBAL DELIVERIES INCLUDING
                    </span>
                    <span class="bgm-marquee-flags">
                        {{-- UK --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="UK" role="img">
                            <clipPath id="bgm-uk-{{ $copy }}"><rect width="60" height="30"/></clipPath>
                            <g clip-path="url(#bgm-uk-{{ $copy }})">
                                <rect width="60" height="30" fill="#012169"/>
                                <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/>
                                <path d="M0,0 L60,30 M60,0 L0,30" stroke="#C8102E" stroke-width="3"/>
                                <path d="M30,0 V30 M0,15 H60" stroke="#fff" stroke-width="10"/>
                                <path d="M30,0 V30 M0,15 H60" stroke="#C8102E" stroke-width="6"/>
                            </g>
                        </svg>
                        {{-- USA --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 74 40" width="22" height="14" aria-label="USA" role="img">
                            <rect width="74" height="40" fill="#B22234"/>
                            <path d="M0,4.6 H74 M0,10.8 H74 M0,16.9 H74 M0,23.1 H74 M0,29.2 H74 M0,35.4 H74" stroke="#fff" stroke-width="3.1"/>
                            <rect width="30" height="21.5" fill="#3C3B6E"/>
                            <g fill="#fff">
                                <circle cx="5" cy="4" r="1.1"/><circle cx="11" cy="4" r="1.1"/><circle cx="17" cy="4" r="1.1"/><circle cx="23" cy="4" r="1.1"/>
                                <circle cx="8" cy="8" r="1.1"/><circle cx="14" cy="8" r="1.1"/><circle cx="20" cy="8" r="1.1"/><circle cx="26" cy="8" r="1.1"/>
                                <circle cx="5" cy="12" r="1.1"/><circle cx="11" cy="12" r="1.1"/><circle cx="17" cy="12" r="1.1"/><circle cx="23" cy="12" r="1.1"/>
                                <circle cx="8" cy="16" r="1.1"/><circle cx="14" cy="16" r="1.1"/><circle cx="20" cy="16" r="1.1"/><circle cx="26" cy="16" r="1.1"/>
                            </g>
                        </svg>
                        {{-- Australia --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="Australia" role="img">
                            <rect width="60" height="30" fill="#00008B"/>
                            <rect width="30" height="15" fill="#012169"/>
                            <path d="M0,0 L30,15 M30,0 L0,15" stroke="#fff" stroke-width="3"/>
                            <path d="M0,0 L30,15 M30,0 L0,15" stroke="#C8102E" stroke-width="1.5"/>
                            <path d="M15,0 V15 M0,7.5 H30" stroke="#fff" stroke-width="5"/>
                            <path d="M15,0 V15 M0,7.5 H30" stroke="#C8102E" stroke-width="3"/>
                            <circle cx="15" cy="22.5" r="2.6" fill="#fff"/>
                            <circle cx="45" cy="7" r="1.5" fill="#fff"/>
                            <circle cx="38" cy="14" r="1.5" fill="#fff"/>
                            <circle cx="51" cy="13" r="1.5" fill="#fff"/>
                            <circle cx="45" cy="22" r="1.5" fill="#fff"/>
                            <circle cx="48" cy="17" r="1" fill="#fff"/>
                        </svg>
                        {{-- Canada --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="Canada" role="img">
                            <rect width="60" height="30" fill="#fff"/>
                            <rect width="15" height="30" fill="#FF0000"/>
                            <rect x="45" width="15" height="30" fill="#FF0000"/>
                            <path d="M30,5 L32.2,11 L36.5,10 L34.5,14.5 L38,16 L33.5,18.5 L34.5,21 L30.8,20.2 L30.8,25 H29.2 V20.2 L25.5,21 L26.5,18.5 L22,16 L25.5,14.5 L23.5,10 L27.8,11 Z" fill="#FF0000"/>
                        </svg>
                        {{-- New Zealand --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="New Zealand" role="img">
                            <rect width="60" height="30" fill="#00247D"/>
                            <path d="M0,0 L30,15 M30,0 L0,15" stroke="#fff" stroke-width="3"/>
                            <path d="M0,0 L30,15 M30,0 L0,15" stroke="#CC142B" stroke-width="1.5"/>
                            <path d="M15,0 V15 M0,7.5 H30" stroke="#fff" stroke-width="5"/>
                            <path d="M15,0 V15 M0,7.5 H30" stroke="#CC142B" stroke-width="3"/>
                            <circle cx="45" cy="6" r="1.8" fill="#CC142B" stroke="#fff" stroke-width="0.7"/>
                            <circle cx="39" cy="13" r="1.8" fill="#CC142B" stroke="#fff" stroke-width="0.7"/>
                            <circle cx="51" cy="12" r="1.8" fill="#CC142B" stroke="#fff" stroke-width="0.7"/>
                            <circle cx="45" cy="23" r="2.1" fill="#CC142B" stroke="#fff" stroke-width="0.7"/>
                        </svg>
                        {{-- UAE --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="UAE" role="img">
                            <rect width="60" height="10" fill="#00732F"/>
                            <rect y="10" width="60" height="10" fill="#fff"/>
                            <rect y="20" width="60" height="10" fill="#000"/>
                            <rect width="15" height="30" fill="#FF0000"/>
                        </svg>
                        {{-- EU --}}
                        <svg class="bgm-marquee-flag" viewBox="0 0 60 30" width="22" height="14" aria-label="EU" role="img">
                            <rect width="60" height="30" fill="#003399"/>
                            <g fill="#FFCC00">
                                <circle cx="30" cy="6" r="1.2"/><circle cx="34.5" cy="7.2" r="1.2"/><circle cx="37.8" cy="10.5" r="1.2"/>
                                <circle cx="39" cy="15" r="1.2"/><circle cx="37.8" cy="19.5" r="1.2"/><circle cx="34.5" cy="22.8" r="1.2"/>
                                <circle cx="30" cy="24" r="1.2"/><circle cx="25.5" cy="22.8" r="1.2"/><circle cx="22.2" cy="19.5" r="1.2"/>
                                <circle cx="21" cy="15" r="1.2"/><circle cx="22.2" cy="10.5" r="1.2"/><circle cx="25.5" cy="7.2" r="1.2"/>
                            </g>
                        </svg>
                    </span>
                    <span class="bgm-marquee-sep">—</span>
                </div>
            @endfor
        </div>
    </div>
    <button
        type="button"
        class="bgm-marquee-close"
        aria-label="{{ __('Close announcement') }}"
        onclick="(function(b){var p=b.closest('.bgm-marquee-bar');if(p)p.style.display='none';try{sessionStorage.setItem('bgm_marquee_dismissed','1');}catch(e){}})(this)"
    >&times;</button>
</div>
