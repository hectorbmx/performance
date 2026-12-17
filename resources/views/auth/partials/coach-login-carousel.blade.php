@php
    $messages = [
        ['Planifica los entrenamientos', 'Crea rutinas personalizadas y asígnalas a tus atletas.'],
        ['Acompaña a tus atletas', 'Organiza a tus clientes y consulta su progreso en un solo lugar.'],
        ['Mantén tus cobros al día', 'Gestiona planes, revisa vencimientos y registra los pagos de tus clientes.'],
    ];
@endphp

<section data-coach-carousel aria-label="Herramientas para entrenadores" class="w-full max-w-2xl px-8 text-center text-white">
    <div class="coach-login-slides" aria-live="off">
        @foreach ($messages as [$title, $description])
            <div data-coach-slide @if($loop->first) data-active @endif class="coach-login-slide"
                 aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                <h2 class="mb-5 text-4xl xl:text-5xl font-bold tracking-tight drop-shadow-sm">{{ $title }}</h2>
                <p class="mx-auto max-w-md text-lg xl:text-xl text-gray-100 drop-shadow-sm">{{ $description }}</p>
            </div>
        @endforeach
    </div>

    <div data-coach-carousel-controls hidden class="mt-6">
        <div class="flex items-center justify-center gap-1">
            @foreach ($messages as [$title, $description])
                <button type="button" data-coach-dot aria-label="{{ $title }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="coach-login-dot flex h-11 w-11 items-center justify-center rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-200">
                    <span aria-hidden="true"></span>
                </button>
            @endforeach
            <button type="button" data-coach-rotation
                    class="ml-2 min-h-[44px] rounded-full px-3 text-sm text-gray-100 hover:bg-white/15 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-200">
                Pausar
            </button>
        </div>
    </div>
</section>

<script>
    (() => {
        const carousel = document.querySelector('[data-coach-carousel]');
        const slides = Array.from(carousel.querySelectorAll('[data-coach-slide]'));
        const dots = Array.from(carousel.querySelectorAll('[data-coach-dot]'));
        const rotation = carousel.querySelector('[data-coach-rotation]');
        const desktop = window.matchMedia('(min-width: 1024px)');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let index = 0;
        let timer;
        let running = !reducedMotion.matches;

        function show(next) {
            slides[index].removeAttribute('data-active');
            slides[index].setAttribute('aria-hidden', 'true');
            dots[index].setAttribute('aria-pressed', 'false');
            index = next;
            slides[index].setAttribute('data-active', '');
            slides[index].setAttribute('aria-hidden', 'false');
            dots[index].setAttribute('aria-pressed', 'true');
        }

        function schedule() {
            clearTimeout(timer);
            rotation.textContent = running ? 'Pausar' : 'Reproducir';
            rotation.setAttribute('aria-label', running ? 'Pausar carrusel' : 'Reproducir carrusel');
            if (!running || !desktop.matches || document.hidden) return;

            timer = setTimeout(() => {
                show((index + 1) % slides.length);
                schedule();
            }, 4800);
        }

        dots.forEach((dot, next) => dot.addEventListener('click', () => {
            running = false;
            show(next);
            schedule();
        }));
        rotation.addEventListener('click', () => {
            running = !running;
            schedule();
        });
        reducedMotion.addEventListener('change', (event) => {
            if (event.matches) running = false;
            schedule();
        });
        desktop.addEventListener('change', schedule);
        document.addEventListener('visibilitychange', schedule);
        carousel.querySelector('[data-coach-carousel-controls]').hidden = false;
        schedule();
    })();
</script>
