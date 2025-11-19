<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetGuard – Pet Sitting Made Easy</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff8c42;
            --primary-dark: #e67732;
            --secondary-color: #28a745;
            --secondary-dark: #218838;
            --accent-color: #ffd580;
            --text-dark: #2c3e50;
            --text-light: #6c757d;
            --bg-light: #fff8f2;
            --white: #ffffff;
            --shadow-light: 0 4px 15px rgba(0,0,0,0.08);
            --shadow-medium: 0 8px 25px rgba(0,0,0,0.12);
            --shadow-heavy: 0 15px 35px rgba(0,0,0,0.18);
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
        }

        body { 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6; 
            color: var(--text-dark); 
            background: var(--white);
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        /* Header */
        header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-medium);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo h1 { 
            color: var(--white); 
            font-size: 2rem; 
            font-weight: 700;
            font-family: 'Quicksand', sans-serif;
        }

        .logo i {
            font-size: 1.8rem;
            color: var(--accent-color);
        }

        nav {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        nav a {
            color: var(--white);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            position: relative;
        }

        nav a:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        nav a.cta-btn {
            background: var(--secondary-color);
            color: var(--white);
            font-weight: 600;
        }

        nav a.cta-btn:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px) scale(1.05);
        }

        .mobile-menu {
            display: none;
            flex-direction: column;
            cursor: pointer;
        }

        .mobile-menu span {
            width: 25px;
            height: 3px;
            background: var(--white);
            margin: 3px 0;
            transition: var(--transition);
        }

        /* Hero Section */
        .hero {
            min-height: 90vh;
            background: linear-gradient(135deg, 
                rgba(255,140,66,0.9) 0%, 
                rgba(40,167,69,0.8) 100%),
                radial-gradient(circle at 30% 70%, rgba(255,213,128,0.3) 0%, transparent 50%);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="white" opacity="0.1"><animate attributeName="opacity" values="0.1;0.3;0.1" dur="3s" repeatCount="indefinite"/></circle><circle cx="80" cy="30" r="1.5" fill="white" opacity="0.1"><animate attributeName="opacity" values="0.1;0.4;0.1" dur="2s" repeatCount="indefinite"/></circle><circle cx="40" cy="70" r="1" fill="white" opacity="0.1"><animate attributeName="opacity" values="0.1;0.5;0.1" dur="4s" repeatCount="indefinite"/></circle></svg>');
            pointer-events: none;
        }

        .hero-content {
            max-width: 800px;
            padding: 0 2rem;
            z-index: 1;
        }

        .hero h2 {
            color: var(--white);
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 700;
            margin-bottom: 1.5rem;
            opacity: 0;
            transform: translateY(40px);
            animation: fadeInUp 1s ease forwards 0.3s;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .hero p {
            color: rgba(255,255,255,0.9);
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0;
            transform: translateY(40px);
            animation: fadeInUp 1s ease forwards 0.6s;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            opacity: 0;
            transform: translateY(40px);
            animation: fadeInUp 1s ease forwards 0.9s;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--secondary-color);
            color: var(--white);
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: var(--shadow-medium);
        }

        .hero-btn:hover {
            background: var(--secondary-dark);
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-heavy);
        }

        .hero-btn.secondary {
            background: transparent;
            border: 2px solid var(--white);
            color: var(--white);
        }

        .hero-btn.secondary:hover {
            background: var(--white);
            color: var(--primary-color);
        }

        @keyframes fadeInUp { 
            to { 
                opacity: 1; 
                transform: translateY(0); 
            } 
        }

        /* Section Styles */
        section {
            padding: 5rem 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-header h3 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .section-header p {
            font-size: 1.1rem;
            color: var(--text-light);
            max-width: 600px;
            margin: 0 auto;
        }

        /* How It Works */
        .how-it-works {
            background: var(--bg-light);
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .step {
            background: var(--white);
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: var(--transition);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .step::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            transform: scaleX(0);
            transition: var(--transition);
        }

        .step:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-heavy);
        }

        .step:hover::before {
            transform: scaleX(1);
        }

        .step-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 1.5rem;
        }

        .step h4 {
            font-size: 1.4rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .step p {
            color: var(--text-light);
            line-height: 1.7;
        }

        /* Features */
        .feature-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .box {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 2.5rem 2rem;
            box-shadow: var(--shadow-light);
            transition: var(--transition);
            text-align: center;
            border: 1px solid rgba(255,140,66,0.1);
        }

        .box:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-heavy);
            border-color: var(--primary-color);
        }

        .box-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 1.3rem;
        }

        .box h4 {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
            font-weight: 600;
        }

        .box p {
            color: var(--text-light);
            line-height: 1.7;
        }

        /* Call to Action */
        .cta-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
            text-align: center;
            padding: 4rem 0;
            margin: 3rem 0 0;
        }

        .cta-section h3 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .sitter-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--white);
            color: var(--primary-color);
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: var(--shadow-medium);
        }

        .sitter-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-heavy);
        }

        /* Footer */
        footer {
            background: var(--text-dark);
            color: #e0e0e0;
            padding: 3rem 0 2rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h4 {
            color: var(--white);
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .footer-section p,
        .footer-section a {
            color: #b0b0b0;
            text-decoration: none;
            margin-bottom: 0.5rem;
            display: block;
            transition: var(--transition);
        }

        .footer-section a:hover {
            color: var(--primary-color);
        }

        .footer-bottom {
            border-top: 1px solid #404040;
            padding-top: 2rem;
            text-align: center;
            color: #b0b0b0;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            transition: var(--transition);
        }

        .social-links a:hover {
            transform: translateY(-3px);
            background: var(--primary-dark);
        }

        /* Scroll Animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .stagger-animation .fade-in:nth-child(1) { transition-delay: 0.1s; }
        .stagger-animation .fade-in:nth-child(2) { transition-delay: 0.2s; }
        .stagger-animation .fade-in:nth-child(3) { transition-delay: 0.3s; }
        .stagger-animation .fade-in:nth-child(4) { transition-delay: 0.4s; }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                padding: 0 1rem;
            }

            nav {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--primary-color);
                flex-direction: column;
                padding: 1rem;
                gap: 0.5rem;
            }

            nav.active {
                display: flex;
            }

            .mobile-menu {
                display: flex;
            }

            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }

            .steps,
            .feature-box {
                grid-template-columns: 1fr;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }

        /* Loading Animation */
        .loading {
            opacity: 0;
            transform: translateY(20px);
            animation: loadIn 0.6s ease forwards;
        }

        @keyframes loadIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Button Hover Animations */
.hero-btn, .hero-btn.secondary, .sitter-btn, .sitter-cta a {
  position: relative;
  overflow: hidden;
  transition: all 0.35s ease;
}

.hero-btn::after, .sitter-btn::after, .sitter-cta a::after {
  content: '';
  position: absolute;
  width: 120%;
  height: 0;
  top: 100%;
  left: -10%;
  background: rgba(255,255,255,0.15);
  transform: skewY(-25deg);
  transition: all 0.5s ease;
}

.hero-btn:hover::after,
.sitter-btn:hover::after,
.sitter-cta a:hover::after {
  top: -20%;
  height: 200%;
}

/* Gradient shift on hover */
.hero-btn:hover {
  background: linear-gradient(135deg,#28a745,#218838);
}
.hero-btn.secondary:hover {
  background: linear-gradient(135deg, #ff8c42, #ff5e62);
  color: #fff;
}

.sitter-btn:hover {
  background: linear-gradient(135deg, #ff8c42,#ff5e62);
  color: #fff;
}

.sitter-cta a:hover {
  transform: translateY(-4px) scale(1.05);
  box-shadow: 0 15px 40px rgba(0,0,0,0.2);
}

/* Step & Feature Box Hover Animations */
.step, .box {
  transform: translateY(0);
  transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;
}

.step:hover, .box:hover {
  transform: translateY(-12px);
  box-shadow: 0 20px 50px rgba(0,0,0,0.15);
}

.step-icon, .box-icon {
  transition: transform 0.35s ease;
}

.step:hover .step-icon, .box:hover .box-icon {
  transform: scale(1.2) rotate(10deg);
}

/* Hero Text & Buttons Animation (parallax slightly on scroll) */
.hero-content {
  transition: transform 0.6s ease;
}
.hero-content.visible {
  transform: translateY(0);
}

/* Subtle floating effect on hero background icons */
.hero::before svg circle {
  animation: floatCircle 6s ease-in-out infinite alternate;
}
@keyframes floatCircle {
  0% { transform: translateY(0px); }
  50% { transform: translateY(-8px); }
  100% { transform: translateY(0px); }
}
.sitter-promo-cta a:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    background: linear-gradient(135deg,#50494A,#FFEFD5);
    color:#FFEFD5;
}


    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-paw"></i>
                <h1>PawPal</h1>
            </div>
            <nav id="nav">
                <a href="index.php">Home</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#features">Features</a>
                <a href="login.php">Login</a>
                <a href="register.php" class="cta-btn">Get Started</a>
            </nav>
            <div class="mobile-menu" onclick="toggleNav()">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="hero-content">
            <h2>Find Trusted Pet Sitters Near You</h2>
            <p>Connect with loving, verified pet sitters who treat your furry friends like family</p>
            <div class="hero-buttons">
                <a href="#how-it-works" class="hero-btn">
                    <i class="fas fa-search"></i>
                    Find a Sitter
                </a>
                <a href="#features" class="hero-btn secondary">
                    <i class="fas fa-play"></i>
                    Learn More
                </a>
            </div>
        </div>
    </section>



    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <div class="section-header">
                <h3>How PawPal Works</h3>
                <p>Getting started with PawPal is simple and secure. Here's how it works:</p>
            </div>
            <div class="steps stagger-animation">
                <div class="step fade-in">
                    <div class="step-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h4>Find a Sitter</h4>
                    <p>Browse through our network of verified, experienced pet sitters in your area. View profiles, read reviews, and find the perfect match for your pet.</p>
                </div>
                <div class="step fade-in">
                    <div class="step-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h4>Book & Confirm</h4>
                    <p>Select your preferred dates, review the sitter's availability, and confirm your booking with our secure payment system.</p>
                </div>
                <div class="step fade-in">
                    <div class="step-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h4>Enjoy Peace of Mind</h4>
                    <p>Relax knowing your pet is receiving personalized care and attention from a trusted, background-checked sitter.</p>
                </div>
                <div class="step fade-in">
                    <div class="step-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h4>Review & Repeat</h4>
                    <p>Share your experience, leave a review, and easily rebook your favorite sitters for future pet care needs.</p>
                </div>
            </div>
        </div>
    </section>

    
<section class="features" id="features">
     <div class="container"> 
        <div class="section-header">
             <h3>Why Choose PawPal?</h3>
              <p>We're committed to providing the best pet sitting experience for both pets and their parents</p> 
            </div> <div class="feature-box stagger-animation"> 
                <div class="box fade-in">
                     <div class="box-icon"> 
                        <i class="fas fa-shield-alt"></i>
                     </div> <h4>Verified Sitters</h4>
                      <p>Every sitter undergoes thorough background checks, interviews, and verification processes to ensure your pet's safety and your peace of mind.</p> 
                    </div>
                     <div class="box fade-in"> 
                        <div class="box-icon">
                             <i class="fas fa-lock"></i>
                             </div> <h4>Secure Booking</h4>
                              <p>Our platform uses bank-level encryption to protect your personal information and secure payment processing for all transactions.</p> </div>
                               <div class="box fade-in"> <div class="box-icon"> 
                                <i class="fas fa-headset"></i> </div>
                                 <h4>24/7 Support</h4>
                                  <p>Our dedicated customer support team is available around the clock to assist with any questions or concerns about your pet's care.</p> </div>
                                   <div class="box fade-in"> <div class="box-icon"> <i class="fas fa-mobile-alt"></i> </div>
                                    <h4>Real-time Updates</h4>
                                     <p>Stay connected with photo updates, messages, and real-time notifications about your pet's activities and well-being.</p> </div>
                                      <div class="box fade-in"> <div class="box-icon"> <i class="fas fa-money-bill-wave"></i> </div>
                                       <h4>Fair Pricing</h4>
                                        <p>Transparent, competitive pricing with no hidden fees. You only pay for the services you need with our flexible booking options.</p> </div> 
                                        <div class="box fade-in"> <div class="box-icon"> <i class="fas fa-medal"></i> </div>
                                         <h4>Satisfaction Guarantee</h4> 
                                         <p>We stand behind our service with a 100% satisfaction guarantee. If you're not happy, we'll make it right or provide a full refund.</p> </div> 
                                        </div> 
                                    </div>
</section>


<!-- Become a Sitter Promotion Section -->
<section class="promote-sitters" style="padding:80px 20px; background:#50494A; color:#FFEFD5; border-radius:25px; max-width:1200px; margin:50px auto; box-shadow:0 10px 40px rgba(0,0,0,0.1); display:flex; align-items:center; gap:50px; flex-wrap:wrap;">
    <!-- Left side text -->
    <div class="sitter-promo-text" style="flex:1; min-width:300px;">
        <h2 style="font-size:32px; margin-bottom:20px;">Grow Your Pet Sitting Career!</h2>
        <p style="font-size:16px;">Join PetGuard as a professional pet sitter. Expand your client base, get verified, earn reviews, and manage bookings effortlessly. Take your pet care services to the next level with our trusted platform.</p>
        <ul style="margin-top:20px; list-style:none; padding:0; line-height:1.8;">
            <li><i class="fas fa-check-circle"></i> Gain visibility with pet owners in your area</li>
            <li><i class="fas fa-check-circle"></i> Get verified and build trust</li>
            <li><i class="fas fa-check-circle"></i> Easy booking and payment management</li>
            <li><i class="fas fa-check-circle"></i> Receive reviews and grow your reputation</li>
        </ul>
    </div>

    <!-- Right side CTA button -->
    <div class="sitter-promo-cta" style="flex:1; min-width:250px; text-align:center;">
        <a href="sitter/sitter_register.php" style="display:inline-block; padding:20px 40px; background:linear-gradient(135deg,#FFEFD5,#50494A); color:#50494A; font-weight:bold; border-radius:12px; text-decoration:none; transition:all 0.3s ease; font-size:18px;">
            Join as a Sitter
        </a>
    </div>
</section>



    
    <div class="cta-section">
        <div class="container">
            <h3>Ready to Join Our Community?</h3>
            <p>Whether you're a pet parent looking for care or want to become a trusted sitter</p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem;">
                <a href="register.php" class="sitter-btn">
                    <i class="fas fa-user-plus"></i>
                    Find Pet Sitters
                </a>
                <a href="sitter/sitter_register.php" class="sitter-btn">
                    <i class="fas fa-paw"></i>
                    Become a Sitter
                </a>
            </div>
        </div>
    </div>

     <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>PawPal</h4>
                    <p>Connecting pet parents with trusted, loving sitters in their community. Your pet's happiness is our priority.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <a href="#how-it-works">How It Works</a>
                    <a href="login.php">Find Sitters</a>
                    <a href="sitter/sitter_register.php">Become a Sitter</a>
                    
                    <a href="#">Help Center</a>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <a href="#">Contact Us</a>
                    <a href="#">FAQ</a>
                    <a href="#">Terms of Service</a>
                    <a href="#">Privacy Policy</a>
                
                </div>
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-phone"></i> 1-800-PAW-PALS</p>
                    <p><i class="fas fa-envelope"></i> hello@pawpal.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Available Nationwide</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 PawPal. All rights reserved. Made with ❤️ for pets everywhere.</p>
            </div>
        </div>
    </footer> 

    <script>
        // Enhanced scroll animation with intersection observer
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe all fade-in elements
        document.querySelectorAll('.fade-in').forEach(el => {
            observer.observe(el);
        });

        // Mobile navigation toggle
        function toggleNav() {
            const nav = document.getElementById('nav');
            nav.classList.toggle('active');
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add loading animation to elements
        window.addEventListener('load', () => {
            document.body.classList.add('loading');
        });

        // Header background on scroll
        let lastScrollY = window.scrollY;
        window.addEventListener('scroll', () => {
            const header = document.querySelector('header');
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 140, 66, 0.95)';
                header.style.backdropFilter = 'blur(10px)';
            } else {
                header.style.background = 'linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%)';
                header.style.backdropFilter = 'none';
            }
            lastScrollY = window.scrollY;
        });

        // Add some interactive elements
        document.querySelectorAll('.step, .box').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            element.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
// Hero parallax effect
const hero = document.querySelector('.hero');
window.addEventListener('scroll', () => {
    const offset = window.scrollY;
    hero.style.backgroundPositionY = offset * 0.2 + "px";
});



    </script>
</body>
</html>