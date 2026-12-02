
<?php
require_once __DIR__ . '/config/functions.php';

$slug = $_GET['slug'] ?? '';
$article = null;
$error = false;

if ($slug !== '') {
    $query = 'select=title,content,excerpt,image_url,created_at'
           . '&slug=eq.' . rawurlencode($slug)
           . '&is_published=eq.true'
           . '&limit=1';

    $result = getSupabaseData('blogs', $query);

    if (is_array($result) && !isset($result['error']) && !empty($result)) {
        $article = $result[0];
    } else {
        $error = true;
    }
} else {
    $error = true;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $article ? e($article['title']) . ' | Tatamu Cafe' : 'Artikel | Tatamu Cafe' ?>
    </title>

    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background: #fff9ed;
            font-family: 'Poppins', sans-serif;
        }

        .article-page {
            max-width: 900px;
            margin: 0 auto;
            padding: 45px 25px 100px;
        }

        .article-back {
            display: inline-block;
            color: #492817;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            margin: 20px 0 45px;
            transition: .3s;
        }

        .article-back:hover {
            color: #bd8b22;
            transform: translateX(-4px);
        }

        .article-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .article-label {
            display: inline-block;
            color: #a17a24;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 18px;
        }

        .article-title {
            color: #492817;
            font-size: clamp(27px, 5vw, 44px);
            line-height: 1.35;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .article-date {
            color: #8b7969;
            font-size: 12px;
        }

        .article-cover {
            width: 100%;
            height: 430px;
            object-fit: cover;
            border-radius: 22px;
            margin: 10px 0 45px;
            box-shadow: 0 15px 35px rgba(73, 40, 23, .10);
        }

        .article-content {
            max-width: 720px;
            margin: auto;
            color: #604b3c;
            font-size: 15px;
            line-height: 2.2;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .article-divider {
            width: 65px;
            height: 4px;
            background: #ffc629;
            border-radius: 10px;
            margin: 45px auto;
        }

        .article-footer {
            text-align: center;
            margin-top: 55px;
            padding: 35px 20px;
            background: #fff1cf;
            border-radius: 20px;
        }

        .article-footer p {
            color: #492817;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .article-home {
            display: inline-block;
            padding: 12px 25px;
            background: #492817;
            color: #ffffff;
            border-radius: 30px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .3s;
        }

        .article-home:hover {
            background: #bd8b22;
            transform: translateY(-3px);
        }

        .article-error {
            text-align: center;
            padding: 100px 20px;
            color: #8b7969;
        }

        @media (max-width: 600px) {
            .article-page {
                padding: 25px 18px 70px;
            }

            .article-back {
                margin-bottom: 30px;
            }

            .article-cover {
                height: 250px;
                border-radius: 15px;
                margin-bottom: 30px;
            }

            .article-content {
                font-size: 14px;
                line-height: 2;
            }
        }
    </style>
</head>

<body>

<main class="article-page" id="articlePage">

    <?php if ($article): ?>

        <a href="index.php#blog" class="article-back">
            ← Kembali ke Tatamu Journal
        </a>

        <header class="article-header">
            <span class="article-label">TATAMU JOURNAL</span>

            <h1 class="article-title">
                <?= e($article['title']) ?>
            </h1>

            <p class="article-date">
                <?= !empty($article['created_at'])
                    ? date('d F Y', strtotime($article['created_at']))
                    : '' ?>
            </p>
        </header>

        <?php if (!empty($article['image_url'])): ?>
            <img
                class="article-cover"
                src="<?= e($article['image_url']) ?>"
                alt="<?= e($article['title']) ?>"
            >
        <?php endif; ?>

        <div class="article-content"><?= e($article['content'] ?: $article['excerpt'] ?: 'Konten artikel belum tersedia.') ?></div>

        <div class="article-divider"></div>

        <footer class="article-footer">
            <p>Terima kasih telah membaca cerita dari Tatamu Cafe.</p>

            <a href="index.php#blog" class="article-home">
                Jelajahi Artikel Lain
            </a>
        </footer>

    <?php else: ?>

        <div class="article-error">
            <h2>Artikel tidak ditemukan.</h2>
            <p>Artikel mungkin belum diterbitkan atau sudah tidak tersedia.</p>

            <a href="index.php#blog" class="article-home">
                Kembali ke Tatamu
            </a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
