<?php require_once 'includes/config.php'; $pageTitle = 'About Us'; require_once 'includes/header.php'; ?>

<div class="page-hdr"><div class="container"><h1>About Glowelle Beauty</h1><p>Our story, values, and the people behind the glow</p></div></div>

<section class="section">
  <div class="container">
    <div class="about-grid">
      <div class="about-img">🌸</div>
      <div>
        <span class="eyebrow">Our Story</span>
        <h2 style="margin-bottom:14px">Crafting Beauty Experiences Since 2015</h2>
        <p style="color:var(--text-mid);margin-bottom:14px;line-height:1.9">Glowelle Beauty was born from a deep love of authentic, luxurious beauty. Founded in the heart of Lahore, we set out to create a sanctuary — a place where every woman could discover her most radiant self.</p>
        <p style="color:var(--text-mid);margin-bottom:14px;line-height:1.9">From our curated collection of cruelty-free products to our indulgent spa treatments performed by certified therapists, everything we do is guided by one belief: <em>you deserve to glow.</em></p>
        <p style="color:var(--text-mid);margin-bottom:24px;line-height:1.9">Today we serve thousands of women across Pakistan — through our online store, our Lahore salon, and the products we carefully source from the world's finest beauty brands.</p>
        <div style="display:flex;gap:28px;flex-wrap:wrap">
          <?php foreach ([['9+','Years of Excellence'],['10K+','Happy Clients'],['500+','Products'],['50+','Treatments']] as [$n,$l]): ?>
          <div><div style="font-family:var(--fd);font-size:1.8rem;color:var(--pink-dark);font-weight:600"><?= $n ?></div><div style="font-size:.73rem;color:var(--text-lt)"><?= $l ?></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section bg-soft">
  <div class="container">
    <div class="sec-head center" style="margin-bottom:40px"><span class="eyebrow">What We Stand For</span><h2>Our Values</h2></div>
    <div class="grid-3">
      <?php foreach ([['🌿','Clean Beauty','All our products are certified cruelty-free and free from harmful chemicals.'],['💎','Quality First','We never compromise on quality — from products to spa treatments.'],['🤝','Personalized Care','Every client is unique. Our experts recommend solutions tailored to you.'],['🌍','Sustainability','Eco-conscious packaging and support for local beauty artisans.'],['✨','Expert Knowledge','Certified therapists trained in the latest beauty science and techniques.'],['💗','Community','More than a store — a community of women supporting each other.']] as [$ic,$ti,$de]): ?>
      <div style="text-align:center;padding:28px 22px;background:#fff;border-radius:var(--r);border:1px solid var(--cream-mid)">
        <div style="font-size:2.3rem;margin-bottom:13px"><?= $ic ?></div>
        <h4 style="font-family:var(--fd);font-size:1.1rem;margin-bottom:8px"><?= $ti ?></h4>
        <p style="font-size:.81rem;color:var(--text-mid);line-height:1.8"><?= $de ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="sec-head center" style="margin-bottom:40px"><span class="eyebrow">The Team</span><h2>Meet Our Beauty Experts</h2></div>
    <div class="team-grid">
      <?php foreach ([['💆','Ayesha Malik','Head Aesthetician','10+ years in advanced facials, chemical peels, and anti-aging treatments.'],['💅','Zara Hassan','Senior Beauty Therapist','Specialist in body treatments, aromatherapy, and bridal packages.'],['💇','Nadia Iqbal','Hair & Color Expert','Master colorist and keratin specialist with international certifications.']] as [$em,$nm,$rl,$bi]): ?>
      <div class="team-card">
        <div class="team-photo"><?= $em ?></div>
        <div class="team-name"><?= $nm ?></div>
        <div class="team-role"><?= $rl ?></div>
        <p style="font-size:.77rem;color:var(--text-lt);line-height:1.7"><?= $bi ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section style="background:linear-gradient(135deg,var(--pink-deep),#6a2040);padding:70px 0;text-align:center;color:#fff">
  <div class="container">
    <h2 style="color:#fff;margin-bottom:10px">Visit Our Lahore Salon</h2>
    <p style="color:rgba(255,255,255,.8);margin-bottom:6px">📍 15-B, MM Alam Road, Gulberg III, Lahore</p>
    <p style="color:rgba(255,255,255,.8);margin-bottom:22px">📞 +92-300-4569821 &nbsp;|&nbsp; ✉️ hello@glowelle.com</p>
    <a href="contact.php" class="btn btn-gold btn-lg">Get in Touch</a>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
