{{-- Page-transition loader: the VU SR turtle, replacing NProgress's corner spinner.

     Lives here rather than in a Vue component because it has to sit outside the Inertia root to
     survive page swaps, and because it must reach every surface (admin, public, auth, errors)
     without each layout remembering to mount it. Visibility is driven entirely by the
     `nprogress-busy` class Inertia's progress component puts on <html> — see
     resources/css/components/turtle-loader.css. --}}
{{-- Inline fallback: if turtle-loader.css hasn't loaded yet (slow network, cache miss), this
     keeps the turtle pinned, correctly sized, and hidden instead of flashing as an unstyled,
     unsized black shape in the document flow. `html.nprogress-busy .turtle-loader` in the
     external stylesheet has higher specificity and still governs show/hide once it loads. --}}
<style>
    .turtle-loader {
        position: fixed;
        top: 11px;
        right: 13px;
        z-index: 1031;
        pointer-events: none;
        visibility: hidden;
        opacity: 0;
    }
</style>
<div class="turtle-loader" aria-hidden="true">
    {{-- width/height attributes give the SVG its intrinsic size before any CSS applies —
         without them a browser defaults an unsized SVG to 300x150. --}}
    <svg class="turtle-loader__svg" viewBox="0 0 64 37" width="40" height="23.1" focusable="false">
        {{-- Leg and foot are drawn around their own joints at (0,0), so CSS can swing them there. The leg
             runs 6 units above the hip to stay buried under the shell through the whole step. Ids are safe:
             this markup renders once per page. --}}
        <defs>
            <path id="turtle-loader-leg"
                d="M-4 -6 L4 -6 C4.2 -2 3.8 1.6 3.1 4.8 C1.6 5.8 -1.6 5.8 -2.9 4.8 C-3.7 1.6 -4.2 -2 -4 -6 Z" />
            <g id="turtle-loader-foot">
                <path d="M-2.9 -1.2 C-3.9 .2 -5 1 -5 1.8 C-5 2.4 -4.6 2.6 -4 2.6 L2.4 2.6 C3.2 2.6 3.4 1.8 3.2 .4 C3 -.6 2.6 -1.2 2.2 -1.4 Z" />
                <path class="turtle-loader__stripe" d="M-1.4 -2.2 C-1.5 -1.2 -1.9 -.4 -2.6 .4" />
                <path class="turtle-loader__claws" d="M-4.5 2.4 L-4.2 1.6 M-2.7 2.4 L-2.4 1.5" />
            </g>
        </defs>

        <ellipse class="turtle-loader__shadow" cx="36" cy="34.9" rx="20" ry="1.4" />

        <g transform="translate(29.6 27.1) scale(0.92)">
            <g class="turtle-loader__leg turtle-loader__leg--far-front">
                <use href="#turtle-loader-leg" />
                <g transform="translate(0 4.4)">
                    <use class="turtle-loader__foot" href="#turtle-loader-foot" />
                </g>
            </g>
        </g>
        <g transform="translate(43 27.1) scale(0.92)">
            <g class="turtle-loader__leg turtle-loader__leg--far-hind">
                <use href="#turtle-loader-leg" />
                <g transform="translate(0 4.4)">
                    <use class="turtle-loader__foot" href="#turtle-loader-foot" />
                </g>
            </g>
        </g>
        {{-- The far legs stay behind the belly, the near ones come out in front of it. --}}
        <g class="turtle-loader__body">
            <path class="turtle-loader__tail" d="M50 25 C53.6 25.4 57 26.6 59.6 28.9 C56 29.7 53 29.4 50 28.8 Z" />
            <path class="turtle-loader__plastron" d="M21 25.6 C21.4 29.1 27 30.5 36 30.5 C45 30.5 50 29.1 50.4 25.6 Z" />
            <ellipse class="turtle-loader__blotch" cx="29" cy="28.95" rx="1.9" ry=".6" /><ellipse class="turtle-loader__blotch" cx="36" cy="29.35" rx="1.9" ry=".6" /><ellipse class="turtle-loader__blotch" cx="43" cy="28.95" rx="1.9" ry=".6" />
        </g>
        <g transform="translate(24.8 27.5)">
            <g class="turtle-loader__leg turtle-loader__leg--front">
                <use href="#turtle-loader-leg" />
                <g transform="translate(0 4.4)">
                    <use class="turtle-loader__foot" href="#turtle-loader-foot" />
                </g>
            </g>
        </g>
        <g transform="translate(48 27.5)">
            <g class="turtle-loader__leg turtle-loader__leg--hind">
                <use href="#turtle-loader-leg" />
                <g transform="translate(0 4.4)">
                    <use class="turtle-loader__foot" href="#turtle-loader-foot" />
                </g>
            </g>
        </g>

        <g class="turtle-loader__body">
            <g class="turtle-loader__head">
                <g transform="rotate(12 22 23.5)">
                    <path d="M24 18.6 C20.5 19 18 18 16.2 16 C14.2 13.6 11.3 12.6 8.5 13 C4.6 13.5 1.9 16.6 1.9 20.2 C1.9 23.9 4.7 26.2 8.6 26.5 C11.2 26.7 13.4 26.2 15.4 26 C18.4 25.8 21 27.2 24 28.4 Z" />
                    <path class="turtle-loader__stripe" d="M10.4 23.2 C13 22.9 16 23.6 20 24.4 M11.6 15.7 C14 16.1 16.4 17.6 19.6 19" />
                    <path class="turtle-loader__ear" d="M10.7 18.7 C12.6 17.4 15.8 18.3 18.4 20.4 C15.6 21.6 12.2 21.3 10.7 20.1 C10.2 19.6 10.2 19.1 10.7 18.7 Z" />
                    <path class="turtle-loader__mouth" d="M3.7 22.8 C4.9 24.2 6.9 24.3 8.3 23.1" />
                    <circle class="turtle-loader__eye" cx="7.4" cy="19.2" r="2.3" />
                    <circle class="turtle-loader__glint" cx="6.6" cy="18.3" r=".85" />
                    <g class="turtle-loader__eyelid">
                        <circle cx="7.4" cy="19.2" r="2.5" />
                        <path class="turtle-loader__mouth" d="M5.5 19.9 C6.6 21 8.2 21 9.3 19.9" />
                    </g>
                    {{-- Winter hat, shown only in season (html[data-season-loader]). --}}
                    <g class="turtle-loader__hat">
                        <path class="turtle-loader__hat-cap" d="M4.3 13.8 C4.6 8.6 8 5.3 12.2 5.5 C15.4 5.6 17.6 6.8 19 9 C17 9.8 16 11.6 15.8 14.6 C11.6 12.2 7.6 12.2 4.3 13.8 Z" />
                        <path class="turtle-loader__hat-shade" d="M19 9 C17 9.8 16 11.6 15.8 14.6 L12.8 13.2 C12.8 10.4 14.8 8.4 19 9 Z" />
                        <path class="turtle-loader__stripe" d="M7.2 10.6 C7.8 9.2 8.8 8.2 10.2 7.7" />
                        <path class="turtle-loader__hat-brim" d="M4 15 C7.4 12.9 11.9 12.9 15.6 15.2" />
                        <path class="turtle-loader__hat-rib" d="M6.6 13.4 L6.8 14.5 M9.7 12.9 L9.7 14 M12.8 13.4 L12.6 14.5" />
                        <circle class="turtle-loader__hat-pompom" cx="19.2" cy="8.8" r="2" />
                    </g>
                </g>
            </g>

            <path class="turtle-loader__shell" d="M16 25 C16.6 14.6 24.6 7.4 36 7.4 C47.4 7.4 55.6 14.4 57.4 24.6 C57.7 26 56.8 26.7 55.6 26.9 C43 28.7 30 28.7 17.4 27.1 C16.2 26.9 15.9 26.1 16 25 Z" />
            <path class="turtle-loader__shell-light" d="M20.8 15.4 C24.4 10.6 29.6 8 36 8 C42.6 8 48 10.6 52 15.2 L48 14.4 L42 15.6 L36 14.4 L30 15.6 L24.2 14.4 Z" />
            <path class="turtle-loader__rim" d="M16.4 22.2 C27 24.9 46 24.9 56.8 22 C57 22.8 57.2 23.7 57.4 24.6 C57.7 26 56.8 26.7 55.6 26.9 C43 28.7 30 28.7 17.4 27.1 C16.2 26.9 15.9 26.1 16 25 C16 24 16.2 23.1 16.4 22.2 Z" />
            <path class="turtle-loader__pattern" d="M25.4 17.4 C24.7 19 24.4 20.5 24.5 21.8 M36 17.2 L36 22.2 M46.8 17.3 C47.5 19 47.8 20.4 47.7 21.6 M22 25.4 L22 26 M29 26.1 L29 26.7 M36 26.3 L36 26.9 M43 26.1 L43 26.7 M50 25.3 L50.1 25.9" />
            <path class="turtle-loader__seam" d="M20.8 15.7 L24.2 14.4 L30 15.6 L36 14.4 L42 15.6 L48 14.4 L51.8 15.7 M30 15.6 L29.1 24 M42 15.6 L43 24 M36 14.4 L36 8.6" />
        </g>
    </svg>
</div>
