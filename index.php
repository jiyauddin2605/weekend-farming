<?php
$pageTitle = 'Home';
require_once 'includes/config.php';

$activities = $conn->query("
    SELECT a.*, f.farm_name, f.location as farm_location, u.full_name as farmer_name
    FROM activities a
    JOIN farms f ON a.farm_id = f.id
    JOIN users u ON a.farmer_id = u.id
    WHERE a.is_active=1 AND a.activity_date >= CURDATE()
    ORDER BY a.activity_date ASC LIMIT 6
");

$stories = $conn->query("
    SELECT fb.*, u.full_name, u.profile_pic, f.farm_name, a.title as activity_title
    FROM feedback fb
    JOIN users u ON fb.user_id = u.id
    JOIN farms f ON fb.farm_id = f.id
    JOIN activities a ON fb.activity_id = a.id
    WHERE fb.is_published = 1
    ORDER BY fb.created_at DESC LIMIT 3
");

$activityEmoji = ['planting'=>'🌱','harvesting'=>'🌾','irrigation'=>'💧','livestock'=>'🐄','general'=>'🚜'];

require_once 'includes/header.php';
?>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300;1,400&display=swap" rel="stylesheet">
<style>
/* ============================
   HERO VIDEO SECTION
   ============================ */
.hero-video-section{position:relative;min-height:100vh;display:flex;align-items:center;overflow:hidden;background:#0a2410;}
.video-bg-wrapper{position:absolute;inset:0;z-index:0;overflow:hidden;pointer-events:none;}
#ytPlayer{position:absolute;top:50%;left:50%;width:177.78vh;height:100vh;min-width:100%;min-height:56.25vw;transform:translate(-50%,-50%);border:none;}
.video-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(8,28,12,.85) 0%,rgba(18,62,28,.68) 50%,rgba(8,28,12,.82) 100%);z-index:1;}
.video-overlay::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 30% 50%,rgba(76,175,112,.1) 0%,transparent 70%);}
.hero-content{position:relative;z-index:2;padding:130px 0 90px;}

/* Typewriter */
.hero-main-title{font-family:'Playfair Display',serif;font-size:clamp(2.5rem,6.2vw,5rem);font-weight:900;color:#fff;line-height:1.08;letter-spacing:-1px;min-height:3.5em;}
.hero-main-title .tw-line{display:block;}
.hero-main-title .tw-line.accent{color:#7dd97b;font-style:italic;}
.tw-cursor{display:inline-block;width:3px;height:.85em;background:#7dd97b;margin-left:3px;vertical-align:middle;animation:blink .75s step-end infinite;}
@keyframes blink{50%{opacity:0;}}

.hero-sub{font-family:'Cormorant Garamond',serif;font-style:italic;font-size:clamp(1rem,2vw,1.3rem);color:rgba(255,255,255,.82);max-width:560px;line-height:1.75;margin:24px 0 36px;opacity:0;transform:translateY(20px);transition:opacity .8s ease 2s,transform .8s ease 2s;}
.hero-sub.vis{opacity:1;transform:translateY(0);}

.hero-pills{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:36px;opacity:0;transform:translateY(18px);transition:opacity .8s ease 2.4s,transform .8s ease 2.4s;}
.hero-pills.vis{opacity:1;transform:translateY(0);}
.h-pill{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(8px);color:#fff;padding:7px 16px;border-radius:50px;font-size:.82rem;font-weight:500;}

.hero-btns{display:flex;gap:14px;flex-wrap:wrap;opacity:0;transform:translateY(18px);transition:opacity .8s ease 2.7s,transform .8s ease 2.7s;}
.hero-btns.vis{opacity:1;transform:translateY(0);}

.btn-hp{background:linear-gradient(135deg,#2d8f48,#1a5c2a);color:#fff!important;border:none;padding:14px 32px;border-radius:50px;font-weight:600;font-size:.95rem;text-decoration:none!important;display:inline-flex;align-items:center;gap:8px;transition:all .3s;box-shadow:0 4px 20px rgba(45,143,72,.4);}
.btn-hp:hover{transform:translateY(-3px);box-shadow:0 10px 32px rgba(45,143,72,.55);}
.btn-ho{background:rgba(255,255,255,.08);color:#fff!important;border:1.5px solid rgba(255,255,255,.42);backdrop-filter:blur(8px);padding:13px 28px;border-radius:50px;font-weight:500;font-size:.95rem;text-decoration:none!important;display:inline-flex;align-items:center;gap:8px;transition:all .3s;}
.btn-ho:hover{background:rgba(255,255,255,.18);transform:translateY(-2px);}

.hero-stats-bar{display:flex;gap:36px;flex-wrap:wrap;margin-top:52px;padding-top:28px;border-top:1px solid rgba(255,255,255,.15);opacity:0;transition:opacity 1s ease 3s;}
.hero-stats-bar.vis{opacity:1;}
.hst-num{font-family:'Playfair Display',serif;font-size:2.1rem;font-weight:900;color:#7dd97b;line-height:1;}
.hst-lbl{font-size:.73rem;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:1.5px;margin-top:4px;}

/* Floating side cards */
.hero-floats{position:relative;height:520px;opacity:0;transition:opacity 1s ease 1.2s;}
.hero-floats.vis{opacity:1;}
.fc{position:absolute;background:rgba(255,255,255,.1);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.18);border-radius:20px;padding:20px 22px;color:#fff;}
.fc-ico{font-size:1.8rem;margin-bottom:8px;}
.fc-ttl{font-weight:700;font-size:.92rem;}
.fc-sub{font-size:.77rem;color:rgba(255,255,255,.7);margin-top:2px;}
.fc:nth-child(1){top:30px;left:10px;width:220px;animation:flt 4s ease-in-out infinite;}
.fc:nth-child(2){top:0;right:20px;width:178px;animation:flt 4s ease-in-out infinite 1.1s;}
.fc:nth-child(3){bottom:70px;left:30px;width:195px;animation:flt 4s ease-in-out infinite .7s;}
.fc:nth-child(4){bottom:30px;right:0;width:165px;animation:flt 4s ease-in-out infinite 1.8s;}
@keyframes flt{0%,100%{transform:translateY(0);}50%{transform:translateY(-12px);}}

/* Scroll indicator */
.scroll-ind{position:absolute;bottom:30px;left:50%;transform:translateX(-50%);z-index:2;display:flex;flex-direction:column;align-items:center;gap:6px;color:rgba(255,255,255,.5);font-size:.72rem;letter-spacing:2px;text-transform:uppercase;animation:fadeInUp 1s ease 3.2s both;}
.scroll-mouse{width:22px;height:36px;border:2px solid rgba(255,255,255,.38);border-radius:11px;position:relative;}
.scroll-mouse::after{content:'';position:absolute;top:5px;left:50%;transform:translateX(-50%);width:3px;height:7px;background:rgba(255,255,255,.6);border-radius:2px;animation:sdot 1.8s ease-in-out infinite;}
@keyframes sdot{0%,100%{top:5px;opacity:1;}60%{top:18px;opacity:0;}}


/* ============================
   TICKER
   ============================ */
.ticker-strip{background:linear-gradient(135deg,#1a5c2a,#2d8f48);padding:13px 0;overflow:hidden;white-space:nowrap;}
.ticker-inner{display:inline-flex;gap:56px;animation:ticker 28s linear infinite;}
.ticker-inner span{color:rgba(255,255,255,.88);font-size:.8rem;font-weight:500;letter-spacing:1px;text-transform:uppercase;display:inline-flex;align-items:center;gap:8px;}
.ticker-inner span::before{content:'✦';color:#7dd97b;}
@keyframes ticker{0%{transform:translateX(0);}100%{transform:translateX(-50%);}}


/* ============================
   SECTION COMMONS
   ============================ */
.sec-eyebrow{font-size:.76rem;font-weight:700;color:#2d8f48;text-transform:uppercase;letter-spacing:3px;margin-bottom:12px;display:flex;align-items:center;gap:10px;}
.sec-eyebrow::before{content:'';display:inline-block;width:28px;height:2px;background:#2d8f48;}
.sec-heading{font-family:'Playfair Display',serif;font-size:clamp(1.9rem,4vw,2.9rem);font-weight:900;color:#0d3b1e;line-height:1.18;}
.sec-heading em{color:#2d8f48;font-style:italic;}


/* ============================
   ABOUT SECTION
   ============================ */
.about-sec{padding:100px 0;background:#fff;}
.about-img-stack{position:relative;height:500px;}
.aim-main{position:absolute;top:0;left:0;width:74%;height:370px;border-radius:24px;box-shadow:0 20px 60px rgba(0,0,0,.14);background:linear-gradient(135deg,#1a5c2a,#4caf70);display:flex;align-items:center;justify-content:center;font-size:9rem;overflow:hidden;transition:transform .6s;}
.aim-main:hover{transform:scale(1.02) rotate(-1deg);}
.aim-sec{position:absolute;bottom:0;right:0;width:54%;height:255px;border-radius:20px;border:6px solid #fff;box-shadow:0 14px 40px rgba(0,0,0,.16);background:linear-gradient(135deg,#8b5e3c,#d4a017);display:flex;align-items:center;justify-content:center;font-size:6rem;transition:transform .6s;}
.aim-sec:hover{transform:scale(1.03) rotate(1deg);}
.aim-badge{position:absolute;top:48%;left:50%;transform:translate(-50%,-50%);background:linear-gradient(135deg,#1a5c2a,#2d8f48);color:#fff;width:96px;height:96px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Playfair Display',serif;text-align:center;box-shadow:0 8px 30px rgba(26,92,42,.5);z-index:3;border:4px solid #fff;animation:flt 3.5s ease-in-out infinite;line-height:1.2;}
.aim-badge .big{font-size:1.4rem;font-weight:900;}
.aim-badge .sml{font-size:.65rem;opacity:.85;font-weight:400;}

.pill-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px;margin-top:30px;}
.info-pill{display:flex;align-items:center;gap:12px;padding:13px 15px;background:#f0faf4;border-radius:14px;border:1px solid rgba(45,143,72,.12);transition:all .3s;}
.info-pill:hover{background:#e0f5e9;transform:translateY(-2px);box-shadow:0 4px 16px rgba(45,143,72,.15);}
.ip-icon{font-size:1.4rem;flex-shrink:0;}
.ip-ttl{font-weight:700;font-size:.85rem;color:#1a5c2a;}
.ip-sub{font-size:.76rem;color:#888;}


/* ============================
   GALLERY STRIP (Jewellery-style)
   ============================ */
.gallery-sec{padding:80px 0;background:#faf7f0;overflow:hidden;}
.gt-outer{overflow:hidden;position:relative;}
.gt-outer::before,.gt-outer::after{content:'';position:absolute;top:0;bottom:0;width:110px;z-index:2;pointer-events:none;}
.gt-outer::before{left:0;background:linear-gradient(to right,#faf7f0,transparent);}
.gt-outer::after{right:0;background:linear-gradient(to left,#faf7f0,transparent);}
.gt{display:flex;gap:18px;width:max-content;animation:gScroll 32s linear infinite;}
.gt:hover{animation-play-state:paused;}
.gt-rev{animation-direction:reverse;animation-duration:38s;margin-top:18px;}
@keyframes gScroll{0%{transform:translateX(0);}100%{transform:translateX(-50%);}}

.g-card{flex-shrink:0;width:270px;height:330px;border-radius:20px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;cursor:pointer;box-shadow:0 6px 28px rgba(0,0,0,.12);transition:transform .4s ease,box-shadow .4s ease;position:relative;overflow:hidden;}
.g-card:hover{transform:scale(1.05) translateY(-8px);box-shadow:0 20px 52px rgba(0,0,0,.22);}
.g-card::after{content:'';position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.52),rgba(0,0,0,.08));}
.g-card .g-emoji{font-size:5rem;z-index:1;transition:transform .4s;}
.g-card:hover .g-emoji{transform:scale(1.15);}
.g-card .g-name{font-weight:700;font-size:.95rem;color:#fff;z-index:1;letter-spacing:.4px;}
.g-card .g-loc{font-size:.77rem;color:rgba(255,255,255,.75);z-index:1;display:flex;align-items:center;gap:4px;}


/* ============================
   HOW IT WORKS — TIMELINE
   ============================ */
.how-sec{padding:100px 0;background:#fff;}
.tl-wrap{position:relative;display:flex;flex-direction:column;}
.tl-wrap::before{content:'';position:absolute;left:31px;top:0;bottom:0;width:2px;background:linear-gradient(to bottom,#2d8f48,rgba(45,143,72,.1));}
.tl-step{display:flex;gap:26px;align-items:flex-start;padding:30px 0;border-bottom:1px solid rgba(0,0,0,.06);opacity:0;transform:translateX(-28px);transition:opacity .6s ease,transform .6s ease;}
.tl-step.in-v{opacity:1;transform:translateX(0);}
.tl-step:last-child{border-bottom:none;}
.tl-num{width:62px;height:62px;border-radius:50%;background:linear-gradient(135deg,#2d8f48,#1a5c2a);color:#fff;font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:900;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 5px 18px rgba(45,143,72,.35);position:relative;z-index:1;}
.tl-body{padding-top:8px;}
.tl-icon{font-size:1.5rem;margin-bottom:5px;}
.tl-ttl{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:#0d3b1e;margin-bottom:5px;}
.tl-desc{color:#666;font-size:.9rem;line-height:1.72;}


/* ============================
   ACTIVITY CARDS
   ============================ */
.act-sec{padding:100px 0;background:#faf7f0;}
.act-card{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 4px 22px rgba(0,0,0,.07);transition:all .4s cubic-bezier(.25,.8,.25,1);height:100%;}
.act-card:hover{transform:translateY(-10px) rotate(-.4deg);box-shadow:0 22px 60px rgba(0,0,0,.14);}
.act-img{height:205px;display:flex;align-items:center;justify-content:center;font-size:5.5rem;position:relative;overflow:hidden;}
.act-img::after{content:'';position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.28),transparent);}
.act-type-tag{position:absolute;top:12px;left:12px;background:rgba(255,255,255,.18);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.3);color:#fff;padding:3px 12px;border-radius:50px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;z-index:1;}
.act-body{padding:21px;}
.act-ttl{font-family:'Playfair Display',serif;font-size:1.12rem;font-weight:700;color:#0d3b1e;margin-bottom:8px;}
.act-meta{display:flex;flex-direction:column;gap:3px;margin-bottom:13px;}
.act-meta span{font-size:.8rem;color:#777;display:flex;align-items:center;gap:5px;}
.act-meta i{color:#2d8f48;width:13px;flex-shrink:0;}
.act-foot{display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid #f0f0f0;}
.act-price{font-family:'Playfair Display',serif;font-size:1.25rem;font-weight:900;color:#2d8f48;}
.act-price small{font-family:'DM Sans',sans-serif;font-size:.73rem;font-weight:400;color:#aaa;}
.act-slots{font-size:.76rem;background:#f0faf4;color:#2d8f48;padding:3px 11px;border-radius:50px;font-weight:600;}
.btn-act{background:linear-gradient(135deg,#2d8f48,#1a5c2a);color:#fff!important;border:none;padding:12px 20px;border-radius:12px;font-weight:600;font-size:.88rem;text-decoration:none!important;display:flex;align-items:center;justify-content:center;gap:6px;transition:all .3s;margin-top:13px;}
.btn-act:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(45,143,72,.4);}


/* ============================
   WHY JOIN — DARK
   ============================ */
.why-sec{padding:100px 0;background:linear-gradient(155deg,#071810 0%,#1a5c2a 55%,#2d8f48 100%);position:relative;overflow:hidden;}
.why-sec::before{content:'';position:absolute;top:-120px;right:-120px;width:580px;height:580px;border-radius:50%;background:rgba(125,217,123,.05);pointer-events:none;}
.why-feature{display:flex;gap:17px;align-items:flex-start;padding:19px 0;border-bottom:1px solid rgba(255,255,255,.08);opacity:0;transform:translateX(28px);transition:opacity .6s,transform .6s;}
.why-feature.in-v{opacity:1;transform:translateX(0);}
.why-feature:last-child{border-bottom:none;}
.wf-box{width:50px;height:50px;border-radius:13px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.17);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;}
.wf-ttl{font-weight:700;color:#fff;font-size:.95rem;margin-bottom:3px;}
.wf-desc{font-size:.85rem;color:rgba(255,255,255,.7);line-height:1.6;}
.why-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.wg-card{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);backdrop-filter:blur(10px);border-radius:18px;padding:22px 18px;text-align:center;transition:all .3s;}
.wg-card:hover{background:rgba(255,255,255,.12);transform:translateY(-4px);}
.wg-emo{font-size:2.1rem;margin-bottom:8px;}
.wg-ttl{font-family:'Playfair Display',serif;font-size:.95rem;font-weight:700;color:#fff;margin-bottom:3px;}
.wg-desc{font-size:.78rem;color:rgba(255,255,255,.65);line-height:1.5;}


/* ============================
   CHALLENGES DATA
   ============================ */
.chal-sec{padding:100px 0;background:#fff;}
.cbc{padding:22px;background:#faf7f0;border-radius:16px;margin-bottom:14px;transition:all .3s;border:1px solid transparent;}
.cbc:hover{background:#fff;border-color:rgba(45,143,72,.14);box-shadow:0 6px 28px rgba(0,0,0,.07);}
.cbc-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:9px;}
.cbc-lbl{display:flex;align-items:center;gap:9px;font-weight:600;font-size:.92rem;color:#111;}
.cbc-pct{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:#2d8f48;}
.cbc-bar{height:7px;background:#e8f5e9;border-radius:4px;overflow:hidden;}
.cbc-fill{height:100%;background:linear-gradient(to right,#2d8f48,#7dd97b);border-radius:4px;width:0;transition:width 1.3s ease;}
.cbc-desc{margin-top:7px;font-size:.82rem;color:#888;line-height:1.55;}


/* ============================
   STORIES
   ============================ */
.stories-sec{padding:100px 0;background:#faf7f0;}
.st-card{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 4px 22px rgba(0,0,0,.07);transition:all .4s;height:100%;}
.st-card:hover{transform:translateY(-8px);box-shadow:0 20px 50px rgba(0,0,0,.12);}
.st-quote{background:linear-gradient(140deg,#0d3b1e,#2d8f48);padding:30px 26px;position:relative;overflow:hidden;}
.st-quote::before{content:'"';position:absolute;top:-15px;left:12px;font-family:'Playfair Display',serif;font-size:8rem;color:rgba(255,255,255,.08);line-height:1;pointer-events:none;}
.st-stars{color:#fbbf24;font-size:.82rem;margin-bottom:10px;}
.st-text{font-family:'Cormorant Garamond',serif;font-style:italic;font-size:1.05rem;color:rgba(255,255,255,.9);line-height:1.75;position:relative;z-index:1;}
.st-meta{padding:18px 22px 6px;}
.st-author{display:flex;align-items:center;gap:11px;}
.st-author img{width:44px;height:44px;border-radius:50%;object-fit:cover;border:3px solid #f0f0f0;}
.st-name{font-weight:700;font-size:.9rem;color:#111;}
.st-farm{font-size:.76rem;color:#999;}
.st-body{padding:4px 22px 22px;}
.st-tag{display:inline-block;background:#e8f5e9;color:#2d8f48;font-size:.72rem;font-weight:600;padding:3px 11px;border-radius:50px;margin-bottom:8px;}
.st-learn{font-size:.85rem;color:#555;line-height:1.62;}


/* ============================
   CTA
   ============================ */
.cta-sec{padding:100px 0;background:#fff;text-align:center;}
.cta-badge{display:inline-block;background:#e8f5e9;color:#1a5c2a;font-size:.78rem;font-weight:700;padding:7px 18px;border-radius:50px;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:22px;}
.cta-h{font-family:'Playfair Display',serif;font-size:clamp(1.9rem,5vw,3.3rem);font-weight:900;color:#0d3b1e;line-height:1.14;margin-bottom:18px;}
.cta-h em{font-style:italic;color:#2d8f48;}
.cta-desc{font-size:1rem;color:#666;margin-bottom:34px;}
.cta-btns{display:flex;justify-content:center;gap:13px;flex-wrap:wrap;}
.btn-cp{background:linear-gradient(135deg,#2d8f48,#1a5c2a);color:#fff!important;border:none;padding:14px 34px;border-radius:50px;font-weight:700;font-size:.94rem;text-decoration:none!important;display:inline-flex;align-items:center;gap:8px;transition:all .3s;box-shadow:0 6px 22px rgba(45,143,72,.38);}
.btn-cp:hover{transform:translateY(-3px);box-shadow:0 12px 36px rgba(45,143,72,.5);}
.btn-co{border:2px solid #2d8f48;color:#2d8f48!important;background:transparent;padding:12px 30px;border-radius:50px;font-weight:600;font-size:.94rem;text-decoration:none!important;display:inline-flex;align-items:center;gap:8px;transition:all .3s;}
.btn-co:hover{background:#2d8f48;color:#fff!important;transform:translateY(-2px);}


/* ============================
   SCROLL REVEAL
   ============================ */
.reveal{opacity:0;transform:translateY(38px);transition:opacity .7s ease,transform .7s ease;}
.reveal.in-v{opacity:1;transform:translateY(0);}
.rev-d1{transition-delay:.12s;}
.rev-d2{transition-delay:.24s;}
.rev-d3{transition-delay:.36s;}

@keyframes fadeInUp{from{opacity:0;transform:translateY(25px);}to{opacity:1;transform:translateY(0);}}

@media(max-width:768px){
.hero-floats{display:none!important;}
.about-img-stack{height:320px;margin-bottom:20px;}
.aim-main{width:84%;height:255px;}
.aim-sec{width:62%;height:178px;}
.pill-grid{grid-template-columns:1fr;}
.hero-stats-bar{gap:20px;}
.why-grid{grid-template-columns:1fr 1fr;}
}
</style>


<!-- ── HERO ── -->
<section class="hero-video-section" id="hero">
  <div class="video-bg-wrapper"><div id="ytPlayer"></div></div>
  <div class="video-overlay"></div>

  <div class="container hero-content">
    <div class="row align-items-center">
      <div class="col-lg-7">

        <div class="hero-pills" id="heroPills">
          <span class="h-pill">🌾 Andhra Pradesh Farms</span>
          <span class="h-pill">🌱 Real Farming Life</span>
          <span class="h-pill">🤝 Support Farmers</span>
        </div>

        <h1 class="hero-main-title">
          <span class="tw-line" id="twLine1"></span>
          <span class="tw-line accent" id="twLine2"></span>
          <span class="tw-line" id="twLine3"><span class="tw-cursor" id="twCursor"></span></span>
        </h1>

        <p class="hero-sub" id="heroSub">
          Book farm visits, learn agriculture, interact with farmers,<br>
          and understand real rural challenges — every weekend.
        </p>

        <div class="hero-btns" id="heroBtns">
          <a href="discover.php"   class="btn-hp"><i class="fas fa-compass"></i> Discover Farms</a>
          <a href="activities.php" class="btn-ho"><i class="fas fa-seedling"></i> Activities</a>
          <?php if(!isLoggedIn()):?><a href="register.php" class="btn-ho"><i class="fas fa-user-plus"></i> Join Free</a><?php endif;?>
        </div>

        <div class="hero-stats-bar" id="heroStats">
          <div class="hst-item">
            <div class="hst-num" data-target="50"   data-suffix="+">0+</div>
            <div class="hst-lbl">Active Farms</div>
          </div>
          <div class="hst-item">
            <div class="hst-num" data-target="1200" data-suffix="+">0+</div>
            <div class="hst-lbl">Happy Visitors</div>
          </div>
          <div class="hst-item">
            <div class="hst-num" data-target="6"    data-suffix=" Districts">0</div>
            <div class="hst-lbl">AP Districts</div>
          </div>
          <div class="hst-item">
            <div class="hst-num" data-target="98"   data-suffix="%">0%</div>
            <div class="hst-lbl">Satisfaction</div>
          </div>
        </div>
      </div>

      <div class="col-lg-5 d-none d-lg-block">
        <div class="hero-floats" id="heroFloats">
          <div class="fc"><div class="fc-ico">🌾</div><div class="fc-ttl">Rice Planting Today</div><div class="fc-sub">Ravi Farm · Guntur, AP</div><div style="color:#7dd97b;font-size:.78rem;margin-top:6px;">✓ 3 slots open</div></div>
          <div class="fc"><div class="fc-ico">📍</div><div class="fc-ttl">12 Farms Nearby</div><div class="fc-sub">Within 50 km</div></div>
          <div class="fc"><div class="fc-ico">⭐</div><div class="fc-ttl">Rated 4.9 / 5</div><div class="fc-sub">1,200+ reviews</div></div>
          <div class="fc"><div class="fc-ico">🚜</div><div class="fc-ttl">Weekend Ready</div><div class="fc-sub">Book in 2 min</div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="scroll-ind">
    <div class="scroll-mouse"></div>
    <span>Scroll</span>
  </div>
</section>


<!-- ── TICKER ── -->
<div class="ticker-strip">
  <div class="ticker-inner">
    <?php $ticks=['Rice Planting','Vegetable Harvest','Cotton Field Walk','Groundnut Workshop','Irrigation Tour','Livestock Care','Organic Farming','Paddy Transplanting','Sugarcane Harvest','Soil Health Workshop','Rice Planting','Vegetable Harvest','Cotton Field Walk','Groundnut Workshop','Irrigation Tour','Livestock Care','Organic Farming','Paddy Transplanting','Sugarcane Harvest','Soil Health Workshop'];
    foreach($ticks as $t) echo "<span>$t</span>"; ?>
  </div>
</div>


<!-- ── ABOUT ── -->
<section class="about-sec">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <div class="about-img-stack">
          <div class="aim-main">🌾</div>
          <div class="aim-sec">🌱</div>
          <div class="aim-badge"><span class="big">15+</span><span class="sml">Years of<br>Farming</span></div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="reveal">
          <div class="sec-eyebrow">About Weekend Farming</div>
          <h2 class="sec-heading">Reconnect With the Roots<br><em>That Feed Our Nation</em></h2>
          <p style="color:#555;font-family:'Cormorant Garamond',serif;font-size:1.12rem;line-height:1.9;margin-top:18px;">
            India has over 140 million farmers who wake before sunrise, battle unpredictable rains,
            negotiate unfair prices, and still manage to feed 1.4 billion people. Most city dwellers
            have never seen a paddy field, never held a plough, never felt the soil between their fingers.
          </p>
          <p style="color:#555;font-family:'Cormorant Garamond',serif;font-size:1.12rem;line-height:1.9;margin-top:14px;">
            <strong>Weekend Farming</strong> bridges this gap. We connect city people with real working farms —
            genuine hands-on experiences. Book a slot, travel to the farm, work alongside the farmer,
            and understand the real story behind every meal on your plate.
          </p>
        </div>
        <div class="pill-grid reveal rev-d1">
          <?php $pills=[['🌱','Learn Real Skills','Planting, harvesting, irrigation'],['🤝','Meet Real Farmers','Stories, struggles, wisdom'],['🗺️','GPS Navigation','Door-to-farm directions'],['📊','Impact Data','Collected & published'],['✅','Verified Farms','All screened & approved'],['🔔','Live Notifications','Booking updates instantly']];
          foreach($pills as $p): ?>
          <div class="info-pill">
            <div class="ip-icon"><?php echo $p[0];?></div>
            <div><div class="ip-ttl"><?php echo $p[1];?></div><div class="ip-sub"><?php echo $p[2];?></div></div>
          </div>
          <?php endforeach;?>
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ── GALLERY STRIP (Jewellery-style) ── -->
<section class="gallery-sec">
  <div class="container mb-5">
    <div class="text-center reveal">
      <div class="sec-eyebrow" style="justify-content:center;">Farm Gallery</div>
      <h2 class="sec-heading" style="font-size:clamp(1.8rem,4vw,2.7rem);">A Glimpse Into Farm Life</h2>
      <p style="color:#888;max-width:480px;margin:8px auto 0;font-size:.93rem;">Scroll through real farming moments across Andhra Pradesh partner farms</p>
    </div>
  </div>
  <!-- Row 1 -->
  <div class="gt-outer">
    <div class="gt" id="gRow1">
      <?php
      $row1=[['🌾','Rice Fields','Guntur AP','#1a5c2a','#3a9f5c'],['🌱','Seedling Nursery','Krishna Dist','#2d4a1e','#4a8a3c'],['💧','Drip Irrigation','Vijayawada','#1a3a5c','#2d6a9f'],['🚜','Tractor Work','Kurnool AP','#5c3a1a','#9f6a2d'],['🌿','Organic Garden','Nellore AP','#1e4a2d','#3a8f5c'],['🌽','Maize Harvest','Prakasam','#5c4a1a','#9f7a2d'],['🐄','Cattle Farm','Anantapur','#4a2d1e','#8f5a3c'],['🥬','Leafy Greens','Chittoor AP','#2a4a1a','#4f8f2d']];
      $all1=array_merge($row1,$row1);
      foreach($all1 as $g): ?>
      <div class="g-card" style="background:linear-gradient(135deg,<?php echo $g[3];?>,<?php echo $g[4];?>);">
        <div class="g-emoji"><?php echo $g[0];?></div>
        <div class="g-name"><?php echo $g[1];?></div>
        <div class="g-loc"><i class="fas fa-map-marker-alt"></i><?php echo $g[2];?></div>
      </div>
      <?php endforeach;?>
    </div>
  </div>
  <!-- Row 2 reversed -->
  <div class="gt-outer">
    <div class="gt gt-rev" id="gRow2">
      <?php
      $row2=[['🌺','Flower Farming','Guntur AP','#4a1a3a','#8f2d6a'],['🫘','Groundnut Fields','Kurnool','#3a2d1a','#7a5c2d'],['🍅','Tomato Farm','Chittoor','#5a1a1a','#a03030'],['🥜','Peanut Drying','Kadapa AP','#3a1a1a','#7a3c1a'],['🌿','Herb Garden','Vizag AP','#1a3a1e','#2d7a3c'],['🐓','Poultry Visit','Nellore','#3a3a1a','#7a7a2d'],['🌻','Sunflower Farm','Anantapur','#4a3a1a','#9f7a1a'],['🌾','Paddy Harvest','Krishna','#1a4a2d','#2d8f5c']];
      $all2=array_merge($row2,$row2);
      foreach($all2 as $g): ?>
      <div class="g-card" style="background:linear-gradient(135deg,<?php echo $g[3];?>,<?php echo $g[4];?>);">
        <div class="g-emoji"><?php echo $g[0];?></div>
        <div class="g-name"><?php echo $g[1];?></div>
        <div class="g-loc"><i class="fas fa-map-marker-alt"></i><?php echo $g[2];?></div>
      </div>
      <?php endforeach;?>
    </div>
  </div>
</section>


<!-- ── HOW IT WORKS ── -->
<section class="how-sec">
  <div class="container">
    <div class="row align-items-start g-5">
      <div class="col-lg-4 reveal">
        <div class="sec-eyebrow">Simple Process</div>
        <h2 class="sec-heading">From City to Farm<br><em>in 5 Steps</em></h2>
        <p style="color:#777;font-size:.93rem;line-height:1.8;margin-top:16px;">Discover, book, get approved, navigate with Google Maps, then farm, learn and share your story — all in one seamless platform.</p>
        <a href="register.php" class="btn-cp mt-4" style="display:inline-flex;">Start Your Journey <i class="fas fa-arrow-right"></i></a>
      </div>
      <div class="col-lg-8">
        <div class="tl-wrap">
          <?php $steps=[['🔍','Discover Farms & Activities','Browse verified farms across AP. Filter by location, activity type, date and price. Read farmer bios before deciding.'],['📅','Book Your Slot','Choose an activity, select participants and submit. The farmer gets an instant notification.'],['✅','Farmer Approves or Rejects','The farmer reviews and responds with a note. You receive a real-time notification of the outcome.'],['🗺️','Navigate to the Farm','Once approved, get door-to-gate Google Maps directions — driving, walking or transit — from your exact location.'],['💬','Participate, Learn & Share','Work alongside the farmer, witness real challenges, then submit feedback that becomes a published community story.']];
          foreach($steps as $i=>$s): ?>
          <div class="tl-step" style="transition-delay:<?php echo $i*.11;?>s;">
            <div class="tl-num"><?php echo $i+1;?></div>
            <div class="tl-body">
              <div class="tl-icon"><?php echo $s[0];?></div>
              <div class="tl-ttl"><?php echo $s[1];?></div>
              <div class="tl-desc"><?php echo $s[2];?></div>
            </div>
          </div>
          <?php endforeach;?>
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ── ACTIVITIES ── -->
<section class="act-sec">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-5">
      <div class="reveal">
        <div class="sec-eyebrow">Upcoming</div>
        <h2 class="sec-heading" style="font-size:clamp(1.8rem,4vw,2.7rem);">Farm Activities This Week</h2>
      </div>
      <a href="activities.php" class="btn-co reveal">View All <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-4">
      <?php if($activities&&$activities->num_rows>0):
        $bgMap=['planting'=>'#1a5c2a,#4caf70','harvesting'=>'#5c4a1a,#c49a2d','irrigation'=>'#1a3a5c,#2d6a9f','livestock'=>'#4a1a1a,#8f3a2d','general'=>'#2d1a5c,#5a3a9f'];
        $cnt=0;
        while($act=$activities->fetch_assoc()):
          if($cnt++>=6)break;
          $em=$activityEmoji[$act['activity_type']]??'🌾';
          $bg=$bgMap[$act['activity_type']]??'#1a5c2a,#4caf70';
      ?>
      <div class="col-md-6 col-lg-4 reveal" style="transition-delay:<?php echo($cnt-1)*.09;?>s;">
        <div class="act-card">
          <div class="act-img" style="background:linear-gradient(135deg,<?php echo $bg;?>);">
            <span style="z-index:1;position:relative;"><?php echo $em;?></span>
            <div class="act-type-tag"><?php echo ucfirst($act['activity_type']);?></div>
          </div>
          <div class="act-body">
            <div class="act-ttl"><?php echo htmlspecialchars($act['title']);?></div>
            <div class="act-meta">
              <span><i class="fas fa-leaf"></i><?php echo htmlspecialchars($act['farm_name']);?></span>
              <span><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($act['farm_location']);?></span>
              <span><i class="fas fa-calendar"></i><?php echo date('D, M d Y',strtotime($act['activity_date']));?></span>
              <span><i class="fas fa-clock"></i><?php echo date('h:i A',strtotime($act['start_time']));?> – <?php echo date('h:i A',strtotime($act['end_time']));?></span>
              <span><i class="fas fa-users"></i><?php echo $act['available_slots'];?> of <?php echo $act['max_slots'];?> slots remaining</span>
            </div>
            <div class="act-foot">
              <div class="act-price">₹<?php echo number_format($act['price'],0);?><small> /person</small></div>
              <span class="act-slots"><?php echo $act['available_slots'];?> left</span>
            </div>
            <a href="activity-detail.php?id=<?php echo $act['id'];?>" class="btn-act">Book Now <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
      <?php endwhile; else:?>
      <div class="col-12 text-center py-5"><div style="font-size:5rem;">🌱</div><h5 class="mt-3 text-muted">No activities yet — check back soon!</h5></div>
      <?php endif;?>
    </div>
  </div>
</section>


<!-- ── WHY JOIN ── -->
<section class="why-sec">
  <div class="container" style="position:relative;z-index:1;">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <div class="sec-eyebrow" style="color:#7dd97b;">Why It Matters</div>
        <h2 class="sec-heading" style="color:#fff;margin-bottom:10px;">Understanding Farmers<br><em>Changes Everything</em></h2>
        <p style="color:rgba(255,255,255,.75);font-family:'Cormorant Garamond',serif;font-size:1.08rem;font-style:italic;margin-bottom:28px;line-height:1.8;">"When you work alongside a farmer for a day, you understand why every grain of rice matters."</p>
        <?php $features=[['🌾','Learn Forgotten Skills','Traditional techniques that have sustained India for centuries — transplanting, hand-weeding, organic composting.'],['💧','Witness Water Struggles','Experience why water management is the single biggest challenge facing Indian agriculture today.'],['💰','Understand Fair Value','After a day of farming, you\'ll never look at vegetable prices the same way.'],['📊','Contribute to Research','Your feedback becomes part of a database used to advocate for better farming policies.'],['🤝','Build Human Connections','City-farmer relationships built here have led to direct-sale networks and lifelong friendships.']];
        foreach($features as $f):?>
        <div class="why-feature">
          <div class="wf-box"><?php echo $f[0];?></div>
          <div><div class="wf-ttl"><?php echo $f[1];?></div><div class="wf-desc"><?php echo $f[2];?></div></div>
        </div>
        <?php endforeach;?>
      </div>
      <div class="col-lg-6 reveal">
        <div class="why-grid">
          <?php $wg=[['🌱','Plant Seeds','Prepare soil, sow seeds, feel the patience farming demands'],['🌾','Harvest Crops','Join real harvest sessions — understand the backbreaking effort'],['💧','Water Management','Walk drip lines, understand water scarcity on the ground'],['🐄','Livestock Care','Feed cattle, collect eggs, learn dairy and poultry realities'],['🧑‍🌾','Farmer Stories','Sit with farmers, hear dreams and frustrations first-hand'],['📱','Share Learnings','Document experience, collect data, post your story']];
          foreach($wg as $c):?>
          <div class="wg-card"><div class="wg-emo"><?php echo $c[0];?></div><div class="wg-ttl"><?php echo $c[1];?></div><div class="wg-desc"><?php echo $c[2];?></div></div>
          <?php endforeach;?>
        </div>
      </div>
    </div>
  </div>
</section>


<!-- ── FARMER CHALLENGES ── -->
<section class="chal-sec">
  <div class="container">
    <div class="row align-items-start g-5">
      <div class="col-lg-5 reveal">
        <div class="sec-eyebrow">Data Collected</div>
        <h2 class="sec-heading">Real Challenges<br>Farmers Face Daily</h2>
        <p style="color:#777;font-size:.93rem;line-height:1.8;margin-top:16px;">Every visitor fills our detailed feedback form — including farmer struggles witnessed. This ground-level data grows every weekend into a powerful advocacy resource.</p>
        <div class="mt-4 p-4 rounded-3" style="background:#f0faf4;border:1px solid rgba(45,143,72,.14);">
          <div class="d-flex gap-3 align-items-center mb-2">
            <span style="font-size:1.9rem;">📊</span>
            <div><div class="fw-bold" style="color:#1a5c2a;">Visitor-Collected Field Data</div><div style="font-size:.8rem;color:#888;">Based on post-visit feedback forms</div></div>
          </div>
          <p style="font-size:.85rem;color:#666;margin:0;">Shared publicly to help researchers, journalists and policymakers understand what farmers face every season.</p>
        </div>
        <a href="stories.php" class="btn-co mt-4" style="display:inline-flex;">Read All Stories <i class="fas fa-arrow-right"></i></a>
      </div>
      <div class="col-lg-7">
        <?php $challenges=[['💧','Water Scarcity & Drought',76,'Irregular rainfall and failed irrigation schemes leave crops to wither, destroying entire seasons.'],['💰','Unfair Market Prices',83,'Middlemen capture most profit. Farmers often sell below cost of production.'],['🏦','Debt & High-Interest Loans',71,'Forced to borrow for seeds and fertilizers, many farmers enter cycles of debt they can never escape.'],['🌡️','Climate Unpredictability',68,'Erratic monsoons and extreme heat events are destroying decades-old farming calendars.'],['👷','Farm Labour Shortage',59,'Young people leaving villages has created acute seasonal labour shortages at critical harvest times.'],['🦟','Pest & Disease Outbreaks',54,'Without extension services, farmers struggle to control new pest invasions and diseases.']];
        foreach($challenges as $c):?>
        <div class="cbc reveal">
          <div class="cbc-top"><div class="cbc-lbl"><span style="font-size:1.2rem;"><?php echo $c[0];?></span><?php echo $c[1];?></div><div class="cbc-pct"><?php echo $c[2];?>%</div></div>
          <div class="cbc-bar"><div class="cbc-fill" data-width="<?php echo $c[2];?>"></div></div>
          <div class="cbc-desc"><?php echo $c[3];?></div>
        </div>
        <?php endforeach;?>
      </div>
    </div>
  </div>
</section>


<!-- ── STORIES ── -->
<?php if($stories&&$stories->num_rows>0):?>
<section class="stories-sec">
  <div class="container">
    <div class="text-center mb-5 reveal">
      <div class="sec-eyebrow" style="justify-content:center;">Community</div>
      <h2 class="sec-heading" style="font-size:clamp(1.8rem,4vw,2.7rem);">Real Stories from Real Visitors</h2>
      <p style="color:#888;max-width:480px;margin:10px auto 0;font-size:.93rem;">Published experiences from people who visited farms and witnessed farming life first-hand</p>
    </div>
    <div class="row g-4">
      <?php $sc=0; while($s=$stories->fetch_assoc()): $sc++;?>
      <div class="col-md-4 reveal" style="transition-delay:<?php echo($sc-1)*.12;?>s;">
        <div class="st-card h-100">
          <div class="st-quote">
            <div class="st-stars"><?php for($i=0;$i<5;$i++) echo $i<$s['rating']?'★':'☆';?></div>
            <p class="st-text">"<?php echo substr(htmlspecialchars($s['experience']),0,200).'...';?>"</p>
          </div>
          <div class="st-meta">
            <div class="st-author">
              <img src="<?php echo SITE_URL.'/'.($s['profile_pic']??'images/default-avatar.png');?>" alt="">
              <div><div class="st-name"><?php echo htmlspecialchars($s['full_name']);?></div><div class="st-farm">Visited <?php echo htmlspecialchars($s['farm_name']);?></div></div>
            </div>
          </div>
          <div class="st-body">
            <span class="st-tag"><?php echo htmlspecialchars($s['activity_title']);?></span>
            <?php if($s['challenges_learned']):?>
            <p class="st-learn"><strong>🎓 Learned:</strong> <?php echo htmlspecialchars(substr($s['challenges_learned'],0,150)).'...';?></p>
            <?php endif;?>
          </div>
        </div>
      </div>
      <?php endwhile;?>
    </div>
    <div class="text-center mt-5 reveal">
      <a href="stories.php" class="btn-co">Read All Stories <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
  </div>
</section>
<?php endif;?>


<!-- ── CTA ── -->
<?php if(!isLoggedIn()):?>
<section class="cta-sec">
  <div class="container">
    <div style="max-width:700px;margin:0 auto;" class="reveal">
      <div class="cta-badge">🌿 Join the Movement</div>
      <h2 class="cta-h">Ready to Get Your Hands<br><em>in the Soil?</em></h2>
      <p class="cta-desc">Join thousands of city dwellers discovering the true cost of food, the dignity of farming, and the joy of working with the earth.</p>
      <div class="cta-btns">
        <a href="register.php"              class="btn-cp"><i class="fas fa-user-plus"></i> Register as Visitor</a>
        <a href="register.php?role=farmer"  class="btn-co"><i class="fas fa-tractor"></i> List Your Farm</a>
      </div>
      <div class="mt-4 d-flex justify-content-center gap-4 flex-wrap" style="color:#aaa;font-size:.81rem;">
        <span>✓ Free registration</span>
        <span>✓ No experience required</span>
        <span>✓ Verified farms only</span>
        <span>✓ Google Maps navigation</span>
      </div>
    </div>
  </div>
</section>
<?php endif;?>


<?php include 'includes/footer.php'; ?>


<!-- ════════════════════════════════════
     SCRIPTS
     ════════════════════════════════════ -->
<script>
/* ── YouTube API ── */
(function(){
  var s=document.createElement('script');
  s.src='https://www.youtube.com/iframe_api';
  document.head.appendChild(s);
})();

var ytPlayer;
function onYouTubeIframeAPIReady(){
  ytPlayer=new YT.Player('ytPlayer',{
    videoId:'mZXetb1TPEg',
    playerVars:{autoplay:1,mute:1,loop:1,playlist:'mZXetb1TPEg',controls:0,disablekb:1,fs:0,rel:0,showinfo:0,modestbranding:1,iv_load_policy:3},
    events:{onReady:function(e){e.target.playVideo();}}
  });
}

/* ── Typewriter ── */
var tw={
  lines:[
    {id:'twLine1', text:'Experience Real',     delay:400},
    {id:'twLine2', text:'Farming on Weekends', delay:1050},
    {id:'twLine3', text:'— Every Season',      delay:2100},
  ],
  speed:46,

  type:function(idx){
    if(idx>=this.lines.length){this.done();return;}
    var l=this.lines[idx], el=document.getElementById(l.id), cursor=document.getElementById('twCursor');
    // Move cursor to this line
    el.appendChild(cursor);
    var i=0, self=this;
    setTimeout(function(){
      var t=setInterval(function(){
        if(i<l.text.length){el.insertBefore(document.createTextNode(l.text[i++]),cursor);}
        else{clearInterval(t);setTimeout(function(){self.type(idx+1);},200);}
      },self.speed);
    },l.delay);
  },

  done:function(){
    document.getElementById('heroPills').classList.add('vis');
    document.getElementById('heroSub').classList.add('vis');
    document.getElementById('heroBtns').classList.add('vis');
    document.getElementById('heroStats').classList.add('vis');
    document.getElementById('heroFloats').classList.add('vis');
    // Remove cursor after a while
    setTimeout(function(){
      var c=document.getElementById('twCursor');
      if(c)c.style.display='none';
    },4000);
  }
};
tw.type(0);

/* ── Counter animation ── */
function animCounter(el){
  var target=parseInt(el.dataset.target),suffix=el.dataset.suffix||'',duration=2000,step=target/(duration/16),cur=0;
  var t=setInterval(function(){cur=Math.min(cur+step,target);el.textContent=Math.floor(cur)+suffix;if(cur>=target)clearInterval(t);},16);
}
var cObs=new IntersectionObserver(function(entries){
  entries.forEach(function(e){if(e.isIntersecting){e.target.querySelectorAll('[data-target]').forEach(animCounter);cObs.unobserve(e.target);}});
},{threshold:.5});
var hs=document.getElementById('heroStats');
if(hs)cObs.observe(hs);

/* ── Scroll reveal + bar animation ── */
var revObs=new IntersectionObserver(function(entries){
  entries.forEach(function(e){
    if(e.isIntersecting){
      e.target.classList.add('in-v');
      e.target.querySelectorAll('.cbc-fill').forEach(function(b){b.style.width=b.dataset.width+'%';});
    }
  });
},{threshold:.13});
document.querySelectorAll('.reveal,.tl-step,.why-feature').forEach(function(el){revObs.observe(el);});

/* standalone bars */
var barObs=new IntersectionObserver(function(entries){
  entries.forEach(function(e){if(e.isIntersecting){e.target.style.width=e.target.dataset.width+'%';}});
},{threshold:.5});
document.querySelectorAll('.cbc-fill').forEach(function(b){barObs.observe(b);});

/* ── Auto dismiss alerts ── */
document.querySelectorAll('.auto-dismiss').forEach(function(el){
  setTimeout(function(){el.style.opacity='0';el.style.transform='translateY(-10px)';el.style.transition='all .5s';setTimeout(function(){el.remove();},500);},4000);
});
</script>
