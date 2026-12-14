<?php
function page_start($title, $subtitle) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($title) ?> | UniBooks</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<aside class="sidebar">
    <h2>UniBooks</h2>
    <p>Campus book exchange</p>

    <nav>
        <a href="index.php">Manage Books</a>
        <a href="browse.php">Browse Books</a>
        <a href="exchange.php">Exchange Requests</a>
    </nav>
</aside>

<main>
    <h1><?= clean($title) ?></h1>
    <p class="subtitle"><?= clean($subtitle) ?></p>

    <?php if (isset($_SESSION["message"])): ?>
        <div class="message">
            <?= clean($_SESSION["message"]) ?>
        </div>
        <?php unset($_SESSION["message"]); ?>
    <?php endif; ?>

<?php
}

function page_end() {
?>
</main>
<script src="script.js"></script>
</body>
</html>
<?php
}
?>