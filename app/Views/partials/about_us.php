<?php
$overviewData = $overview ?? $economicModel ?? [];
$paragraphs = $overviewData['paragraphs'] ?? [];

// Ambil gambar dari DB: collage_images atau galleryImages atau gallery
$carouselImages = [];
if (!empty($overviewData['collage_images'])) {
    foreach ($overviewData['collage_images'] as $cImg) {
        if (!empty($cImg)) $carouselImages[] = $cImg;
    }
}
if (empty($carouselImages) && !empty($galleryImages)) {
    foreach ($galleryImages as $gImg) {
        $url = is_array($gImg) ? ($gImg['image_url'] ?? $gImg['url'] ?? '') : (is_object($gImg) ? ($gImg->image_url ?? $gImg->url ?? '') : '');
        if (!empty($url)) $carouselImages[] = $url;
    }
}
if (empty($carouselImages) && !empty($gallery)) {
    foreach ($gallery as $gImg) {
        $url = is_array($gImg) ? ($gImg['image_url'] ?? $gImg['url'] ?? '') : (is_object($gImg) ? ($gImg->image_url ?? $gImg->url ?? '') : '');
        if (!empty($url)) $carouselImages[] = $url;
    }
}

// Fallback jika DB kosong: placeholder foto galeri EMF
if (empty($carouselImages)) {
    $carouselImages = [
        emf_url('assets/img/gallery1.webp'),
        emf_url('assets/img/gallery2.webp'),
        emf_url('assets/img/gallery3.webp'),
        emf_url('assets/img/gallery4.webp'),
    ];
}
?>

<section class="editorial-section about-preview-section" id="about-us">
  <?= view('partials/section_decorations', ['sectionKey' => 'about-us', 'decorations' => $sectionDecorations ?? []]) ?>
  <?= view('partials/custom_placements', ['sectionKey' => 'about-us', 'customPlacements' => $customPlacements ?? []]) ?>
  
  <?php /* Flipped Hero Bottom Graphic as Transition between Hero and Overview */ ?>
  <div class="overview-transition-top" aria-hidden="true">
    <img src="<?= emf_url('assets/img/hero-bottom.webp') ?>" alt="" class="overview-transition-top-img">
  </div>
  
  <div class="container">
    <div class="editorial-grid about-preview-grid">
      
      <?php /* Left Column: Circular Fade Ken-Burns Carousel */ ?>
      <div class="editorial-left about-preview-left">
        <div class="about-ribbon-stage" aria-label="About Us Visual Showcase">
          
          <!-- Circular Masked Media Carousel -->
          <div class="about-circular-media-wrap">
            <?php foreach ($carouselImages as $idx => $imgSrc): ?>
              <div class="about-circular-slide <?= $idx === 0 ? 'is-active' : '' ?>" data-slide-index="<?= $idx ?>">
                <img src="<?= esc($imgSrc) ?>" alt="EMF Showcase <?= $idx + 1 ?>" loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>">
              </div>
            <?php endforeach; ?>
          </div>

        </div>
      </div>

      <?php /* Right Column: Topic Badge & Editorial Paragraphs */ ?>
      <div class="editorial-right about-preview-right">
        <div class="topic-badge">
          <?= esc(!empty($overviewData['badge']) ? $overviewData['badge'] : "ABOUT US") ?>
        </div>

        <div class="editorial-paragraphs">
          <?php foreach ($paragraphs as $p): ?>
            <p><?= strip_tags($p, '<span><em><strong><i><b><u><br>') ?></p>
          <?php endforeach; ?>
        </div>
      </div>

    </div>
  </div>
</section>

<style>
/* --------------------------------------------------------------------------
   About Us Section (/ and default)
   Ribbon Star Frame + Outward-Fading Photo Carousel
   -------------------------------------------------------------------------- */
.about-preview-section {
  position: relative;
  margin-top: -2px;
  min-height: 600px;
  padding: 170px 0 90px 0;
  background-color: var(--yellow-6, #fff100);
  overflow: hidden;
}

.about-preview-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: 1fr 1.25fr;
  gap: 50px;
  align-items: center;
  width: 100%;
  max-width: 100%;
  margin: 0;
}

.about-preview-left {
  display: flex;
  justify-content: center;
  align-items: center;
  position: relative;
  width: 100%;
  height: 100%;
}

/* Stage Box Pembungkus Ribbon & Gambar */
.about-ribbon-stage {
  position: relative;
  width: min(480px, 100%);
  aspect-ratio: 1 / 1;
  display: flex;
  align-items: center;
  justify-content: center;
  user-select: none;
}

/* Lingkaran Gambar (Diperbesar & tanpa gradient) */
.about-circular-media-wrap {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 82%;
  height: 82%;
  border-radius: 50%;
  overflow: hidden;
  z-index: 1;
  background: transparent;
}

.about-circular-slide {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  visibility: hidden;
  transform: scale(0.96);
  transition: opacity 1.3s ease-in-out, transform 1.3s cubic-bezier(0.25, 1, 0.5, 1);
  will-change: transform, opacity;
  pointer-events: none;
}

/* Slide Aktif: Diam (Stay / Tenang), tidak ada animasi kedut-kedut */
.about-circular-slide.is-active {
  opacity: 1;
  visibility: visible;
  transform: scale(1.0);
  z-index: 2;
}

/* Slide yang sedang keluar saat transisi berganti */
.about-circular-slide.is-leaving {
  opacity: 0;
  visibility: visible;
  transform: scale(1.05);
  z-index: 1;
}

.about-circular-slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
  display: block;
}

/* Right Column Tuning: Menempel ke Padding Kanan */
.about-preview-right {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  width: 100%;
}

.about-preview-right .topic-badge {
  width: 100%;
  max-width: 100%;
  margin-bottom: 26px;
  padding: 0;
  justify-content: flex-start;
  text-align: left;
  background: transparent;
  background-color: transparent;
  border: none;
  border-radius: 0;
  font-family: 'Anton', Impact, sans-serif;
  font-size: 32px;
  font-weight: 400;
  line-height: 1.15;
  letter-spacing: 1.2px;
  color: #000000;
  box-shadow: none;
}

.about-preview-right .editorial-paragraphs {
  display: flex;
  flex-direction: column;
  gap: 20px;
  width: 100%;
  max-width: 100%;
}

.about-preview-right .editorial-paragraphs p {
  font-size: 18px;
  line-height: 1.4;
}

/* Responsive Tablet & Mobile */
@media (max-width: 991px) {
  .about-preview-section {
    padding: 140px 0 70px 0;
  }
  .about-preview-grid {
    grid-template-columns: 1fr;
    gap: 40px;
    text-align: center;
  }
  .about-preview-right {
    align-items: center;
  }
  .about-preview-right .topic-badge {
    justify-content: center;
    text-align: center;
    padding: 0;
    font-size: 34px;
    font-weight: 400;
    background: transparent;
    border: none;
  }
  .about-preview-right .editorial-paragraphs p {
    font-size: 15px;
    line-height: 1.4;
  }
  .about-ribbon-stage {
    width: min(320px, 82vw);
  }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const slides = document.querySelectorAll('.about-circular-slide');
  if (!slides || slides.length <= 1) return;

  let currentIdx = 0;
  const intervalTime = 5000; // Berganti setiap 5 detik

  setInterval(function() {
    const prevSlide = slides[currentIdx];
    prevSlide.classList.remove('is-active');
    prevSlide.classList.add('is-leaving');
    setTimeout(function() {
      prevSlide.classList.remove('is-leaving');
    }, 1350);

    currentIdx = (currentIdx + 1) % slides.length;
    slides[currentIdx].classList.add('is-active');
  }, intervalTime);
});
</script>