<?php
require "connection.php";
require "layout.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_token();

    $id = (int)($_POST["book_id"] ?? 0);

    if (isset($_POST["delete"])) {
        $stmt = $conn->prepare("delete from books where book_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        redirect("index.php", "Book listing deleted.");
    }

    $title = trim($_POST["title"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $type = $_POST["material_type"] ?? "";
    $condition = $_POST["book_condition"] ?? "";
    $owner = trim($_POST["owner_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (
        $title === "" || $subject === "" ||
        $owner === "" || $description === "" ||
        !in_array($type, ["Textbook", "Study Notes"], true) ||
        !in_array($condition, ["New", "Good", "Fair"], true)
    ) {
        redirect("index.php", "Please enter valid book details.");
    }

    if ($id > 0) {
        $stmt = $conn->prepare(
            "update books set title=?, subject=?, material_type=?,
            book_condition=?, owner_name=?, description=?
            where book_id=?"
        );

        $stmt->bind_param(
            "ssssssi",
            $title, $subject, $type,
            $condition, $owner, $description, $id
        );

        $stmt->execute();

        redirect("index.php", "Book listing updated.");
    }

    $stmt = $conn->prepare(
        "insert into books
        (title, subject, material_type, book_condition,
        owner_name, description)
        values (?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssssss",
        $title, $subject, $type,
        $condition, $owner, $description
    );

    $stmt->execute();

    redirect("index.php", "Book listing added.");
}

$edit = [];

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "select * from books where book_id=?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit = $stmt->get_result()->fetch_assoc() ?? [];
}

$books = $conn->query(
    "select * from books order by book_id desc"
);

page_start(
    "Manage Books",
    "Add and update books or study notes for exchange."
);
?>

<section>
    <h2><?= $edit ? "Edit listing" : "Add a listing" ?></h2>

    <form method="post">

        <input type="hidden" name="csrf"
               value="<?= clean(csrf_token()) ?>">

        <input type="hidden" name="book_id"
               value="<?= clean($edit["book_id"] ?? 0) ?>">

        <div class="form-row two">

            <label>Book title
                <input name="title" required maxlength="150"
                       placeholder="Enter title"
                       value="<?= clean($edit["title"] ?? "") ?>">
            </label>

            <label>Course / Subject
                <input name="subject" required maxlength="100"
                       placeholder="Enter subject"
                       value="<?= clean($edit["subject"] ?? "") ?>">
            </label>

        </div>

        <div class="form-row three">

            <label>Material type
                <select name="material_type" required>
                    <?php foreach (["Textbook", "Study Notes"] as $type): ?>
                        <option value="<?= clean($type) ?>"
                            <?= ($edit["material_type"] ?? "") === $type
                                ? "selected" : "" ?>>
                            <?= clean($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Condition
                <select name="book_condition" required>
                    <option value="">Select condition</option>

                    <?php foreach (["New", "Good", "Fair"] as $condition): ?>
                        <option value="<?= clean($condition) ?>"
                            <?= ($edit["book_condition"] ?? "") === $condition
                                ? "selected" : "" ?>>
                            <?= clean($condition) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Owner name
                <input name="owner_name" required maxlength="100"
                       placeholder="Enter name"
                       value="<?= clean($edit["owner_name"] ?? "") ?>">
            </label>

        </div>

        <label>Description
            <textarea name="description" required
                placeholder="Enter a short description"><?= clean($edit["description"] ?? "") ?></textarea>
        </label>

        <button type="submit">
            <?= $edit ? "Save Changes" : "Add Listing" ?>
        </button>

        <?php if ($edit): ?>
            <a class="cancel" href="index.php">Cancel</a>
        <?php endif; ?>

    </form>
</section>

<section>
    <h2>My book listings</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book title</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Condition</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($books->num_rows === 0): ?>
                    <tr>
                        <td colspan="5">No listings added yet.</td>
                    </tr>
                <?php endif; ?>

                <?php while ($book = $books->fetch_assoc()): ?>

                    <tr>
                        <td><?= clean($book["title"]) ?></td>
                        <td><?= clean($book["subject"]) ?></td>
                        <td><?= clean($book["material_type"]) ?></td>
                        <td><?= clean($book["book_condition"]) ?></td>

                        <td>
                            <a href="?edit=<?= $book["book_id"] ?>">
                                Edit
                            </a>

                            <form method="post" class="inline delete-form">

                                <input type="hidden" name="csrf"
                                       value="<?= clean(csrf_token()) ?>">

                                <input type="hidden" name="book_id"
                                       value="<?= $book["book_id"] ?>">

                                <button name="delete" class="small">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>

                <?php endwhile; ?>

            </tbody>
        </table>
    </div>
</section>

<?php page_end(); ?>