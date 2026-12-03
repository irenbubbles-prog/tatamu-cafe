
<?php
require_once __DIR__ . '/config/functions.php';

$menus = getSupabaseData('menu_items', 'select=*,categories(name)&is_available=eq.true&order=created_at.desc');
$blogs = getSupabaseData('blogs', 'select=*&is_published=eq.true&order=created_at.desc');
$gallery = getSupabaseData('gallery', 'select=*&order=created_at.desc');
$testimonials = getSupabaseData(
    'testimonials',
    'select=*&is_visible=eq.true&order=rating.desc,created_at.desc&limit=10'
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TATAMU Cafe & Gelato | Purworejo</title>

    <meta name="description" content="Nikmati pengalaman kopi, gelato, makanan, dan momen menyenangkan bersama Tatamu Cafe & Gelato di Purworejo.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- NAVBAR -->
<header class="navbar">
    <a href="#home" class="logo"><img src="assets/tatamu-logo-horizontal-kuning.png" alt="Tatamu Cafe, Gelato, Workspace"></a>

    <nav id="navMenu">
        <a href="#home">Home</a>
        <a href="#about">About</a>
        <a href="#menu">Menu</a>
        <a href="#blog">Blog</a>
        <a href="#contact">Contact</a>
    </nav>

    <a href="#menu" class="nav-button">Explore Menu ↗</a>

    <button class="menu-toggle" id="menuToggle" aria-label="Open navigation">
        ☰
    </button>
</header>


<main>

<!-- HERO SECTION -->
<section class="hero" id="home">

    <div class="hero-content">

        <p class="eyebrow">WELCOME TO TATAMU CAFE & GELATO</p>

        <h1>
            A Little Taste<br>
            of <span>Happiness.</span>
        </h1>

        <p class="hero-description">
            Good coffee, delightful gelato, and beautiful moments.
            Temukan tempat untuk menikmati waktu bersama orang tersayang.
        </p>

        <div class="hero-actions">
            <a href="#menu" class="primary-button">
                Discover Our Menu ↗
            </a>

            <a href="#about" class="text-button">
                Discover More
            </a>
        </div>

        <div class="hero-note">
            <span>✦</span>
            A cozy place to enjoy every little moment.
        </div>

    </div>

    <div class="hero-image">

        <img
            src="https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=1000"
            alt="Delicious gelato ice cream"
        >

        <div class="image-label">
            <span>MADE FOR YOUR</span>
            <strong>Happy Moments ♡</strong>
        </div>

    </div>

</section>


<!-- ABOUT SECTION -->
<section class="intro" id="about">

    <p class="eyebrow">MORE THAN JUST A CAFE</p>

    <h2>
        Good Food, Good Mood,<br>
        <span>Good Memories.</span>
    </h2>

    <p>
        Setiap momen punya cerita. Tatamu hadir sebagai tempat
        untuk menikmati hidangan, menyeruput kopi, mencicipi
        gelato, dan menghabiskan waktu dengan suasana yang
        menyenangkan.
    </p>

</section>



<!-- MENU SECTION -->
<section class="menu-section" id="menu">

    <div class="section-heading">
        <div>
            <p class="eyebrow">A TASTE TO REMEMBER</p>
            <h2>Explore Our <span>Menu.</span></h2>
        </div>

        <p>
            Temukan pilihan favorit untuk menemani harimu.
        </p>
    </div>

    <div class="menu-grid" id="publicMenuGrid">

        <?php if (isset($menus['error'])): ?>

            <p>Menu belum dapat dimuat.</p>

        <?php elseif (!empty($menus)): ?>

            <?php foreach ($menus as $menu): ?>

                <div class="menu-card">

                    <div class="menu-image">
                        <img
                            src="<?= htmlspecialchars($menu['image_url'] ?? '') ?>"
                            alt="<?= htmlspecialchars($menu['name'] ?? 'Menu') ?>"
                        >
                    </div>

                    <div class="menu-content">
                        <h3><?= htmlspecialchars($menu['name'] ?? '') ?></h3>

                        <p>
                            <?= htmlspecialchars($menu['description'] ?? '') ?>
                        </p>

                        <span class="menu-price">
                            Rp <?= number_format((float)($menu['price'] ?? 0), 0, ',', '.') ?>
                        </span>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Belum ada menu tersedia.</p>

        <?php endif; ?>

    </div>

    <p class="menu-disclaimer">
        Pilihan menu dan harga dapat berubah sewaktu-waktu.
    </p>

</section>



<!-- BEST SELLER SECTION -->
<section class="quote-section">

    <p class="eyebrow">TATAMU FAVORITES</p>

    <h2>
        A Little Something<br>
        <span>To Love.</span>
    </h2>

    <p>
        Discover your next favorite treat at Tatamu.
    </p>

    <a href="#contact" class="primary-button">
        Ask About Our Menu ↗
    </a>

</section>



<!-- GALLERY SECTION -->
<section class="gallery-section" id="gallery">

    <div class="section-heading">
        <div>
            <p class="eyebrow">OUR MOMENTS</p>
            <h2>Our <span>Gallery.</span></h2>
        </div>

        <p>
            Lihat suasana dan momen menarik di Tatamu Cafe.
        </p>
    </div>

    <div class="gallery-grid" id="publicGalleryGrid">

        <?php if (isset($gallery['error'])): ?>

            <p>Galeri belum dapat dimuat.</p>

        <?php elseif (!empty($gallery)): ?>

            <?php foreach ($gallery as $photo): ?>

                <div class="gallery-item">
                    <img
                        src="<?= htmlspecialchars($photo['image_url'] ?? '') ?>"
                        alt="<?= htmlspecialchars($photo['title'] ?? 'Galeri Tatamu') ?>"
                    >
                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Belum ada foto galeri.</p>

        <?php endif; ?>

    </div>

</section>




<!-- BLOG SECTION -->
<section class="blog-section" id="blog">

    <div class="section-heading">
        <div>
            <p class="eyebrow">STORIES & UPDATES</p>
            <h2>Our <span>Journal.</span></h2>
        </div>

        <p>
            Cerita, informasi, dan hal menarik seputar Tatamu Cafe.
        </p>
    </div>

    <div class="blog-grid" id="publicBlogGrid">

        <?php if (isset($blogs['error'])): ?>

            <p>Artikel belum dapat dimuat.</p>

        <?php elseif (!empty($blogs)): ?>

            <?php foreach ($blogs as $blog): ?>

                <a
                    href="blog-detail.php?slug=<?= urlencode($blog['slug']) ?>"
                    class="blog-card"
                    style="text-decoration: none; color: inherit;"
                >

                    <div class="blog-image">
                        <img
                            src="<?= htmlspecialchars($blog['image_url'] ?? '') ?>"
                            alt="<?= htmlspecialchars($blog['title'] ?? 'Artikel Tatamu') ?>"
                        >
                    </div>

                    <div class="blog-content">

                        <h3>
                            <?= htmlspecialchars($blog['title'] ?? '') ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($blog['excerpt'] ?? '') ?>
                        </p>

                    </div>

                </a>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Belum ada artikel.</p>

        <?php endif; ?>

    </div>

</section>




<!-- TESTIMONIAL SECTION -->
<section class="intro testimonial-section" id="testimonials">

    <p class="eyebrow">KIND WORDS</p>

    <h2>
        Moments Worth<br>
        <span>Remembering.</span>
    </h2>

    <div class="testimonial-grid" id="publicTestimonialGrid">

        <?php if (isset($testimonials['error'])): ?>

            <p>Ulasan belum dapat dimuat.</p>

        <?php elseif (!empty($testimonials)): ?>

            <?php foreach ($testimonials as $review): ?>

                <div class="testimonial-card">

                    <p class="testimonial-message">
                        "<?= htmlspecialchars($review['message'] ?? '') ?>"
                    </p>

                    <h3>
                        <?= htmlspecialchars($review['customer_nam'] ?? 'Pelanggan') ?>
                    </h3>

                    <div class="testimonial-rating">
                        <?= str_repeat('★', max(0, min(5, (int)($review['rating'] ?? 0)))) ?>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

    <p>Belum ada ulasan pelanggan.</p>

<?php endif; ?>

</div>

<!-- FORM ULASAN PELANGGAN -->
<div class="testimonial-form-wrapper">

    <h3>Share Your Experience</h3>
    <p>Ceritakan pengalamanmu saat berkunjung ke Tatamu.</p>

    <?php if (($_GET['review'] ?? '') === 'success'): ?>
        <p>Terima kasih! Ulasan berhasil dikirim dan menunggu persetujuan admin.</p>
    <?php elseif (($_GET['review'] ?? '') === 'error'): ?>
        <p>Ulasan gagal dikirim. Silakan coba lagi.</p>
    <?php elseif (($_GET['review'] ?? '') === 'invalid'): ?>
        <p>Mohon lengkapi semua data ulasan.</p>
    <?php endif; ?>

    <form action="submit-testimonial.php" method="POST">

        <label>Nama</label>
        <input type="text" name="customer_name" maxlength="100"
               placeholder="Masukkan nama kamu" required>

        <label>Rating</label>
        <select name="rating" required>
            <option value="">Pilih rating</option>
            <option value="5">★★★★★ - Sangat Puas</option>
            <option value="4">★★★★ - Puas</option>
            <option value="3">★★★ - Cukup</option>
            <option value="2">★★ - Kurang Puas</option>
            <option value="1">★ - Tidak Puas</option>
        </select>

        <label>Ulasan</label>
        <textarea name="message" rows="4" maxlength="1000"
                  placeholder="Bagaimana pengalamanmu di Tatamu?"
                  required></textarea>

        <button type="submit" class="primary-button">
            Kirim Ulasan
        </button>

    </form>

</div>

</section>



<!-- LOCATION & OPENING HOURS -->
<section class="visit-section" id="location">

    <div>

        <p class="eyebrow">COME AND VISIT US</p>

        <h2>
            Your Next Favorite<br>
            <span>Place Awaits.</span>
        </h2>

        <p>
            Temukan Tatamu Cafe & Gelato di Purworejo,
            Jawa Tengah.
        </p>

        <a
            href="https://www.google.com/maps/search/?api=1&query=Tatamu+Cafe+Gelato+Purworejo"
            target="_blank"
            rel="noopener noreferrer"
            class="primary-button"
        >
            Find Our Location ↗
        </a>

    </div>


    <div class="visit-details">

        <div>
            <span>LOCATION</span>
            <p>Purworejo, Jawa Tengah, Indonesia</p>
        </div>

        <div>
            <span>OPENING HOURS</span>
            <p>Informasi jam operasional segera diperbarui.</p>
        </div>

        <div>
            <span>VISIT US</span>
            <p>We look forward to welcoming you.</p>
        </div>

    </div>

</section>



<!-- CONTACT SECTION -->
<section class="contact-section" id="contact">

    <div class="contact-heading">
        <p class="eyebrow">LET'S CONNECT</p>

        <h2>
            Come & Visit<br>
            <span>Our Cafe.</span>
        </h2>

        <p>
            Ada pertanyaan atau ingin berkunjung?
            Kami tunggu kedatanganmu di Tatamu Cafe & Gelato.
        </p>
    </div>

    <div class="contact-layout">

        <!-- INFORMASI KONTAK -->
        <div class="contact-information">

            <div class="contact-item">
                <span class="contact-label">OUR LOCATION</span>
                <h3>Visit Our Cafe</h3>
                <p>
                    Jl. Kemuning, Kepatihan, Kec. Purworejo,
                    Kabupaten Purworejo, Jawa Tengah 54151
                </p>
                <a
                    href="https://www.google.com/maps/search/?api=1&query=Tatamu+Cafe+Gelato+Jl+Kemuning+Kepatihan+Purworejo"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="contact-link"
                >
                    Get Directions ↗
                </a>
            </div>

            <div class="contact-item">
                <span class="contact-label">PHONE & WHATSAPP</span>
                <h3>Let's Talk</h3>
                <p>+62 821-3750-5030</p>
                <a
                    href="https://wa.me/6282137505030?text=Halo%20Tatamu%20Cafe%2C%20saya%20ingin%20bertanya."
                    target="_blank"
                    rel="noopener noreferrer"
                    class="contact-link"
                >
                    Chat on WhatsApp ↗
                </a>
            </div>

            <div class="contact-item">
                <span class="contact-label">FOLLOW OUR JOURNEY</span>
                <h3>Instagram</h3>
                <p>@tatamu.cafe</p>
                <a
                    href="https://www.instagram.com/tatamu.cafe/"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="contact-link"
                >
                    Visit Instagram ↗
                </a>
            </div>

            <div class="contact-item">
                <span class="contact-label">OPENING HOURS</span>
                <h3>Come Anytime</h3>
                <p>10.00 – 23.00 WIB</p>
            </div>

        </div>

        <!-- GOOGLE MAPS -->
        <div class="contact-map">

            <iframe
                src="https://www.google.com/maps?q=Tatamu+Cafe+%26+Gelato,+Jl.+Kemuning,+Kepatihan,+Purworejo,+Jawa+Tengah+54151&output=embed"
                width="100%"
                height="100%"
                style="border:0;"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="Lokasi Tatamu Cafe & Gelato"
            ></iframe>

            <div class="map-caption">
                <span>FIND US HERE</span>
                <strong>Tatamu Cafe & Gelato</strong>
                <p>Purworejo, Jawa Tengah</p>
            </div>

        </div>

    </div>

    <!-- WHATSAPP BUTTON -->
    <div class="contact-bottom">
        <p>Have something in mind?</p>
        <a
            href="https://wa.me/6282137505030"
            target="_blank"
            rel="noopener noreferrer"
            class="contact-whatsapp-button"
        >
            Chat With Us on WhatsApp ↗
        </a>
    </div>

</section>


</main>


<!-- FOOTER -->
<footer>

    <a href="#home" class="logo"><img src="assets/tatamu-logo-horizontal-kuning.png" alt="Tatamu Cafe, Gelato, Workspace"></a>

    <p>
        Made with love for your little moments.
    </p>

    <small>
        © 2026 TATAMU Cafe & Gelato. All rights reserved.
    </small>

</footer>


<script src="script.js"></script>

</body>
</html>
