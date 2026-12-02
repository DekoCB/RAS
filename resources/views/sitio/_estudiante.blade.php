{{-- Ilustración del estudiante R.A.S (vector). Coordenadas de la escena 1440x810.
     Parámetros: $viewBox (por defecto la escena completa), $clase. --}}
@php($vb = $viewBox ?? '0 0 1440 810')
<svg class="{{ $clase ?? '' }}" viewBox="{{ $vb }}" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Estudiante del colegio R.A.S saludando y sosteniendo una laptop" preserveAspectRatio="xMidYMax slice">
    <defs>
        <linearGradient id="est-blazer" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#22318f"/><stop offset="1" stop-color="#0d1546"/>
        </linearGradient>
        <linearGradient id="est-blazer2" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#1b2878"/><stop offset="1" stop-color="#0f1850"/>
        </linearGradient>
        <linearGradient id="est-skin" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#f6cba6"/><stop offset="1" stop-color="#e3a77c"/>
        </linearGradient>
        <linearGradient id="est-hair" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#3a241b"/><stop offset="1" stop-color="#1d110c"/>
        </linearGradient>
        <linearGradient id="est-tie" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#ff4b37"/><stop offset="1" stop-color="#b5271a"/>
        </linearGradient>
        <radialGradient id="est-glow" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#4d63ff" stop-opacity=".45"/><stop offset="1" stop-color="#4d63ff" stop-opacity="0"/>
        </radialGradient>
        <clipPath id="est-clip"><rect x="0" y="0" width="1440" height="810"/></clipPath>
    </defs>

    <g clip-path="url(#est-clip)">
        <!-- resplandor -->
        <ellipse cx="700" cy="430" rx="420" ry="420" fill="url(#est-glow)"/>

        <!-- mochila (asoma tras los hombros) -->
        <rect x="528" y="330" width="344" height="330" rx="64" fill="#162066"/>
        <rect x="556" y="318" width="288" height="60" rx="30" fill="#1d2a7a"/>

        <!-- brazo izquierdo del estudiante (derecha en pantalla): sostiene la laptop -->
        <path d="M838 352 C912 372 958 470 962 604 L886 620 C876 520 852 448 812 410 Z" fill="url(#est-blazer2)"/>
        <path d="M898 614 L1000 598" stroke="#16226d" stroke-width="70" stroke-linecap="round"/>
        <path d="M978 603 L1004 598" stroke="#ffffff" stroke-width="74" stroke-linecap="round" opacity=".96"/>
        <ellipse cx="1052" cy="586" rx="46" ry="30" fill="url(#est-skin)" transform="rotate(-12 1052 586)"/>
        <path d="M1020 560 C1040 540 1075 548 1092 566" stroke="#e3a77c" stroke-width="14" stroke-linecap="round" fill="none"/>

        <!-- torso -->
        <path d="M468 810 C476 560 478 410 540 360 Q584 330 646 322 L754 322 Q816 330 860 360 C922 410 924 560 932 810 Z" fill="url(#est-blazer)"/>
        <!-- cuello -->
        <rect x="664" y="262" width="72" height="72" rx="14" fill="#d99a70"/>
        <!-- camisa -->
        <path d="M638 322 L700 450 L762 322 Z" fill="#ffffff"/>
        <!-- solapas -->
        <path d="M636 322 L700 478 L608 560 L586 380 Z" fill="#0e1750"/>
        <path d="M764 322 L700 478 L792 560 L814 380 Z" fill="#0e1750"/>
        <!-- cuello camisa -->
        <path d="M646 318 L700 372 L662 398 Z" fill="#f3f5fb"/>
        <path d="M754 318 L700 372 L738 398 Z" fill="#e6e9f4"/>
        <!-- corbata -->
        <path d="M684 360 L716 360 L722 382 L678 382 Z" fill="url(#est-tie)"/>
        <path d="M680 382 L720 382 L734 560 L700 592 L666 560 Z" fill="url(#est-tie)"/>
        <!-- correas de la mochila -->
        <path d="M588 334 C560 430 556 520 560 664" stroke="#2c3270" stroke-width="26" stroke-linecap="round" fill="none"/>
        <path d="M812 334 C840 430 844 520 840 664" stroke="#2c3270" stroke-width="26" stroke-linecap="round" fill="none"/>
        <path d="M584 340 C557 432 553 522 557 660" stroke="#e83222" stroke-width="3" stroke-linecap="round" fill="none"/>
        <path d="M816 340 C843 432 847 522 843 660" stroke="#e83222" stroke-width="3" stroke-linecap="round" fill="none"/>
        <!-- escudo en el pecho -->
        <g transform="translate(600 560)">
            <path d="M0 0 H52 V34 C52 56 26 68 26 68 C26 68 0 56 0 34 Z" fill="#fff"/>
            <path d="M4 4 H48 V33 C48 52 26 63 26 63 C26 63 4 52 4 33 Z" fill="#0f1742"/>
            <path d="M4 4 H26 V32 H4 Z" fill="#e83222"/>
            <path d="M26 32 H48 V33 C48 52 26 63 26 63 Z" fill="#e83222"/>
        </g>

        <!-- brazo derecho del estudiante (izquierda en pantalla): saludando -->
        <path d="M562 358 C500 380 472 474 464 590 L534 608 C538 516 556 456 590 414 Z" fill="url(#est-blazer2)"/>
        <path d="M498 598 L456 432" stroke="#16226d" stroke-width="68" stroke-linecap="round"/>
        <path d="M463 452 L456 424" stroke="#ffffff" stroke-width="72" stroke-linecap="round" opacity=".96"/>
        <ellipse cx="446" cy="384" rx="40" ry="46" fill="url(#est-skin)"/>
        <g stroke="#eab48a" stroke-width="18" stroke-linecap="round" fill="none">
            <path d="M420 352 L412 300"/>
            <path d="M438 344 L436 286"/>
            <path d="M458 344 L464 290"/>
            <path d="M476 354 L492 308"/>
            <path d="M412 396 L380 366"/>
        </g>

        <!-- cabeza -->
        <ellipse cx="628" cy="214" rx="13" ry="22" fill="#e9b088"/>
        <ellipse cx="772" cy="214" rx="13" ry="22" fill="#e9b088"/>
        <ellipse cx="700" cy="206" rx="72" ry="86" fill="url(#est-skin)"/>
        <!-- cabello -->
        <path d="M622 204 C612 118 664 86 710 88 C766 88 792 124 780 204 C766 160 734 138 702 140 C666 140 636 160 622 204 Z" fill="url(#est-hair)"/>
        <path d="M640 156 C662 112 730 100 770 142 C746 128 700 126 668 148 Z" fill="#4a2f23"/>
        <!-- rostro -->
        <path d="M646 188 Q672 176 694 186" stroke="#2a1a14" stroke-width="6" stroke-linecap="round" fill="none"/>
        <path d="M708 186 Q730 176 754 188" stroke="#2a1a14" stroke-width="6" stroke-linecap="round" fill="none"/>
        <ellipse cx="672" cy="210" rx="8" ry="10" fill="#1b1b2b"/>
        <ellipse cx="730" cy="210" rx="8" ry="10" fill="#1b1b2b"/>
        <circle cx="675" cy="206" r="3" fill="#fff"/>
        <circle cx="733" cy="206" r="3" fill="#fff"/>
        <path d="M698 214 Q694 236 704 240" stroke="#c98a62" stroke-width="4" stroke-linecap="round" fill="none"/>
        <path d="M672 252 Q701 278 730 252 Q701 262 672 252 Z" fill="#fff" stroke="#8a3b2b" stroke-width="4" stroke-linejoin="round"/>
        <circle cx="654" cy="240" r="13" fill="#ef7f6a" opacity=".32"/>
        <circle cx="748" cy="240" r="13" fill="#ef7f6a" opacity=".32"/>
    </g>
</svg>
