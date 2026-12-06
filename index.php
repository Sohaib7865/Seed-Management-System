<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Seed Trade System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    <style>
        :root {
            --primary: #2E7D32;
            --primary-light: #4CAF50;
            --primary-dark: #1B5E20;
            --accent: #9e3350;
            --accent-light: #c44d6a;
            --glass: rgba(255,255,255,0.1);
            --glass-strong: rgba(255,255,255,0.2);
            --text: #ffffff;
            --text-muted: rgba(255,255,255,0.85);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body, html {
            width: 100%;
            height: 100%;
            font-family: 'Lexend', sans-serif;
            color: var(--text);
            background: #0a0f0a;
            overflow: hidden;
            cursor: default;
        }
        
        .page {
            position: relative;
            width: 100%;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        /* Animated Background Video */
        .bg-video {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            object-fit: cover;
            filter: brightness(0.45) contrast(1.15) saturate(1.2);
            z-index: 0;
            animation: videoZoom 25s ease-in-out infinite;
        }
        
        @keyframes videoZoom {
            0%, 100% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.08); }
        }
        
        /* Enhanced Overlay */
        .overlay {
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(circle at 15% 25%, rgba(78,205,196,0.25), transparent 45%),
                radial-gradient(circle at 85% 35%, rgba(158,51,80,0.3), transparent 40%),
                radial-gradient(circle at 50% 75%, rgba(46,125,50,0.2), transparent 45%),
                linear-gradient(135deg, rgba(0,0,0,0.75), rgba(0,0,0,0.5));
            backdrop-filter: blur(4px);
            z-index: 1;
        }
        
        /* Floating Particles */
        .particles {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 2;
        }
        
        .particle {
            position: absolute;
            width: 6px;
            height: 6px;
            background: radial-gradient(circle, rgba(255,255,255,0.8), rgba(255,255,255,0.2));
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(255,255,255,0.5);
            animation: floatParticle 20s infinite ease-in-out;
        }
        
        .particle:nth-child(1) { left: 5%; animation-delay: 0s; }
        .particle:nth-child(2) { left: 15%; animation-delay: 2s; }
        .particle:nth-child(3) { left: 25%; animation-delay: 4s; }
        .particle:nth-child(4) { left: 35%; animation-delay: 1s; }
        .particle:nth-child(5) { left: 45%; animation-delay: 3s; }
        .particle:nth-child(6) { left: 55%; animation-delay: 5s; }
        .particle:nth-child(7) { left: 65%; animation-delay: 2.5s; }
        .particle:nth-child(8) { left: 75%; animation-delay: 4.5s; }
        .particle:nth-child(9) { left: 85%; animation-delay: 1.5s; }
        .particle:nth-child(10) { left: 95%; animation-delay: 3.5s; }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(110vh) translateX(0) scale(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) translateX(100px) scale(1.5);
                opacity: 0;
            }
        }
        
        /* Animated Glow Dots */
        .glow-dot {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            z-index: 1;
            animation: glowPulse 8s ease-in-out infinite;
        }
        
        .glow-1 {
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, #4CAF50, #66BB6A);
            top: 5%;
            left: 5%;
            animation-delay: 0s;
        }
        
        .glow-2 {
            width: 450px;
            height: 450px;
            background: linear-gradient(135deg, #9e3350, #c44d6a);
            bottom: 8%;
            right: 8%;
            animation-delay: 2s;
        }
        
        .glow-3 {
            width: 350px;
            height: 350px;
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            top: 50%;
            right: 15%;
            animation-delay: 4s;
        }
        
        @keyframes glowPulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.5;
            }
            50% {
                transform: scale(1.3);
                opacity: 0.7;
            }
        }
        
        /* Main Content */
        .content {
            position: relative;
            z-index: 10;
            max-width: 1000px;
            width: 100%;
            padding: 80px 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 32px;
        }
        
        /* Clean Pill Badge */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            border-radius: 50px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 1px;
            text-transform: uppercase;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .pill:hover {
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.3);
        }
        
        .pill .material-icons-round {
            font-size: 18px;
        }
        
        /* Clean Heading */
        h1 {
            font-size: clamp(48px, 8vw, 96px);
            line-height: 1.1;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 24px 0;
            letter-spacing: -2px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        
        /* Lead Text */
        .lead {
            font-size: clamp(18px, 2.5vw, 24px);
            max-width: 700px;
            margin: 0 auto;
            color: rgba(255,255,255,0.9);
            line-height: 1.6;
            font-weight: 400;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .lead-secondary {
            font-size: clamp(16px, 2.2vw, 20px);
            max-width: 700px;
            margin: 0 auto;
            color: rgba(255,255,255,0.85);
            line-height: 1.6;
            font-weight: 400;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        /* Beautiful Graphical Button */
        .graphical-button-wrapper {
            margin: 40px 0;
            position: relative;
            z-index: 20;
        }
        
        .graphical-btn {
            position: relative;
            width: 100%;
            max-width: 500px;
            padding: 0;
            border: none;
            border-radius: 20px;
            background: transparent;
            cursor: pointer;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        
        .graphical-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(76, 175, 80, 0.4);
        }
        
        .btn-graphic-bg {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, #2E7D32 0%, #4CAF50 50%, #66BB6A 100%);
            border-radius: 20px;
            z-index: 1;
        }
        
        .btn-graphic-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(255,255,255,0.2), transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(255,255,255,0.15), transparent 50%);
            border-radius: 20px;
        }
        
        .btn-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 28px 32px;
        }
        
        .btn-icon-wrapper {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
        }
        
        .graphical-btn:hover .btn-icon-wrapper {
            transform: scale(1.1) rotate(5deg);
            background: rgba(255,255,255,0.3);
        }
        
        .btn-icon-wrapper i {
            font-size: 28px;
            color: white;
        }
        
        .btn-text {
            flex: 1;
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .btn-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
            letter-spacing: 0.5px;
        }
        
        .btn-subtitle {
            font-size: 14px;
            color: rgba(255,255,255,0.9);
            font-weight: 400;
        }
        
        .btn-arrow {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.25);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            border: 2px solid rgba(255,255,255,0.3);
        }
        
        .graphical-btn:hover .btn-arrow {
            transform: translateX(5px);
            background: rgba(255,255,255,0.35);
        }
        
        .btn-arrow i {
            font-size: 18px;
            color: white;
        }
        
        .btn-shine {
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255,255,255,0.3),
                transparent
            );
            z-index: 3;
            transition: left 0.6s ease;
        }
        
        .graphical-btn:hover .btn-shine {
            left: 100%;
        }
        
        /* CTA Buttons Row - Clean Design */
        .cta-row {
            display: flex;
            gap: 20px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 40px;
            position: relative;
            z-index: 20;
        }
        
        /* Elegant Primary Button */
        .btn-primary {
            position: relative;
            background: #4CAF50;
            color: white;
            border: 2px solid rgba(255,255,255,0.2);
            padding: 18px 48px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.5px;
            cursor: pointer;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 20;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 20px rgba(76, 175, 80, 0.3);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(76, 175, 80, 0.4);
            border-color: rgba(255,255,255,0.3);
        }
        
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 2px 10px rgba(76, 175, 80, 0.3);
        }
        
        .btn-primary span {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary i {
            font-size: 16px;
            transition: transform 0.3s ease;
        }
        
        .btn-primary:hover i {
            transform: translateX(4px);
        }
        
        @keyframes buttonPulse {
            0%, 100% {
                box-shadow: 
                    0 15px 50px rgba(46,125,50,0.5),
                    0 0 0 0 rgba(46,125,50,0.8),
                    inset 0 2px 10px rgba(255,255,255,0.2);
            }
            50% {
                box-shadow: 
                    0 15px 50px rgba(46,125,50,0.5),
                    0 0 0 15px rgba(46,125,50,0),
                    inset 0 2px 10px rgba(255,255,255,0.2);
            }
        }
        
        @keyframes buttonFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        
        @keyframes arrowBounce {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(5px); }
        }
        
        /* Ghost Button */
        .btn-ghost {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 2px solid rgba(255,255,255,0.25);
            padding: 18px 48px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 20;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-ghost::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s;
        }
        
        .btn-ghost:hover::before {
            left: 100%;
        }
        
        .btn-ghost:hover {
            transform: translateY(-2px);
            border-color: rgba(255,255,255,0.4);
            background: rgba(255,255,255,0.15);
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        
        /* Meta Chips */
        .meta {
            display: flex;
            justify-content: center;
            gap: 18px;
            flex-wrap: wrap;
            color: var(--text-muted);
            font-size: 15px;
            letter-spacing: 0.6px;
            margin-top: 10px;
        }
        
        .chip {
            padding: 12px 24px;
            border-radius: 999px;
            background: var(--glass);
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(12px);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: default;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }
        
        .chip i {
            font-size: 16px;
        }
        
        .chip:hover {
            transform: translateY(-4px) scale(1.08);
            background: var(--glass-strong);
            border-color: rgba(255,255,255,0.4);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        /* Floating Leaf Decorations */
        .floating-leaves {
            position: absolute;
            width: 100%;
            height: 100%;
            z-index: 3;
            pointer-events: none;
        }
        
        .leaf {
            position: absolute;
            width: 80px;
            height: 80px;
            opacity: 0.4;
            background-image: url('assets/images/leaf.png');
            background-size: contain;
            background-repeat: no-repeat;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.3));
            animation: leafFloat 25s infinite ease-in-out;
        }
        
        .leaf:nth-child(1) {
            left: 8%;
            top: 15%;
            animation-delay: 0s;
            animation-duration: 20s;
        }
        
        .leaf:nth-child(2) {
            left: 85%;
            top: 55%;
            animation-delay: 6s;
            animation-duration: 24s;
        }
        
        .leaf:nth-child(3) {
            left: 45%;
            top: 85%;
            animation-delay: 12s;
            animation-duration: 22s;
        }
        
        .leaf:nth-child(4) {
            left: 15%;
            top: 65%;
            animation-delay: 8s;
            animation-duration: 28s;
        }
        
        @keyframes leafFloat {
            0% {
                transform: translateY(0) translateX(0) rotate(0deg);
                opacity: 0.4;
            }
            25% {
                transform: translateY(-40px) translateX(30px) rotate(90deg);
                opacity: 0.6;
            }
            50% {
                transform: translateY(-80px) translateX(-30px) rotate(180deg);
                opacity: 0.4;
            }
            75% {
                transform: translateY(-40px) translateX(15px) rotate(270deg);
                opacity: 0.6;
            }
            100% {
                transform: translateY(0) translateX(0) rotate(360deg);
                opacity: 0.4;
            }
        }
        
        /* Loading Animation */
        .loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #0a0f0a;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: opacity 0.6s ease;
        }
        
        .loader.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .loader-spinner {
            width: 70px;
            height: 70px;
            border: 5px solid rgba(255,255,255,0.1);
            border-top-color: #4CAF50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .content {
                padding: 30px 24px;
                gap: 30px;
            }
            
            .cta-row {
                flex-direction: column;
                gap: 18px;
                width: 100%;
            }
            
            .btn-primary, .btn-ghost {
                width: 100%;
                max-width: 320px;
                padding: 16px 32px;
                font-size: 15px;
            }
            
            .glow-dot {
                width: 300px;
                height: 300px;
            }
            
            .meta {
                gap: 12px;
            }
            
            .chip {
                font-size: 13px;
                padding: 10px 18px;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div class="loader" id="loader">
        <div class="loader-spinner"></div>
    </div>
    
    <div class="page">
        <!-- Background Video -->
        <video class="bg-video" autoplay muted loop playsinline>
            <source src="wassiyati-v2/assets/images/front.mp4" type="video/mp4">
        </video>
        
        <!-- Enhanced Overlay -->
        <div class="overlay"></div>
        
        <!-- Floating Particles -->
        <div class="particles">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>
        
        <!-- Animated Glow Dots -->
        <div class="glow-dot glow-1"></div>
        <div class="glow-dot glow-2"></div>
        <div class="glow-dot glow-3"></div>
        
        <!-- Floating Leaves -->
        <div class="floating-leaves">
            <div class="leaf"></div>
            <div class="leaf"></div>
            <div class="leaf"></div>
            <div class="leaf"></div>
        </div>
        
        <!-- Main Content -->
        <div class="content">
            <span class="pill">
                <span class="material-icons-round">eco</span>
                Seed Trade System
            </span>
            
            <h1>Grow Smarter.<br>Trade Better.<br>Empower Every Role.</h1>
            
            <p class="lead">
                Step into a modern seed marketplace with immersive visuals, smooth animations, 
                and a unified experience for buyers, sellers, and admins.
            </p>
            
            <!-- Beautiful Graphical Button -->
            <div class="graphical-button-wrapper">
                <button class="graphical-btn" onclick="goRoles()">
                    <div class="btn-graphic-bg"></div>
                    <div class="btn-content">
                        <div class="btn-icon-wrapper">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <div class="btn-text">
                            <span class="btn-title">Select Your Role</span>
                            <span class="btn-subtitle">Choose how you want to proceed</span>
                        </div>
                        <div class="btn-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <div class="btn-shine"></div>
                </button>
            </div>
            
            <p class="lead-secondary">
                Join thousands of farmers, traders, and agricultural professionals who trust our platform 
                for quality seeds and seamless trading experiences.
            </p>
            
            <div class="cta-row">
                <button class="btn-primary" onclick="goRoles()">
                    <span>
                        Get Started
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </button>
                <button class="btn-ghost" onclick="scrollToMeta()">
                    <i class="fas fa-info-circle"></i>
                    Learn More
                </button>
            </div>
            
            <div class="meta" id="meta">
                <span class="chip">
                    <i class="fas fa-users"></i> Unified Login
                </span>
                <span class="chip">
                    <i class="fas fa-palette"></i> Modern Design
                </span>
                <span class="chip">
                    <i class="fas fa-shield-alt"></i> Secure Platform
                </span>
                <span class="chip">
                    <i class="fas fa-mobile-alt"></i> Responsive
                </span>
            </div>
        </div>
    </div>
    
    <script>
        // GSAP Animations
        gsap.registerPlugin(ScrollTrigger);
        
        // Hide loader after page load
        window.addEventListener('load', () => {
            setTimeout(() => {
                const loader = document.getElementById('loader');
                if (loader) {
                    loader.classList.add('hidden');
                }
            }, 1000);
        });
        
        // Enhanced text animation with GSAP
        gsap.from('h1', {
            duration: 1.8,
            y: 60,
            opacity: 0,
            ease: 'power4.out',
            delay: 0.6
        });
        
        gsap.from('.lead', {
            duration: 1.8,
            y: 40,
            opacity: 0,
            ease: 'power3.out',
            delay: 1
        });
        
        gsap.from('.btn-primary', {
            duration: 1.2,
            scale: 0.7,
            opacity: 0,
            rotation: -10,
            ease: 'back.out(2)',
            delay: 1.4
        });
        
        gsap.from('.btn-ghost', {
            duration: 1.2,
            scale: 0.7,
            opacity: 0,
            rotation: 10,
            ease: 'back.out(2)',
            delay: 1.6
        });
        
        gsap.from('.chip', {
            duration: 1,
            y: 30,
            opacity: 0,
            stagger: 0.15,
            ease: 'power3.out',
            delay: 1.8
        });
        
        gsap.from('.pill', {
            duration: 1.5,
            y: -30,
            opacity: 0,
            ease: 'power3.out',
            delay: 0.3
        });
        
        // Continuous animations
        gsap.to('.glow-1', {
            duration: 6,
            x: 40,
            y: -40,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut'
        });
        
        gsap.to('.glow-2', {
            duration: 7,
            x: -50,
            y: 50,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut'
        });
        
        gsap.to('.glow-3', {
            duration: 8,
            x: 30,
            y: -30,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut'
        });
        
        // Mouse parallax effect
        let mouseX = 0, mouseY = 0;
        let currentX = 0, currentY = 0;
        
        document.addEventListener('mousemove', (e) => {
            mouseX = (e.clientX / window.innerWidth - 0.5) * 30;
            mouseY = (e.clientY / window.innerHeight - 0.5) * 30;
        });
        
        function animateParallax() {
            currentX += (mouseX - currentX) * 0.05;
            currentY += (mouseY - currentY) * 0.05;
            
            gsap.to('.content', {
                duration: 2,
                x: currentX,
                y: currentY,
                ease: 'power2.out'
            });
            
            gsap.to('.glow-1', {
                duration: 2,
                x: currentX * 0.3,
                y: currentY * 0.3,
                ease: 'power2.out'
            });
            
            gsap.to('.glow-2', {
                duration: 2,
                x: -currentX * 0.3,
                y: -currentY * 0.3,
                ease: 'power2.out'
            });
            
            requestAnimationFrame(animateParallax);
        }
        animateParallax();
        
        // Button click animation
        function goRoles() {
            gsap.to('.page', {
                duration: 0.9,
                opacity: 0,
                scale: 0.92,
                ease: 'power2.in',
                onComplete: () => {
                    window.location.href = 'role-select.php';
                }
            });
        }
        
        function scrollToMeta() {
            gsap.to('.chip', {
                duration: 0.6,
                scale: 1.15,
                yoyo: true,
                repeat: 1,
                stagger: 0.1,
                ease: 'power2.inOut'
            });
        }
        
        // Add ripple effect to buttons
        document.querySelectorAll('.btn-primary, .btn-ghost').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height) * 2;
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 700);
            });
        });
    </script>
    
    <style>
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.6);
            transform: scale(0);
            animation: rippleAnimation 0.7s ease-out;
            pointer-events: none;
        }
        
        @keyframes rippleAnimation {
            to {
                transform: scale(1);
                opacity: 0;
            }
        }
    </style>
</body>
</html>
