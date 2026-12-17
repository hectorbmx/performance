<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Athlete Core Coach</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .coach-login-slides {
            display: grid;
            align-items: center;
        }

        .coach-login-slide {
            grid-area: 1 / 1;
            opacity: 0;
            visibility: hidden;
            transform: translateY(12px);
            transition: opacity 420ms ease, transform 420ms ease,
                visibility 0s linear 420ms;
        }

        .coach-login-slide[data-active] {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
            transition-delay: 0s;
        }

        .coach-login-dot span {
            display: block;
            width: 0.5rem;
            height: 0.5rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.68);
            transition: width 260ms ease, background-color 260ms ease;
        }

        .coach-login-dot[aria-pressed="true"] span {
            width: 1.5rem;
            background: #bfdbfe;
        }

        @media (prefers-reduced-motion: reduce) {
            .coach-login-slide, .coach-login-dot span {
                transform: none;
                transition: none;
            }
        }

        /* Keep the complete login flow visible on short laptop screens. */
        @media (max-height: 850px) and (min-width: 1024px) {
            .login-panel {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }

            .login-brand {
                margin-bottom: 1rem;
            }

            .login-logo {
                width: 6rem;
                height: 6rem;
                margin-bottom: 0.75rem;
            }

            .login-title {
                font-size: 1.875rem;
                line-height: 2.25rem;
            }

            .login-card {
                padding: 1.25rem;
            }

            .login-field {
                margin-bottom: 1rem;
            }

            .login-input {
                padding-top: 0.625rem;
                padding-bottom: 0.625rem;
                font-size: 0.875rem;
            }

            .login-options {
                margin-bottom: 1.25rem;
            }

            .login-submit {
                padding-top: 0.75rem;
                padding-bottom: 0.75rem;
            }

            .login-footer {
                margin-top: 1rem;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-gray-900 lg:overflow-hidden">
    <!-- Main Container - Split Screen -->
    <div class="min-h-screen flex">
        
        <!-- Left Side - Image Section -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden">
            <!-- Background Image with Overlay -->
            <img src="https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=1920&q=80" 
                 alt=""
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-gray-900/60 via-gray-900/40 to-gray-900/80"></div>
            
            <div class="absolute inset-0 flex items-center justify-center">
                @include('auth.partials.coach-login-carousel')
            </div>
        </div>

        <!-- Right Side - Login Form Section -->
        <div class="login-panel w-full lg:w-1/2 lg:h-screen flex items-center justify-center px-6 py-12 bg-gradient-to-br from-gray-900 via-[#1a2332] to-gray-900 relative">
            
            <!-- Decorative Elements -->
            <div class="absolute top-20 right-1/2 transform translate-x-1/2 w-80 h-80 bg-blue-500/5 rounded-full blur-3xl"></div>
            <div class="absolute top-40 right-1/2 transform translate-x-1/2 w-60 h-60 bg-blue-400/5 rounded-full blur-3xl"></div>

            <div class="w-full max-w-md relative z-10">
                
                <!-- Logo and Title Section -->
                <div class="login-brand text-center mb-10">
                    <div class="mb-6">
                        <!-- Icon/Logo -->
                        <!-- w-20 = 80px -->
<!-- w-24 = 96px -->
<!-- Prueba con w-24 que es el siguiente tamaño disponible -->
<div class="login-logo w-40 h-40 mx-auto bg-white-500/20 rounded-2xl flex items-center justify-center backdrop-blur-sm border border-blue-500/30">
                       
                            <img
                                src="{{ asset('images/L2.png') }}"
                                alt="Coach"
                                class="max-w-[80%] max-h-[80%] object-contain"
                            >
                        </div>
                    </div>
                    <h1 class="login-title text-4xl font-bold text-white mb-2 tracking-tight">ATHLETE PERFORMANCE COACH</h1>
                </div>

                <!-- Session Status -->
                @if (session('status'))
                    <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 backdrop-blur-sm">
                        <p class="text-sm text-red-400">{{ session('status') }}</p>
                    </div>
                @endif

                <!-- Login Form Card -->
                <div class="login-card bg-gray-800/30 backdrop-blur-xl rounded-2xl p-8 border border-gray-700/50 shadow-2xl">
                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <!-- Email Address -->
                        <div class="login-field mb-6">
                            <label for="email" class="block text-white text-sm font-medium mb-2">
                                Correo electrónico
                            </label>
                            <input 
                                id="email" 
                                type="email" 
                                name="email" 
                                value="{{ old('email', request('email')) }}"
                                required 
                                autofocus 
                                autocomplete="username"
                                placeholder="coach@athletecore.com"
                                class="login-input w-full px-4 py-3.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-gray-300 placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                            />
                            @error('email')
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Password -->
                        <div class="login-field mb-6">
                            <label for="password" class="block text-white text-sm font-medium mb-2">
                                Contraseña
                            </label>
                            <div class="relative">
                                <input 
                                    id="password" 
                                    type="password" 
                                    name="password" 
                                    required 
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="login-input w-full px-4 py-3.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-gray-300 placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                                />
                                <!-- Eye icon -->
                                <button type="button" id="togglePassword" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-300 transition-colors">
                                    <svg id="eyeOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg id="eyeClosed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Remember Me & Forgot Password -->
                        <div class="login-options flex items-center justify-between mb-8">
                            <label class="flex items-center cursor-pointer">
                                <input 
                                    id="remember_me" 
                                    type="checkbox" 
                                    name="remember"
                                    class="w-4 h-4 rounded border-gray-600 bg-gray-900/50 text-blue-500 focus:ring-2 focus:ring-blue-500 focus:ring-offset-0 cursor-pointer"
                                />
                                <span class="ml-2 text-sm text-gray-400">Mantener sesión iniciada</span>
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-sm text-gray-400 hover:text-blue-400 transition-colors">
                                    Olvidé mi contraseña
                                </a>
                            @endif
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit"
                            class="login-submit w-full py-4 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-500 hover:to-blue-400 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/30 transition-all duration-200 transform hover:scale-[1.02] active:scale-[0.98]"
                        >
                            Iniciar sesión
                        </button>
                    </form>
                </div>

                <!-- Footer Link -->
                <div class="login-footer mt-8 text-center">
                    <p class="text-gray-500 text-sm">
                        ¿Eres nuevo en la plataforma?
                        <a href="{{ route('register') }}" class="text-blue-400 hover:text-blue-300 transition-colors font-medium">
                            Regístrate y prueba
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript para toggle password -->
    <script>
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');
            
            // Toggle el tipo de input
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            } else {
                passwordInput.type = 'password';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
