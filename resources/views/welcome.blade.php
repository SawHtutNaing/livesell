<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dar Dar Collection - Live Fashion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        .font-display {
            font-family: 'Outfit', sans-serif;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-60px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        /* Pulsing glow animation for Live Now badge */
        @keyframes pulse-glow {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }
            50% {
                box-shadow: 0 0 0 10px rgba(239, 68, 68, 0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 1s ease-out forwards;
        }

        .animate-fade-in {
            animation: fadeIn 1.2s ease-out forwards;
        }

        .animate-slide-in-left {
            animation: slideInLeft 1s ease-out forwards;
        }

        .animate-scale-in {
            animation: scaleIn 0.8s ease-out forwards;
        }

        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        .animate-pulse-glow {
            animation: pulse-glow 2s infinite;
        }

        .delay-100 {
            animation-delay: 0.1s;
            opacity: 0;
        }

        .delay-200 {
            animation-delay: 0.2s;
            opacity: 0;
        }

        .delay-300 {
            animation-delay: 0.3s;
            opacity: 0;
        }

        .delay-400 {
            animation-delay: 0.4s;
            opacity: 0;
        }

        .delay-500 {
            animation-delay: 0.5s;
            opacity: 0;
        }

        .btn-hover {
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease;
        }

        .btn-hover::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.4s ease;
        }

        .btn-hover:hover::before {
            left: 100%;
        }

        html {
            scroll-behavior: smooth;
        }
    </style>
</head>
<body class="bg-white text-gray-900">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white/98 backdrop-blur-sm border-b border-gray-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo with Live Badge -->
                <div class="animate-fade-in flex items-center gap-3">
                    <h1 class="text-2xl font-display font-bold tracking-tight">Dar Dar Collection</h1>
                    <span class="flex items-center gap-2 bg-red-50 px-3 py-1 rounded-full">
                        <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse-glow"></span>
                        <span class="text-xs font-semibold text-red-600 uppercase">Live</span>
                    </span>
                </div>

                <!-- Nav Links -->
                <div class="hidden md:flex items-center gap-8 animate-fade-in delay-200">
                    <a href="#about" class="text-sm font-medium hover:text-red-600 transition-colors duration-300">About</a>
                    <a href="#features" class="text-sm font-medium hover:text-red-600 transition-colors duration-300">Features</a>
                    <a href="#contact" class="text-sm font-medium hover:text-red-600 transition-colors duration-300">Contact</a>
                </div>

                <!-- Mobile Menu Button -->
                <button class="md:hidden text-gray-900">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="min-h-screen flex items-center justify-center px-6 pt-24 pb-16 bg-gradient-to-br from-red-50 via-white to-orange-50">
        <div class="max-w-6xl mx-auto w-full">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <!-- Left Content -->
                <div class="space-y-8">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3 animate-fade-in-up delay-100">
                            <span class="w-3 h-3 bg-red-500 rounded-full animate-pulse-glow"></span>
                            <p class="text-sm font-bold uppercase tracking-wider text-red-600">Fashion Reimagined</p>
                        </div>
                        <h1 class="text-5xl md:text-6xl font-display font-bold leading-tight animate-fade-in-up delay-200">
                            Live Shopping, Real Style.
                        </h1>
                        <p class="text-xl text-gray-600 leading-relaxed animate-fade-in-up delay-300">
                            Experience the future of fashion shopping. Join live events, connect with our stylists, and discover exclusive collections in real-time.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-4 animate-fade-in-up delay-400">
                        <button class="btn-hover px-8 py-4 bg-red-600 text-white text-sm font-bold uppercase tracking-wider hover:bg-red-700 transition-all duration-300 rounded-lg shadow-lg shadow-red-200">
                            Explore Collections
                        </button>
                        <button class="px-8 py-4 border-2 border-gray-900 text-gray-900 text-sm font-bold uppercase tracking-wider hover:bg-gray-900 hover:text-white transition-all duration-300 rounded-lg">
                            Learn More
                        </button>
                    </div>
                </div>

                <!-- Right Image -->
                <div class="relative animate-scale-in delay-400">
                    <div class="rounded-2xl overflow-hidden aspect-[3/4] bg-gradient-to-br from-gray-200 to-gray-300 shadow-2xl">
                        <img src="/placeholder.svg?height=600&width=450"
                             alt="Live Fashion Shopping"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 px-6 bg-gray-50">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-16 space-y-4">
                <h2 class="text-4xl md:text-5xl font-display font-bold animate-fade-in-up">About Dar Dar Collection</h2>
                <p class="text-gray-600 text-lg animate-fade-in-up delay-100 max-w-2xl mx-auto">
                    Dar Dar Collection brings fashion to life through innovative live shopping experiences that connect you directly with our curators and stylists.
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div class="bg-white p-8 rounded-xl shadow-md animate-slide-in-left delay-200">
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-display font-bold mb-3">Innovation</h3>
                    <p class="text-gray-600">Pioneering live shopping technology that transforms how you discover fashion.</p>
                </div>

                <div class="bg-white p-8 rounded-xl shadow-md animate-slide-in-left delay-300">
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-display font-bold mb-3">Curation</h3>
                    <p class="text-gray-600">Expertly selected pieces curated by our stylists for every style and occasion.</p>
                </div>

                <div class="bg-white p-8 rounded-xl shadow-md animate-slide-in-left delay-400">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2 1m2-1l-2-1m2 1v2.5M14 4l-2 1m2-1l-2-1m2 1v2.5M14 4l-2 1m2-1l-2-1m2 1v2.5"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-display font-bold mb-3">Community</h3>
                    <p class="text-gray-600">Join a vibrant community of fashion enthusiasts who shop live together.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-20 px-6 bg-white">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-display font-bold animate-fade-in-up">Why Choose Dar Dar</h2>
            </div>

            <div class="space-y-12">
                <!-- Feature 1 -->
                <div class="grid md:grid-cols-2 gap-8 items-center animate-fade-in-up delay-100">
                    <div class="rounded-xl overflow-hidden bg-gray-200 aspect-video">
                        <img src="/placeholder.svg?height=400&width=600"
                             alt="Live Event"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="space-y-4">
                        <h3 class="text-3xl font-display font-bold">Interactive Live Events</h3>
                        <p class="text-gray-600 text-lg leading-relaxed">
                            Shop live with our expert stylists in real-time. Ask questions, see products being demonstrated, and make informed decisions before you buy.
                        </p>
                    </div>
                </div>

                <!-- Feature 2 -->
                <div class="grid md:grid-cols-2 gap-8 items-center animate-fade-in-up delay-200">
                    <div class="space-y-4 md:order-2">
                        <h3 class="text-3xl font-display font-bold">Exclusive Collections</h3>
                        <p class="text-gray-600 text-lg leading-relaxed">
                            Access limited-edition pieces and exclusive designs available only through our live shopping events and curated collections.
                        </p>
                    </div>
                    <div class="rounded-xl overflow-hidden bg-gray-200 aspect-video md:order-1">
                        <img src="/placeholder.svg?height=400&width=600"
                             alt="Exclusive Collection"
                             class="w-full h-full object-cover">
                    </div>
                </div>

                <!-- Feature 3 -->
                <div class="grid md:grid-cols-2 gap-8 items-center animate-fade-in-up delay-300">
                    <div class="rounded-xl overflow-hidden bg-gray-200 aspect-video">
                        <img src="/placeholder.svg?height=400&width=600"
                             alt="Personal Styling"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="space-y-4">
                        <h3 class="text-3xl font-display font-bold">Personal Styling</h3>
                        <p class="text-gray-600 text-lg leading-relaxed">
                            Get personalized recommendations from our stylists who understand your taste and help you find pieces that truly suit you.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section id="contact" class="py-24 px-6 bg-gradient-to-r from-red-600 to-orange-600">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-4xl md:text-5xl font-display font-bold text-white mb-6 animate-fade-in-up">
                Ready to Experience Fashion Live?
            </h2>
            <p class="text-lg text-red-100 mb-10 animate-fade-in-up delay-100 max-w-2xl mx-auto">
                Join our community and discover a new way to shop. Be part of the fashion revolution.
            </p>
            <button class="btn-hover px-10 py-5 bg-white text-red-600 text-lg font-bold uppercase tracking-wider hover:bg-gray-100 transition-all duration-300 rounded-lg shadow-lg animate-fade-in-up delay-200">
                Get Started Today
            </button>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white px-6 py-12">
        <div class="max-w-6xl mx-auto">
            <div class="grid md:grid-cols-4 gap-8 mb-8">
                <div>
                    <h4 class="font-display font-bold text-lg mb-4">Dar Dar Collection</h4>
                    <p class="text-gray-400 text-sm">Redefining fashion shopping with live, interactive experiences.</p>
                </div>
                <div>
                    <h5 class="font-bold mb-4">Quick Links</h5>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#" class="hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Collections</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Events</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="font-bold mb-4">Support</h5>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#" class="hover:text-white transition-colors">Contact</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">FAQ</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Help Center</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="font-bold mb-4">Follow Us</h5>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#" class="hover:text-white transition-colors">Instagram</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">TikTok</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">YouTube</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-8 text-center text-sm text-gray-400">
                <p>&copy; 2026 Dar Dar Collection. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>
