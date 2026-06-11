<?php
define('RAWG_API_KEY', '4982a0f236794f90bcfb527bc000136b');
define('RAWG_BASE_URL', 'https://api.rawg.io/api');

function fetchGames($page = 1, $search = '') {
    $params = [
        'key'       => RAWG_API_KEY,
        'platforms' => 7,
        'page_size' => 20,
        'page'      => $page,
        'ordering'  => '-rating',
    ];
    if (!empty($search)) $params['search'] = $search;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => RAWG_BASE_URL . '/games?' . http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['User-Agent: NintendoShop/1.0'],
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code === 200 ? json_decode($res, true) : null;
}

function storeLink($name) {
    return 'https://www.nintendo.com/search/?q=' . urlencode($name . ' Nintendo Switch');
}



$page   = isset($_GET['page'])   ? max(1, (int)$_GET['page']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search'])       : '';

$data       = fetchGames($page, $search);
$games      = $data['results'] ?? [];
$total      = $data['count']   ?? 0;
$totalPages = ceil($total / 20);
?>
<!DOCTYPE html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nintendo Switch Games List</title>
    <link rel="icon" type="image/x-icon" href="images/favicon.ico">
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="container">
        <div class="header-inner">
            <div class="logo">
                <span class="logo-text">Nintendo Switch <strong>Games List</strong></span>
            </div>
            <form class="search-form" method="GET" action="index.php">
                <input type="text" name="search" class="search-input" placeholder="Pretraži..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="search-btn">Traži</button>
                <?php if ($search): ?>
                    <a href="index.php" class="clear-btn">✕</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</header>

<main class="main">
    <div class="container">

        <?php if (!empty($search)): ?>
            <p class="search-info">Rezultati za: <strong>"<?= htmlspecialchars($search) ?>"</strong> — <?= number_format($total) ?> igrica</p>
        <?php endif; ?>
        <?php if (!empty($games)): ?>
            <div class="games-grid">
                <?php foreach ($games as $game):
                    $name      = htmlspecialchars($game['name'] ?? 'Bez naziva');
                    $image     = $game['background_image'] ?? 'images/placeholder.png';
                    $rating    = $game['rating']        ?? 0;
                    $released  = $game['released']      ?? 'N/A';
                    $storeUrl  = storeLink($game['name'] ?? '');
                    $genres    = array_slice(array_column($game['genres'] ?? [], 'name'), 0, 3);
                    $genreStr  = !empty($genres) ? implode(', ', $genres) : 'Nintendo Switch';

                    $modalData = json_encode([
                        'name'      => $game['name'] ?? '',
                        'image'     => $image,
                        'rating'    => $rating,
                        'released'  => $released,
                        'genres'    => $genreStr,
                        'storeUrl'  => $storeUrl,
                        'slug'      => $game['slug'] ?? '',
                        'id'        => $game['id']   ?? 0,
                    ]);
                ?>
                <article class="game-card" onclick='openModal(<?= htmlspecialchars($modalData, ENT_QUOTES) ?>)'>
                    <div class="card-image">
                        <img src="<?= htmlspecialchars($image) ?>" alt="<?= $name ?>" loading="lazy" onerror="this.src='images/placeholder.png'">
                    </div>
                    <div class="card-body">
                        <div class="card-genre"><?= htmlspecialchars($genreStr) ?></div>
                        <h2 class="card-title"><?= $name ?></h2>
                        <div class="card-meta">
                            <div class="card-rating">
                                <?php for ($i = 1; $i <= 5; $i++) echo $i <= round($rating) ? '★' : '☆'; ?>
                                <span class="rating-num"><?= number_format($rating, 1) ?></span>
                            </div>
                            <span><?= substr($released, 0, 4) ?></span>
                        </div>
                        <div class="card-footer">
                            <a href="<?= $storeUrl ?>" target="_blank" rel="noopener" class="btn-buy" onclick="event.stopPropagation()">Kupi</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page-1 ?><?= $search ? '&search='.urlencode($search) : '' ?>" class="page-btn">← Prethodna</a>
                <?php endif; ?>
                <span class="page-info">Stranica <?= $page ?> od <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page+1 ?><?= $search ? '&search='.urlencode($search) : '' ?>" class="page-btn">Sljedeća →</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty-state">
                <h1>Nema rezultata</h1>
                <a href="index.php" class="btn-back">← Natrag</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<div id="modal-overlay" class="modal-overlay" onclick="closeModal()">
    <div class="modal" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div class="modal-image-wrap">
            <img id="modal-img" src="" alt="">
        </div>
        <div class="modal-body">
            <div id="modal-genre" class="card-genre"></div>
            <h2 id="modal-title" class="modal-title"></h2>
            <div class="modal-meta">
                <div id="modal-rating" class="card-rating"></div>
                <span id="modal-year"></span>
            </div>
            <p id="modal-desc" class="modal-desc"></p>
            <div class="modal-footer">
                <a id="modal-buy" href="#" target="_blank" rel="noopener" class="btn-buy-large">Kupi na Nintendo Store</a>
            </div>
        </div>
    </div>
</div>


<script>
function openModal(game) {
    document.getElementById('modal-img').src      = game.image;
    document.getElementById('modal-img').alt      = game.name;
    document.getElementById('modal-title').textContent  = game.name;
    document.getElementById('modal-genre').textContent  = game.genres;
    document.getElementById('modal-year').textContent   = game.released;
    document.getElementById('modal-buy').href           = game.storeUrl;

    const rating = Math.round(game.rating);
    let stars = '';
    for (let i = 1; i <= 5; i++) stars += i <= rating ? '★' : '☆';
    document.getElementById('modal-rating').innerHTML = stars + ' <span class="rating-num">' + parseFloat(game.rating).toFixed(1) + '</span>';

    document.getElementById('modal-desc').textContent = 'Loading description...';
    document.getElementById('modal-overlay').classList.add('active');
    document.body.style.overflow = 'hidden';

    fetchDescription(game.slug || game.id);
}

function fetchDescription(identifier) {
    fetch('api_desc.php?id=' + encodeURIComponent(identifier))
        .then(r => r.json())
        .then(data => {
            document.getElementById('modal-desc').textContent = data.description || 'Opis nije dostupan.';
        })
        .catch(() => {
            document.getElementById('modal-desc').textContent = 'Opis nije dostupan.';
        });
}

function closeModal() {
    document.getElementById('modal-overlay').classList.remove('active');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>

</body>
</html>
