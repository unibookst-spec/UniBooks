<?php
require "connection.php";
require "layout.php";

$search = trim($_GET["search"] ?? "");
$type = $_GET["type"] ?? "";
$keyword = "%" . $search . "%";

$stmt = $conn->prepare(
    "select * from books
    where availability = 'Available'
    and (title like ? or subject like ?)
    and (? = '' or material_type = ?)
    order by book_id desc"
);

$stmt->bind_param(
    "ssss",
    $keyword, $keyword, $type, $type
);

$stmt->execute();
$books = $stmt->get_result();

page_start(
    "Browse Books",
    "Find textbooks and study notes shared by other students."
);
?>

<section>
    <h2>Search listings</h2>

    <form method="get">

        <div class="form-row search-row">

            <label>Search
                <input name="search"
                       placeholder="Search by title or subject"
                       value="<?= clean($search) ?>">
            </label>

            <label>Material type

                <select name="type">
                    <option value="">All materials</option>

                    <option value="Textbook"
                        <?= $type === "Textbook" ? "selected" : "" ?>>
                        Textbook
                    </option>

                    <option value="Study Notes"
                        <?= $type === "Study Notes" ? "selected" : "" ?>>
                        Study Notes
                    </option>

                </select>

            </label>

        </div>

        <button type="submit">Search</button>

        <a class="cancel" href="browse.php">Reset</a>

    </form>
</section>

<section>
    <h2>Available books</h2>

    <?php if ($books->num_rows === 0): ?>

        <div class="empty">
            <h3>No books available<?= $search ? " for this search" : " yet" ?>.</h3>

            <p>
                <?= $search || $type
                    ? "Try changing the search filters."
                    : "New listings will appear here when students add them." ?>
            </p>
        </div>

    <?php else: ?>

        <div class="book-list">

            <?php while ($book = $books->fetch_assoc()): ?>

                <article class="book-item">

                    <div class="book-info">

                        <h3><?= clean($book["title"]) ?></h3>

                        <p>
                            <strong>Subject:</strong>
                            <?= clean($book["subject"]) ?>
                        </p>

                        <p>
                            <strong>Material:</strong>
                            <?= clean($book["material_type"]) ?>
                        </p>

                        <p>
                            <strong>Condition:</strong>
                            <?= clean($book["book_condition"]) ?>
                        </p>

                        <p>
                            <strong>Owner:</strong>
                            <?= clean($book["owner_name"]) ?>
                        </p>

                        <p><?= clean($book["description"]) ?></p>

                    </div>

                    <div class="book-action">

                        <span class="status">Available</span>

                        <a class="button"
                           href="exchange.php?book=<?= $book["book_id"] ?>">
                            Request Exchange
                        </a>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php endif; ?>

</section>

<?php page_end(); ?>