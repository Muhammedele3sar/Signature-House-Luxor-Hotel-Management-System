<?php
// This view is rendered only by the maintenance gate, never as a direct page.
if (!function_exists('setting') || !function_exists('h')) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h(setting('under_construction_browser_title', 'Under Construction | Coming Soon')); ?></title>
  <!-- خط فاخر وعصري من Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
  
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      min-height: 100vh;
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #0b0f19;
      background-image: 
        radial-gradient(at 0% 0%, rgba(56, 189, 248, 0.15) 0px, transparent 50%),
        radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.15) 0px, transparent 50%);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      overflow-x: hidden;
    }

    .card {
      background: rgba(255, 255, 255, 0.03);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 24px;
      padding: 56px 40px;
      max-width: 580px;
      width: 100%;
      text-align: center;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 16px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.12);
      font-size: 0.85rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #38bdf8;
      margin-bottom: 24px;
    }

    .badge-dot {
      width: 8px;
      height: 8px;
      background-color: #38bdf8;
      border-radius: 50%;
      box-shadow: 0 0 10px #38bdf8;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.4; transform: scale(0.85); }
    }

    h1 {
      font-size: 2.5rem;
      font-weight: 700;
      line-height: 1.2;
      margin-bottom: 16px;
      background: linear-gradient(135deg, #ffffff 30%, #94a3b8 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    p {
      color: #94a3b8;
      font-size: 1.05rem;
      line-height: 1.6;
      margin-bottom: 36px;
    }

    .contact-box {
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      padding-top: 32px;
    }

    .contact-label {
      font-size: 0.85rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #64748b;
      margin-bottom: 12px;
      display: block;
    }

    .phone-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      padding: 16px 28px;
      border-radius: 14px;
      background: #ffffff;
      color: #0b0f19;
      text-decoration: none;
      font-weight: 600;
      font-size: 1.1rem;
      transition: all 0.25s ease;
      box-shadow: 0 10px 25px -5px rgba(255, 255, 255, 0.15);
    }

    .phone-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px -5px rgba(255, 255, 255, 0.25);
      background: #f1f5f9;
    }

    .phone-icon {
      width: 20px;
      height: 20px;
      fill: currentColor;
    }

    .footer-note {
      margin-top: 36px;
      font-size: 0.85rem;
      color: #475569;
    }

    @media (max-width: 480px) {
      .card {
        padding: 40px 24px;
      }
      h1 {
        font-size: 2rem;
      }
      .phone-btn {
        width: 100%;
      }
    }
  </style>
</head>
<body>

  <main class="card">
    <div class="badge">
      <span class="badge-dot"></span>
      <?= h(setting('under_construction_badge', 'Under Construction')); ?>
    </div>

    <h1><?= h(setting('under_construction_heading', 'Something Remarkable Is in the Works')); ?></h1>
    
    <p>
      <?= nl2br(h(setting('under_construction_description', "We are refining our digital presence to serve you better. We'll be live very soon. In the meantime, feel free to reach out to us directly."))); ?>
    </p>

    <div class="contact-box">
      <span class="contact-label"><?= h(setting('under_construction_contact_label', 'Need immediate assistance?')); ?></span>
      <!-- ضع رقم هاتفك مكان الرابط والنص التاليين -->
      <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', setting('under_construction_phone', '+20 100 003 1200'))); ?>" class="phone-btn">
        <svg class="phone-icon" viewBox="0 0 24 24">
          <path d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.02-.24c1.12.37 2.33.57 3.57.57a1 1 0 011 1V20a1 1 0 01-1 1A17 17 0 013 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.24.2 2.45.57 3.57.11.35.03.74-.24 1.02l-2.21 2.2z"/>
        </svg>
        <span><?= h(setting('under_construction_phone', '+20 100 003 1200')); ?></span>
      </a>
    </div>





    <div class="footer-note">
      <?= h(setting('under_construction_footer', '© 2026 All Rights Reserved.')); ?>
    </div>
  </main>

</body>
</html>