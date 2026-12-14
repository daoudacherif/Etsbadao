<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ETS D.A — Tout pour le Bâtiment</title>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;600;700&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

    :root {
      --accent: #1A56C4;
      --accent2: #38A0E8;
      --dark: #0D1A2E;
      --gray: #5A6A8A;
      --gray2: #90A0C0;
      --bg: #EEF3FA;
      --bg2: #E2ECF7;
      --bg3: #D5E5F5;
      --white: #FFFFFF;
    }

    html { scroll-behavior: smooth; }

    body {
      background: var(--bg);
      color: var(--dark);
      font-family: 'Barlow', sans-serif;
      overflow-x: hidden;
    }

    /* ── NAV ── */
    nav {
      position: fixed;
      top: 0; left: 0; right: 0;
      z-index: 100;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.2rem 4rem;
      background: rgba(238,243,250,0.92);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid rgba(26,86,196,0.12);
    }

    .nav-logo {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 2rem;
      letter-spacing: 4px;
      color: var(--accent);
    }
    .nav-logo span { color: var(--accent2); }

    nav ul { list-style: none; display: flex; gap: 2.5rem; }

    nav ul li a {
      text-decoration: none;
      color: var(--gray);
      font-size: 0.78rem;
      font-weight: 600;
      letter-spacing: 2px;
      text-transform: uppercase;
      transition: color 0.3s;
    }
    nav ul li a:hover { color: var(--accent); }

    .nav-cta {
      background: var(--accent) !important;
      color: var(--white) !important;
      padding: 0.5rem 1.4rem;
      border-radius: 2px;
      transition: background 0.3s !important;
    }
    .nav-cta:hover { background: #1444a0 !important; }

    /* ── HERO ── */
    .hero {
      min-height: 100vh;
      position: relative;
      display: grid;
      grid-template-columns: 1fr 1fr;
      align-items: center;
      padding: 8rem 4rem 4rem;
      overflow: hidden;
      background: var(--white);
    }

    .hero-bg {
      position: absolute;
      inset: 0;
      background:
        radial-gradient(ellipse 55% 60% at 85% 50%, rgba(26,86,196,0.07) 0%, transparent 70%),
        radial-gradient(ellipse 40% 50% at 10% 80%, rgba(232,160,32,0.06) 0%, transparent 60%);
    }

    .hero-grid {
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(rgba(26,86,196,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(26,86,196,0.04) 1px, transparent 1px);
      background-size: 60px 60px;
    }

    .hero-content { position: relative; z-index: 2; }

    .hero-tag {
      display: inline-block;
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 4px;
      text-transform: uppercase;
      color: var(--accent);
      border: 1px solid var(--accent);
      padding: 0.3rem 1rem;
      margin-bottom: 2rem;
      animation: fadeUp 0.8s ease forwards;
      opacity: 0;
    }

    .hero-title {
      font-family: 'Barlow Condensed', sans-serif;
      font-size: clamp(4rem, 8vw, 7rem);
      font-weight: 900;
      line-height: 0.9;
      text-transform: uppercase;
      animation: fadeUp 0.8s 0.2s ease forwards;
      opacity: 0;
      color: var(--dark);
    }
    .hero-title .highlight { color: var(--accent); display: block; }
    .hero-title .outline {
      -webkit-text-stroke: 1.5px rgba(26,18,16,0.2);
      color: transparent;
      display: block;
    }

    .hero-sub {
      margin-top: 2rem;
      font-size: 1.05rem;
      color: var(--gray);
      max-width: 420px;
      line-height: 1.7;
      font-weight: 300;
      animation: fadeUp 0.8s 0.4s ease forwards;
      opacity: 0;
    }

    .hero-btns {
      display: flex;
      gap: 1rem;
      margin-top: 3rem;
      animation: fadeUp 0.8s 0.6s ease forwards;
      opacity: 0;
    }

    .btn-primary {
      background: var(--accent);
      color: white;
      padding: 0.9rem 2.2rem;
      font-family: 'Barlow', sans-serif;
      font-weight: 700;
      font-size: 0.85rem;
      letter-spacing: 2px;
      text-transform: uppercase;
      border: none;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      transition: transform 0.2s, background 0.3s;
    }
    .btn-primary:hover { background: #1444a0; transform: translateY(-2px); }

    .btn-outline {
      border: 1.5px solid rgba(26,18,16,0.25);
      color: var(--dark);
      padding: 0.9rem 2.2rem;
      font-family: 'Barlow', sans-serif;
      font-weight: 600;
      font-size: 0.85rem;
      letter-spacing: 2px;
      text-transform: uppercase;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      transition: border-color 0.3s, color 0.3s;
    }
    .btn-outline:hover { border-color: var(--accent); color: var(--accent); }

    /* ── HERO VISUAL ── */
    .hero-visual {
      position: relative;
      z-index: 2;
      display: flex;
      justify-content: center;
      animation: fadeIn 1.2s 0.3s ease forwards;
      opacity: 0;
    }

    .hero-card {
      width: 340px;
      height: 380px;
      background: var(--bg2);
      border: 1px solid rgba(26,86,196,0.15);
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      padding: 2rem;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(26,86,196,0.1), 0 4px 20px rgba(0,0,0,0.06);
    }
    .hero-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--accent), var(--accent2));
    }
    .hero-card-icon {
      position: absolute;
      top: 2rem; right: 2rem;
      width: 80px; height: 80px;
      border: 1px solid rgba(26,86,196,0.2);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      background: var(--white);
    }
    .hero-card-bg-text {
      position: absolute;
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      font-family: 'Bebas Neue', sans-serif;
      font-size: 8rem;
      color: rgba(26,86,196,0.04);
      letter-spacing: 10px;
      white-space: nowrap;
    }
    .hero-card-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      margin-bottom: 1rem;
      font-size: 0.7rem;
      color: var(--accent);
      letter-spacing: 2px;
      text-transform: uppercase;
      font-weight: 700;
    }
    .hero-card-tag::before { content: ''; width: 20px; height: 2px; background: var(--accent); }
    .hero-card h3 {
      font-family: 'Barlow Condensed', sans-serif;
      font-size: 1.8rem;
      font-weight: 900;
      text-transform: uppercase;
      color: var(--dark);
    }
    .hero-card p { font-size: 0.8rem; color: var(--gray); margin-top: 0.4rem; letter-spacing: 1px; }

    /* ── MARQUEE ── */
    .marquee-wrap {
      background: var(--accent);
      padding: 0.8rem 0;
      overflow: hidden;
      white-space: nowrap;
    }
    .marquee-inner {
      display: inline-flex;
      animation: marquee 20s linear infinite;
    }
    .marquee-item {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 1rem;
      letter-spacing: 4px;
      color: rgba(255,255,255,0.9);
      padding: 0 2rem;
    }
    .marquee-sep { color: rgba(255,255,255,0.4); padding: 0 0.5rem; }

    /* ── STATS ── */
    .stats-bar {
      background: var(--dark);
      padding: 1.5rem 4rem;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 1rem;
    }
    .stat-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 0 1rem;
      border-right: 1px solid rgba(255,255,255,0.08);
    }
    .stat-item:last-child { border-right: none; }
    .stat-num {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 2.2rem;
      color: var(--accent2);
      line-height: 1;
    }
    .stat-label {
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
      color: rgba(255,255,255,0.5);
    }

    /* ── SECTION SHARED ── */
    section { padding: 7rem 4rem; }

    .section-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.6rem;
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: var(--accent);
      margin-bottom: 1.2rem;
    }
    .section-tag::before { content: ''; width: 24px; height: 2px; background: var(--accent); }

    .section-title {
      font-family: 'Barlow Condensed', sans-serif;
      font-size: clamp(2.5rem, 5vw, 4rem);
      font-weight: 900;
      text-transform: uppercase;
      line-height: 1;
      margin-bottom: 1.5rem;
      color: var(--dark);
    }

    /* ── PRODUCTS ── */
    .products { background: var(--bg2); }

    .products-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      margin-bottom: 4rem;
    }

    .products-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 2px;
    }

    .product-card {
      background: var(--white);
      padding: 2.5rem 2rem;
      position: relative;
      overflow: hidden;
      transition: transform 0.4s, box-shadow 0.4s;
      cursor: pointer;
      border: 1px solid rgba(0,0,0,0.04);
    }
    .product-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 16px 40px rgba(26,86,196,0.1);
    }
    .product-card::after {
      content: '';
      position: absolute;
      bottom: 0; left: 0;
      width: 0; height: 3px;
      background: var(--accent);
      transition: width 0.4s;
    }
    .product-card:hover::after { width: 100%; }

    .product-icon { font-size: 2.5rem; margin-bottom: 1.5rem; }
    .product-name {
      font-family: 'Barlow Condensed', sans-serif;
      font-size: 1.6rem;
      font-weight: 700;
      text-transform: uppercase;
      margin-bottom: 0.7rem;
      color: var(--dark);
    }
    .product-desc { font-size: 0.85rem; color: var(--gray); line-height: 1.6; }
    .product-arrow {
      position: absolute;
      bottom: 1.5rem; right: 1.5rem;
      font-size: 1.2rem;
      color: var(--accent);
      opacity: 0;
      transform: translateX(-8px);
      transition: opacity 0.3s, transform 0.3s;
    }
    .product-card:hover .product-arrow { opacity: 1; transform: translateX(0); }

    /* ── WHY US ── */
    .why-section { background: var(--white); }
    .why {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6rem;
      align-items: center;
    }
    .why-visual { position: relative; }
    .why-big-text {
      font-family: 'Bebas Neue', sans-serif;
      font-size: clamp(6rem, 12vw, 11rem);
      line-height: 0.85;
      color: transparent;
      -webkit-text-stroke: 1.5px rgba(26,86,196,0.15);
      user-select: none;
      letter-spacing: 4px;
    }
    .why-badge {
      position: absolute;
      bottom: -2rem; right: 0;
      background: var(--accent);
      width: 140px; height: 140px;
      border-radius: 50%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      box-shadow: 0 8px 30px rgba(26,86,196,0.3);
    }
    .why-badge .num { font-family: 'Bebas Neue', sans-serif; font-size: 3rem; color: white; line-height: 1; }
    .why-badge .lbl { font-size: 0.6rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: rgba(255,255,255,0.8); }

    .why-list { display: flex; flex-direction: column; gap: 1.5rem; margin-top: 3rem; }
    .why-item { display: flex; gap: 1.2rem; align-items: flex-start; }
    .why-num { font-family: 'Bebas Neue', sans-serif; font-size: 1.4rem; color: var(--accent); min-width: 2rem; line-height: 1.2; }
    .why-item-title { font-weight: 700; font-size: 0.95rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.3rem; color: var(--dark); }
    .why-item-desc { font-size: 0.85rem; color: var(--gray); line-height: 1.6; }

    /* ── CONTACT ── */
    .contact {
      background: var(--bg2);
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6rem;
      align-items: start;
    }
    .contact-info { display: flex; flex-direction: column; gap: 2rem; margin-top: 2rem; }
    .contact-item { display: flex; gap: 1.2rem; align-items: flex-start; }
    .contact-icon {
      width: 44px; height: 44px;
      background: rgba(26,86,196,0.08);
      border: 1px solid rgba(26,86,196,0.2);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
      flex-shrink: 0;
    }
    .contact-label { font-size: 0.7rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--accent); margin-bottom: 0.3rem; }
    .contact-value { font-size: 0.9rem; color: var(--dark); line-height: 1.6; }

    .contact-form { display: flex; flex-direction: column; gap: 1rem; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .form-group { display: flex; flex-direction: column; gap: 0.4rem; }
    .form-group label { font-size: 0.7rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--gray); }
    .form-group input,
    .form-group textarea,
    .form-group select {
      background: var(--white);
      border: 1.5px solid rgba(0,0,0,0.1);
      color: var(--dark);
      padding: 0.8rem 1rem;
      font-family: 'Barlow', sans-serif;
      font-size: 0.9rem;
      outline: none;
      transition: border-color 0.3s;
      resize: none;
    }
    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus { border-color: var(--accent); }
    .form-group select option { background: var(--white); }

    /* ── FOOTER ── */
    footer {
      background: var(--dark);
      padding: 3rem 4rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .footer-logo { font-family: 'Bebas Neue', sans-serif; font-size: 2.5rem; letter-spacing: 4px; color: var(--accent); }
    .footer-logo span { color: var(--accent2); }
    .footer-tagline { font-size: 0.75rem; color: rgba(255,255,255,0.35); letter-spacing: 2px; text-transform: uppercase; margin-top: 0.2rem; }
    .footer-links { display: flex; gap: 2rem; }
    .footer-links a { font-size: 0.75rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: rgba(255,255,255,0.4); text-decoration: none; transition: color 0.3s; }
    .footer-links a:hover { color: var(--accent2); }
    .footer-copy { font-size: 0.75rem; color: rgba(255,255,255,0.2); }

    /* ── ANIMATIONS ── */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(30px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeIn {
      from { opacity: 0; }
      to   { opacity: 1; }
    }
    @keyframes marquee {
      from { transform: translateX(0); }
      to   { transform: translateX(-50%); }
    }

    /* ── RESPONSIVE ── */
    @media (max-width: 900px) {
      nav { padding: 1rem 1.5rem; }
      nav ul { display: none; }
      nav ul.open {
        display: flex;
        flex-direction: column;
        position: absolute;
        top: 100%;
        left: 0; right: 0;
        background: rgba(238,243,250,0.98);
        backdrop-filter: blur(14px);
        padding: 1.5rem 2rem;
        gap: 0.3rem;
        border-top: 1px solid rgba(26,86,196,0.1);
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        z-index: 99;
      }
      nav ul.open li a {
        display: block;
        padding: 0.7rem 0;
        font-size: 0.9rem;
        border-bottom: 1px solid rgba(26,86,196,0.07);
      }
      nav ul.open li:last-child a { border-bottom: none; }
      .nav-burger {
        display: flex;
        flex-direction: column;
        gap: 5px;
        cursor: pointer;
        padding: 4px;
        background: none;
        border: none;
      }
      .nav-burger span {
        display: block;
        width: 24px;
        height: 2px;
        background: var(--dark);
        border-radius: 2px;
        transition: all 0.3s;
      }
      .nav-burger.active span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
      .nav-burger.active span:nth-child(2) { opacity: 0; }
      .nav-burger.active span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
      .hero { grid-template-columns: 1fr; padding: 7rem 1.5rem 3rem; }
      .hero-visual { display: none; }
      .stats-bar { grid-template-columns: repeat(2, 1fr); padding: 1.5rem; }
      section { padding: 4rem 1.5rem; }
      .products-grid { grid-template-columns: 1fr; gap: 2px; }
      .why, .contact { grid-template-columns: 1fr; gap: 3rem; }
      footer { flex-direction: column; gap: 1.5rem; text-align: center; }
      .footer-links { flex-wrap: wrap; justify-content: center; }
    }
    @media (min-width: 901px) {
      .nav-burger { display: none; }
    }
  </style>
</head>
<body>

  <!-- NAV -->
  <nav style="position:fixed; top:0; left:0; right:0; z-index:100; display:flex; align-items:center; justify-content:space-between; padding:1.2rem 4rem; background:rgba(238,243,250,0.92); backdrop-filter:blur(14px); border-bottom:1px solid rgba(26,86,196,0.12);">
    <div class="nav-logo">ETS<span>D.A</span></div>
    <button class="nav-burger" id="burger" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
    <ul id="nav-links">
      <li><a href="#produits">Produits</a></li>
      <li><a href="#pourquoi">À Propos</a></li>
      <li><a href="#contact">Contact</a></li>
      <li><a href="admin/login.php" style="color:var(--gray); font-size:0.78rem; font-weight:600; letter-spacing:2px; text-transform:uppercase; text-decoration:none; transition:color 0.3s;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--gray)'">👤 Connexion</a></li>
      <li><a href="tel:+224628338989" class="nav-cta">Appeler</a></li>
    </ul>
  </nav>

  <!-- HERO -->
  <section class="hero" id="accueil">
    <div class="hero-bg"></div>
    <div class="hero-grid"></div>
    <div class="hero-content">
      <div class="hero-tag">Coyah · République de Guinée</div>
      <h1 class="hero-title">
        <span class="highlight">Tout Pour</span>
        <span>Le</span>
        <span class="outline">Bâtiment</span>
      </h1>
      <p class="hero-sub">
        ETS D.A est votre partenaire de confiance pour tous vos projets de construction.
        Ciment, tôles, fer à béton, plomberie et bien plus — disponibles à Gomboyah, Coyah.
      </p>
      <div class="hero-btns">
        <a href="#produits" class="btn-primary">Voir nos produits</a>
        <a href="#contact" class="btn-outline">Nous contacter</a>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card">
        <div class="hero-card-bg-text">BTMT</div>
        <div class="hero-card-icon">🏗️</div>
        <div class="hero-card-tag">Commerce Général</div>
        <h3>ETS D.A</h3>
        <p>Spécialiste du matériau de construction depuis Gomboyah</p>
      </div>
    </div>
  </section>

  <!-- MARQUEE -->
  <div class="marquee-wrap">
    <div class="marquee-inner">
      <span class="marquee-item">CIMENT</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">TÔLES</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">FER À BÉTON</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">ISOREL</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">PLOMBERIE</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">CARREAUX</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">CONTRE-PLAQUÉ</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">PEINTURE</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">CIMENT</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">TÔLES</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">FER À BÉTON</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">ISOREL</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">PLOMBERIE</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">CARREAUX</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">CONTRE-PLAQUÉ</span><span class="marquee-sep">✦</span>
      <span class="marquee-item">PEINTURE</span><span class="marquee-sep">✦</span>
    </div>
  </div>

  <!-- STATS -->
  <div class="stats-bar">
    <div class="stat-item">
      <div><div class="stat-num">10+</div><div class="stat-label">Produits disponibles</div></div>
    </div>
    <div class="stat-item">
      <div><div class="stat-num">24/7</div><div class="stat-label">Service WhatsApp</div></div>
    </div>
    <div class="stat-item">
      <div><div class="stat-num">100%</div><div class="stat-label">Qualité garantie</div></div>
    </div>
    <div class="stat-item">
      <div><div class="stat-num">GNF</div><div class="stat-label">Prix compétitifs</div></div>
    </div>
  </div>

  <!-- PRODUCTS -->
  <section class="products" id="produits">
    <div class="products-header">
      <div>
        <div class="section-tag">Nos Produits</div>
        <h2 class="section-title">Ce que nous<br>proposons</h2>
      </div>
      <p style="color:var(--gray); font-size:0.9rem; max-width:260px; text-align:right; line-height:1.7;">
        Tous les matériaux dont vous avez besoin pour bâtir, rénover ou finir votre projet.
      </p>
    </div>
    <div class="products-grid">
      <div class="product-card">
        <div class="product-icon">🧱</div>
        <div class="product-name">Ciment</div>
        <p class="product-desc">Toutes marques disponibles pour vos fondations, dalles et maçonneries.</p>
        <div class="product-arrow">→</div>
      </div>
      <div class="product-card">
        <div class="product-icon">🏠</div>
        <div class="product-name">Tôles</div>
        <p class="product-desc">Tôles ondulées et planes pour toitures résistantes et durables.</p>
        <div class="product-arrow">→</div>
      </div>
      <div class="product-card">
        <div class="product-icon">⚙️</div>
        <div class="product-name">Fer à Béton</div>
        <p class="product-desc">Barres d'armature de toutes sections pour renforcer vos structures.</p>
        <div class="product-arrow">→</div>
      </div>
      <div class="product-card">
        <div class="product-icon">🪵</div>
        <div class="product-name">Contre-Plaqué & Isorel</div>
        <p class="product-desc">Panneaux de bois pour cloisons, coffrage et aménagements intérieurs.</p>
        <div class="product-arrow">→</div>
      </div>
      <div class="product-card">
        <div class="product-icon">🚿</div>
        <div class="product-name">Plomberie</div>
        <p class="product-desc">Tuyaux, raccords, robinetteries et tout l'équipement sanitaire.</p>
        <div class="product-arrow">→</div>
      </div>
      <div class="product-card">
        <div class="product-icon">🎨</div>
        <div class="product-name">Peinture & Carreaux</div>
        <p class="product-desc">Large choix de peintures et de carreaux pour vos finitions.</p>
        <div class="product-arrow">→</div>
      </div>
    </div>
  </section>

  <!-- WHY US -->
  <section class="why-section" id="pourquoi">
    <div class="why">
      <div class="why-visual">
        <div class="why-big-text">ETS<br>D.A</div>
        <div class="why-badge">
          <div class="num">N°1</div>
          <div class="lbl">À<br>Gomboyah</div>
        </div>
      </div>
      <div>
        <div class="section-tag">Pourquoi Nous</div>
        <h2 class="section-title">Votre partenaire<br>de confiance</h2>
        <p style="color:var(--gray); font-size:0.9rem; line-height:1.7; max-width:480px;">
          Situés en face de l'Usine SODEFA à Gomboyah, nous mettons à votre disposition
          une large gamme de matériaux pour tous vos chantiers.
        </p>
        <div class="why-list">
          <div class="why-item">
            <div class="why-num">01</div>
            <div>
              <div class="why-item-title">Stock Permanent</div>
              <div class="why-item-desc">Nos produits sont disponibles en permanence. Pas de rupture, livraison assurée.</div>
            </div>
          </div>
          <div class="why-item">
            <div class="why-num">02</div>
            <div>
              <div class="why-item-title">Prix Compétitifs</div>
              <div class="why-item-desc">Des tarifs justes et transparents, adaptés aux petits et grands projets.</div>
            </div>
          </div>
          <div class="why-item">
            <div class="why-num">03</div>
            <div>
              <div class="why-item-title">Expertise Locale</div>
              <div class="why-item-desc">Une connaissance du marché guinéen et des besoins réels des bâtisseurs.</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- CONTACT -->
  <section class="contact" id="contact">
    <div>
      <div class="section-tag">Contact</div>
      <h2 class="section-title">Passez commande<br>ou visitez-nous</h2>
      <p style="color:var(--gray); font-size:0.9rem; line-height:1.7; max-width:420px; margin-bottom:1rem;">
        Vous avez un projet ? Contactez-nous par téléphone, WhatsApp, ou rendez-vous directement à notre dépôt à Gomboyah.
      </p>
      <div class="contact-info">
        <div class="contact-item">
          <div class="contact-icon">📍</div>
          <div>
            <div class="contact-label">Adresse</div>
            <div class="contact-value">Gomboyah, en face de l'Usine SODEFA<br>Coyah, République de Guinée</div>
          </div>
        </div>
        <div class="contact-item">
          <div class="contact-icon">📞</div>
          <div>
            <div class="contact-label">Téléphone</div>
            <div class="contact-value">+224 628 33 89 89<br>+224 621 21 77 22<br>+224 628 54 35 83</div>
          </div>
        </div>
        <div class="contact-item">
          <div class="contact-icon">💬</div>
          <div>
            <div class="contact-label">WhatsApp</div>
            <div class="contact-value">+224 621 21 77 22<br>+224 623 62 74 20</div>
          </div>
        </div>
      </div>
    </div>
    <div>
      <div style="background:var(--white); border:1px solid rgba(0,0,0,0.07); padding:2.5rem; box-shadow: 0 8px 30px rgba(0,0,0,0.06);">
        <div style="font-family:'Barlow Condensed',sans-serif; font-size:1.5rem; font-weight:700; text-transform:uppercase; margin-bottom:1.5rem; color:var(--dark);">
          Envoyer un message
        </div>
        <div class="contact-form">
          <div class="form-row">
            <div class="form-group">
              <label>Nom complet</label>
              <input type="text" placeholder="Votre nom"/>
            </div>
            <div class="form-group">
              <label>Téléphone</label>
              <input type="tel" placeholder="+224 ..."/>
            </div>
          </div>
          <div class="form-group">
            <label>Produit souhaité</label>
            <select>
              <option value="">— Sélectionner —</option>
              <option>Ciment</option>
              <option>Tôles</option>
              <option>Fer à Béton</option>
              <option>Contre-Plaqué / Isorel</option>
              <option>Plomberie</option>
              <option>Peinture & Carreaux</option>
              <option>Autre</option>
            </select>
          </div>
          <div class="form-group">
            <label>Message / Quantité</label>
            <textarea rows="4" placeholder="Décrivez votre besoin..."></textarea>
          </div>
          <a href="https://wa.me/224621217722" target="_blank" class="btn-primary" style="text-align:center; margin-top:0.5rem;">
            💬 Envoyer via WhatsApp
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER -->
  <footer>
    <div>
      <div class="footer-logo">ETS<span>D.A</span></div>
      <div class="footer-tagline">Commerce Général — Tout pour le Bâtiment</div>
    </div>
    <div class="footer-links">
      <a href="#accueil">Accueil</a>
      <a href="#produits">Produits</a>
      <a href="#pourquoi">À Propos</a>
      <a href="#contact">Contact</a>
    </div>
    <div class="footer-copy">© 2025 ETS D.A — Gomboyah, Coyah</div>
  </footer>

  <script>
    const burger = document.getElementById('burger');
    const navLinks = document.getElementById('nav-links');
    burger.addEventListener('click', () => {
      const open = navLinks.classList.toggle('open');
      burger.classList.toggle('active', open);
      burger.setAttribute('aria-expanded', open);
    });
    // Close menu when a link is clicked
    navLinks.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => {
        navLinks.classList.remove('open');
        burger.classList.remove('active');
        burger.setAttribute('aria-expanded', false);
      });
    });
  </script>
</body>
</html>