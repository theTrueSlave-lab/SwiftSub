<?php
session_start();

// Redirect to login if user is not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SwiftSub - Fast & Reliable VTU, Data, Bills & Exam PINs</title>
  <style>
    :root {
      --bg-dark: #0d1117;
      --card-dark: #161b26;
      --card-border: #252d3d;
      --brand-green: #2B9C5F;
      --brand-green-hover: #23824f;
      --brand-yellow: #f5a623;
      --text-main: #f0f4f8;
      --text-muted: #8a9aad;
      --error-red: #e53935;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Roboto, -apple-system, sans-serif;
    }

    body {
      background-color: var(--bg-dark);
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
      line-height: 1.6;
    }

    /* Header & Navigation */
    header {
      background-color: var(--card-dark);
      border-bottom: 1px solid var(--card-border);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .nav-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 16px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    /* Stylized CSS Text Logo (No image file needed) */
    .logo {
      display: flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      color: var(--text-main);
      font-size: 24px;
      font-weight: 800;
      letter-spacing: -0.5px;
    }

    .logo span {
      color: var(--brand-green);
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 28px;
      list-style: none;
    }

    .nav-links a {
      color: var(--text-muted);
      text-decoration: none;
      font-size: 15px;
      font-weight: 500;
      transition: color 0.2s;
    }

    .nav-links a:hover {
      color: var(--brand-green);
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .btn {
      padding: 10px 20px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.2s;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border: none;
    }

    .btn-outline {
      border: 1px solid var(--card-border);
      color: var(--text-main);
      background: transparent;
    }

    .btn-outline:hover {
      border-color: var(--brand-green);
      color: var(--brand-green);
    }

    .btn-primary {
      background-color: var(--brand-green);
      color: #fff;
    }

    .btn-primary:hover {
      background-color: var(--brand-green-hover);
      transform: translateY(-1px);
    }

    /* Mobile Hamburger */
    .menu-toggle {
      display: none;
      background: none;
      border: none;
      color: var(--text-main);
      cursor: pointer;
    }

    /* Mobile Menu Drawer - Hidden by default everywhere */
    .mobile-menu {
      display: none;
      flex-direction: column;
      background: var(--card-dark);
      border-bottom: 1px solid var(--card-border);
      padding: 20px 24px;
      gap: 16px;
    }

    .mobile-menu.active {
      display: flex;
    }

    .mobile-menu a {
      color: var(--text-main);
      text-decoration: none;
      font-size: 15px;
      font-weight: 500;
    }

    /* Hero Section */
    .hero {
      padding: 80px 24px 60px;
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1.1fr 0.9fr;
      gap: 48px;
      align-items: center;
    }

    .hero-content h1 {
      font-size: 48px;
      font-weight: 800;
      line-height: 1.2;
      margin-bottom: 20px;
    }

    .hero-content h1 span {
      color: var(--brand-green);
    }

    .hero-content p {
      font-size: 18px;
      color: var(--text-muted);
      margin-bottom: 32px;
      max-width: 540px;
    }

    .hero-btns {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
    }

    .hero-card-preview {
      background: var(--card-dark);
      border: 1px solid var(--card-border);
      border-radius: 20px;
      padding: 32px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
      position: relative;
    }

    .hero-card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      padding-bottom: 16px;
      border-bottom: 1px solid var(--card-border);
    }

    .badge-live {
      background: rgba(43, 156, 95, 0.15);
      color: var(--brand-green);
      border: 1px solid var(--brand-green);
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .quick-service-list {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 14px;
    }

    .quick-service-item {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid var(--card-border);
      border-radius: 12px;
      padding: 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: var(--text-main);
      transition: all 0.2s;
    }

    .quick-service-item:hover {
      border-color: var(--brand-green);
      background: rgba(43, 156, 95, 0.1);
      transform: translateY(-2px);
    }

    .quick-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(43, 156, 95, 0.2);
      color: var(--brand-green);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      flex-shrink: 0;
    }

    .quick-icon svg {
      width: 22px;
      height: 22px;
      fill: currentColor;
    }

    /* Stats Banner */
    .stats-section {
      background: var(--card-dark);
      border-top: 1px solid var(--card-border);
      border-bottom: 1px solid var(--card-border);
      padding: 40px 24px;
      margin-top: 20px;
    }

    .stats-container {
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 24px;
      text-align: center;
    }

    .stat-number {
      font-size: 32px;
      font-weight: 800;
      color: var(--brand-green);
      margin-bottom: 4px;
    }

    .stat-label {
      font-size: 14px;
      color: var(--text-muted);
    }

    /* Services Section */
    .services-section {
      padding: 80px 24px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .section-header {
      text-align: center;
      margin-bottom: 56px;
    }

    .section-subtitle {
      color: var(--brand-green);
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 8px;
    }

    .section-title {
      font-size: 32px;
      font-weight: 800;
    }

    .services-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 24px;
    }

    .service-card {
      background: var(--card-dark);
      border: 1px solid var(--card-border);
      border-radius: 16px;
      padding: 32px 24px;
      display: flex;
      flex-direction: column;
      gap: 16px;
      transition: all 0.2s;
    }

    .service-card:hover {
      border-color: var(--brand-green);
      transform: translateY(-4px);
    }

    .service-icon-wrapper {
      width: 52px;
      height: 52px;
      border-radius: 12px;
      background: rgba(43, 156, 95, 0.15);
      color: var(--brand-green);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .service-icon-wrapper svg {
      width: 28px;
      height: 28px;
      fill: currentColor;
    }

    .service-card h3 {
      font-size: 20px;
      font-weight: 700;
    }

    .service-card p {
      font-size: 14px;
      color: var(--text-muted);
      flex-grow: 1;
    }

    .service-link {
      color: var(--brand-green);
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    /* Why Choose Us */
    .features-section {
      background: var(--card-dark);
      border-top: 1px solid var(--card-border);
      border-bottom: 1px solid var(--card-border);
      padding: 80px 24px;
    }

    .features-container {
      max-width: 1200px;
      margin: 0 auto;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 32px;
    }

    .feature-item {
      display: flex;
      gap: 16px;
    }

    .feature-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: rgba(245, 166, 35, 0.15);
      color: var(--brand-yellow);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .feature-icon svg {
      width: 22px;
      height: 22px;
      fill: currentColor;
    }

    .feature-text h4 {
      font-size: 17px;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .feature-text p {
      font-size: 14px;
      color: var(--text-muted);
    }

    /* Footer */
    footer {
      background: #090c10;
      border-top: 1px solid var(--card-border);
      padding: 60px 24px 30px;
      margin-top: auto;
    }

    .footer-container {
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 2fr repeat(3, 1fr);
      gap: 40px;
      padding-bottom: 40px;
      border-bottom: 1px solid var(--card-border);
    }

    .footer-brand p {
      color: var(--text-muted);
      font-size: 14px;
      margin-top: 16px;
      max-width: 300px;
    }

    .footer-col h5 {
      font-size: 15px;
      font-weight: 700;
      margin-bottom: 20px;
      color: var(--text-main);
    }

    .footer-col ul {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .footer-col a {
      color: var(--text-muted);
      text-decoration: none;
      font-size: 14px;
      transition: color 0.2s;
    }

    .footer-col a:hover {
      color: var(--brand-green);
    }

    .footer-bottom {
      max-width: 1200px;
      margin: 0 auto;
      padding-top: 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: var(--text-muted);
      font-size: 13px;
    }

    /* Responsive Breakdown */
    @media (max-width: 992px) {
      .hero {
        grid-template-columns: 1fr;
        text-align: center;
        padding-top: 40px;
      }
      .hero-content h1 {
        font-size: 36px;
      }
      .hero-content p {
        margin: 0 auto 32px;
      }
      .hero-btns {
        justify-content: center;
      }
      .services-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .features-grid {
        grid-template-columns: 1fr;
      }
      .stats-container {
        grid-template-columns: repeat(2, 1fr);
      }
      .footer-container {
        grid-template-columns: 1fr repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .nav-links, .nav-actions {
        display: none;
      }
      .menu-toggle {
        display: block;
      }
      .quick-service-list {
        grid-template-columns: 1fr;
      }
      .services-grid {
        grid-template-columns: 1fr;
      }
      .footer-container {
        grid-template-columns: 1fr;
      }
      .footer-bottom {
        flex-direction: column;
        gap: 12px;
        text-align: center;
      }
    }

    /* Restrain logo image size */
.logo img {
  height: 40px;        /* Adjust this to fit your navbar (e.g., 35px - 45px) */
  width: auto;         /* Maintains proper aspect ratio */
  object-fit: contain;
}
  </style>
</head>
<body>

  <!-- Navigation Bar -->
  <header>
    <div class="nav-container">
      <a href="index.html" class="logo">
        <img src="images/logo.jpeg" alt="SwiftSub Logo" class="brand-logo-img">
        Swift<span>Sub</span>
      </a>

      <ul class="nav-links">
        <li><a href="#services">Services</a></li>
        <li><a href="#why-us">Why Us</a></li>
        <li><a href="education.html">Education PINs</a></li>
        <li><a href="electricity.html">Electricity</a></li>
      </ul>

      <div class="nav-actions" id="navAuthGroup">
        <a href="login.html" class="btn btn-outline">Login</a>
        <a href="register.html" class="btn btn-primary">Create Account</a>
      </div>

      <button class="menu-toggle" onclick="toggleMobileMenu()" aria-label="Toggle Navigation">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
      </button>
    </div>

    <!-- Mobile Dropdown Menu -->
    <div class="mobile-menu" id="mobileMenu">
      <a href="#services" onclick="toggleMobileMenu()">Services</a>
      <a href="#why-us" onclick="toggleMobileMenu()">Why Choose Us</a>
      <a href="education.html">Education PINs</a>
      <a href="electricity.html">Electricity Bill</a>
      <a href="fund-wallet.html">Fund Wallet</a>
      <div id="mobileAuthGroup" style="display: flex; flex-direction: column; gap: 10px; margin-top: 10px;">
        <a href="login.html" class="btn btn-outline" style="text-align: center;">Login</a>
        <a href="register.html" class="btn btn-primary" style="text-align: center;">Create Account</a>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-content">
      <h1>Instant Airtime, Cheap Data & <span>Bill Payments</span></h1>
      <p>Automated VTU platform for cheap SME data bundles, instant airtime top-ups, WAEC/NECO PINs, and electricity bill payments in Nigeria.</p>
      <div class="hero-btns">
        <a href="register.html" id="heroCtaBtn" class="btn btn-primary" style="padding: 14px 28px; font-size: 16px;">Get Started Free &rarr;</a>
        <a href="fund-wallet.html" class="btn btn-outline" style="padding: 14px 28px; font-size: 16px;">Fund Wallet</a>
      </div>
    </div>

    <!-- Quick Action Hub Card -->
    <div class="hero-card-preview">
      <div class="hero-card-header">
        <div>
          <span style="font-size: 12px; color: var(--text-muted); display: block;">AUTOMATED PORTAL</span>
          <strong style="font-size: 18px; color: var(--text-main);">Quick Action Hub</strong>
        </div>
        <span class="badge-live">● 100% Uptime</span>
      </div>

      <div class="quick-service-list">
        <a href="data.html" class="quick-service-item">
          <div class="quick-icon">
            <svg viewBox="0 0 24 24"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/></svg>
          </div>
          <div>
            <strong style="display: block; font-size: 14px;">Cheap Data</strong>
            <span style="font-size: 11px; color: var(--text-muted);">MTN, Airtel, Glo, 9mobile</span>
          </div>
        </a>

        <a href="electricity.html" class="quick-service-item">
          <div class="quick-icon" style="background: rgba(245, 166, 35, 0.2); color: var(--brand-yellow);">
            <svg viewBox="0 0 24 24"><path d="M7 2v11h3v9l7-12h-4l4-8z"/></svg>
          </div>
          <div>
            <strong style="display: block; font-size: 14px;">Electricity</strong>
            <span style="font-size: 11px; color: var(--text-muted);">Prepaid & Postpaid</span>
          </div>
        </a>

        <a href="education.html" class="quick-service-item">
          <div class="quick-icon" style="background: rgba(33, 150, 243, 0.2); color: #2196f3;">
            <svg viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/></svg>
          </div>
          <div>
            <strong style="display: block; font-size: 14px;">Exam PINs</strong>
            <span style="font-size: 11px; color: var(--text-muted);">WAEC, NECO, JAMB</span>
          </div>
        </a>

        <a href="fund-wallet.html" class="quick-service-item">
          <div class="quick-icon" style="background: rgba(156, 39, 176, 0.2); color: #ab47bc;">
            <svg viewBox="0 0 24 24"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8z"/></svg>
          </div>
          <div>
            <strong style="display: block; font-size: 14px;">Auto Wallet</strong>
            <span style="font-size: 11px; color: var(--text-muted);">Virtual Accounts</span>
          </div>
        </a>
      </div>
    </div>
  </section>

  <!-- Live Stats -->
  <section class="stats-section">
    <div class="stats-container">
      <div>
        <div class="stat-number">99.9%</div>
        <div class="stat-label">System Uptime</div>
      </div>
      <div>
        <div class="stat-number">50k+</div>
        <div class="stat-label">Registered Users</div>
      </div>
      <div>
        <div class="stat-number">&lt; 10s</div>
        <div class="stat-label">Delivery Speed</div>
      </div>
      <div>
        <div class="stat-number">24/7</div>
        <div class="stat-label">Customer Support</div>
      </div>
    </div>
  </section>

  <!-- Core Services -->
  <section class="services-section" id="services">
    <div class="section-header">
      <div class="section-subtitle">What We Offer</div>
      <h2 class="section-title">Designed for Speed & Reliability</h2>
    </div>

    <div class="services-grid">
      <!-- Data Bundles -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M12 3C6.95 3 2.55 6.07 0 10.5 2.55 14.93 6.95 18 12 18s9.45-3.07 12-7.5C21.45 6.07 17.05 3 12 3zm0 12c-2.48 0-4.5-2.02-4.5-4.5S9.52 6 12 6s4.5 2.02 4.5 4.5S14.48 15 12 15z"/></svg>
        </div>
        <h3>Automated Data Bundles</h3>
        <p>Buy SME, Direct Corporate, and Gifting data plans at wholesale rates for MTN, Airtel, Glo, and 9mobile.</p>
        <a href="data.html" class="service-link">Buy Data Now &rarr;</a>
      </div>

      <!-- Airtime VTU -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/></svg>
        </div>
        <h3>Airtime Topup</h3>
        <p>Instant airtime recharging with up to 3% discount across all major Nigerian telecommunication networks.</p>
        <a href="airtime.html" class="service-link">Recharge Airtime &rarr;</a>
      </div>

      <!-- Education PINs -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/></svg>
        </div>
        <h3>Education Checker PINs</h3>
        <p>Generate WAEC Result Checker PINs, NECO Tokens, NABTEB PINs, and JAMB UTME Profile Codes instantly.</p>
        <a href="education.html" class="service-link">Get Exam PINs &rarr;</a>
      </div>

      <!-- Electricity Bills -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M7 2v11h3v9l7-12h-4l4-8z"/></svg>
        </div>
        <h3>Electricity Tokens</h3>
        <p>Pay prepaid and postpaid electricity bills for IKEDC, EKEDC, AEDC, IBEDC, KEDCO, PHED, and more with instant token delivery.</p>
        <a href="electricity.html" class="service-link">Pay Utility Bill &rarr;</a>
      </div>

      <!-- Cable TV Subscription -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M21 3H3c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h5v2h8v-2h5c1.1 0 1.99-.9 1.99-2L23 5c0-1.1-.9-2-2-2zm0 14H3V5h18v12z"/></svg>
        </div>
        <h3>Cable TV Subscription</h3>
        <p>Instantly renew your DSTV, GOTV, and Startimes packages with zero extra convenience charges.</p>
        <a href="cable.html" class="service-link">Subscribe Cable TV &rarr;</a>
      </div>

      <!-- Auto Wallet Funding -->
      <div class="service-card">
        <div class="service-icon-wrapper">
          <svg viewBox="0 0 24 24"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8z"/></svg>
        </div>
        <h3>Instant Auto-Wallet</h3>
        <p>Get dedicated Moniepoint or Wema bank virtual accounts to fund your wallet automatically 24/7 in seconds.</p>
        <a href="fund-wallet.html" class="service-link">Fund Wallet Now &rarr;</a>
      </div>
    </div>
  </section>

  <!-- Features Section -->
  <section class="features-section" id="why-us">
    <div class="features-container">
      <div class="section-header">
        <div class="section-subtitle">Why SwiftSub</div>
        <h2 class="section-title">Built For Speed, Security & Convenience</h2>
      </div>

      <div class="features-grid">
        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9z"/></svg>
          </div>
          <div class="feature-text">
            <h4>100% Automated</h4>
            <p>Our API connections directly communicate with service providers for ultra-fast execution.</p>
          </div>
        </div>

        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
          </div>
          <div class="feature-text">
            <h4>Bank-Grade Security</h4>
            <p>Protected by encrypted transaction PIN verification, tokenized sessions, and secure payment channels.</p>
          </div>
        </div>

        <div class="feature-item">
          <div class="feature-icon">
            <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-7 12h-2v-2h2v2zm0-4h-2V6h2v4z"/></svg>
          </div>
          <div class="feature-text">
            <h4>Dedicated Support</h4>
            <p>Reach out to our customer resolution team anytime via WhatsApp or email for instant assistance.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="footer-container">
      <div class="footer-brand">
        <a href="index.html" class="logo">
          <img src="images/logo.jpeg" alt="SwiftSub Logo" class="brand-logo-img">
          Swift<span>Sub</span>
        </a>
        <p>SwiftSub is Nigeria's most reliable VTU automated portal for cheap data, airtime, electricity bills, and result checker PINs.</p>
      </div>

      <div class="footer-col">
        <h5>Quick Links</h5>
        <ul>
          <li><a href="data.html">Buy Data</a></li>
          <li><a href="airtime.html">Buy Airtime</a></li>
          <li><a href="fund-wallet.html">Fund Wallet</a></li>
          <li><a href="education.html">Education PINs</a></li>
          <li><a href="electricity.html">Electricity Bills</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Services</h5>
        <ul>
          <li><a href="data.html">MTN SME Data</a></li>
          <li><a href="data.html">Airtel Data Bundles</a></li>
          <li><a href="education.html">WAEC Result PIN</a></li>
          <li><a href="electricity.html">Ikeja Electric Token</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Account</h5>
        <ul>
          <li><a href="login.html">Sign In</a></li>
          <li><a href="register.html">Register</a></li>
          <li><a href="profile.html">Profile Settings</a></li>
          <li><a href="transactions.html">Transaction History</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; 2026 SwiftSub. All rights reserved.</p>
      <p>Designed for fast & reliable automated VTU services.</p>
    </div>
  </footer>
<script src="config.js"></script>
  <script>
    function toggleMobileMenu() {
      const menu = document.getElementById('mobileMenu');
      menu.classList.toggle('active');
    }

    document.addEventListener('DOMContentLoaded', () => {
      const token = localStorage.getItem('token');
      
      if (token) {
        const navAuthGroup = document.getElementById('navAuthGroup');
        const mobileAuthGroup = document.getElementById('mobileAuthGroup');
        const heroCtaBtn = document.getElementById('heroCtaBtn');

        if (navAuthGroup) {
          navAuthGroup.innerHTML = `<a href="data.html" class="btn btn-primary">Go to Services &rarr;</a>`;
        }

        if (mobileAuthGroup) {
          mobileAuthGroup.innerHTML = `<a href="data.html" class="btn btn-primary" style="text-align: center;">Go to Services &rarr;</a>`;
        }

        if (heroCtaBtn) {
          heroCtaBtn.textContent = 'Go to Services \u2192';
          heroCtaBtn.href = 'data.html';
        }
      }
    });
  </script>
</body>
</html>