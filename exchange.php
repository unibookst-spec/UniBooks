<?php
require "connection.php";
require "layout.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    check_token();

    $conn->begin_transaction();

    try {

        if (isset($_POST["decision"])) {

            $request_id = (int)($_POST["request_id"] ?? 0);
            $decision = $_POST["decision"];

            if (!in_array($decision, ["Accepted", "Rejected"], true)) {
                throw new Exception("Invalid decision.");
            }

            $stmt = $conn->prepare(
                "select book_id from exchange_requests where request_id=?"
            );

            $stmt->bind_param("i", $request_id);
            $stmt->execute();

            $request = $stmt->get_result()->fetch_assoc();

            if (!$request) {
                throw new Exception("Request not found.");
            }

            $book_id = (int)$request["book_id"];

            $stmt = $conn->prepare(
                "select availability from books where book_id=? for update"
            );

            $stmt->bind_param("i", $book_id);
            $stmt->execute();

            $book = $stmt->get_result()->fetch_assoc();

            if (!$book) {
                throw new Exception("Book not found.");
            }

            $stmt = $conn->prepare(
                "select status from exchange_requests
                where request_id=? for update"
            );

            $stmt->bind_param("i", $request_id);
            $stmt->execute();

            $current = $stmt->get_result()->fetch_assoc();

            if (!$current || $current["status"] !== "Pending") {
                throw new Exception("This request has already been processed.");
            }

            if ($decision === "Accepted" &&
                $book["availability"] !== "Available") {
                throw new Exception("This book is no longer available.");
            }

            $stmt = $conn->prepare(
                "update exchange_requests set status=?
                where request_id=?"
            );

            $stmt->bind_param("si", $decision, $request_id);
            $stmt->execute();

            if ($decision === "Accepted") {

                $stmt = $conn->prepare(
                    "update books set availability='Exchanged'
                    where book_id=?"
                );

                $stmt->bind_param("i", $book_id);
                $stmt->execute();

                $stmt = $conn->prepare(
                    "update exchange_requests set status='Rejected'
                    where book_id=? and request_id<>?
                    and status='Pending'"
                );

                $stmt->bind_param("ii", $book_id, $request_id);
                $stmt->execute();
            }

            $conn->commit();

            redirect(
                "exchange.php",
                "Exchange request " . strtolower($decision) . "."
            );
        }

        $book_id = (int)($_POST["book_id"] ?? 0);
        $name = trim($_POST["student_name"] ?? "");
        $uid = trim($_POST["university_id"] ?? "");
        $message = trim($_POST["message"] ?? "");

        if (!$book_id || $name === "" || $message === "" ||
            !preg_match("/^[0-9]{1,20}$/D", $uid)) {

            throw new Exception("Please enter valid request details.");
        }

        $stmt = $conn->prepare(
            "select availability from books
            where book_id=? for update"
        );

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $book = $stmt->get_result()->fetch_assoc();

        if (!$book || $book["availability"] !== "Available") {
            throw new Exception("This book is not available.");
        }

        $stmt = $conn->prepare(
            "select request_id from exchange_requests
            where book_id=? and university_id=?"
        );

        $stmt->bind_param("is", $book_id, $uid);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception(
                "You have already requested this book."
            );
        }

        $stmt = $conn->prepare(
            "insert into exchange_requests
            (book_id, student_name, university_id, message)
            values (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isss",
            $book_id, $name, $uid, $message
        );

        $stmt->execute();

        $conn->commit();

        redirect("exchange.php", "Exchange request submitted.");

    } catch (mysqli_sql_exception $e) {

        $conn->rollback();

        redirect("exchange.php", "Unable to process the request.");

    } catch (Exception $e) {

        $conn->rollback();

        redirect("exchange.php", $e->getMessage());
    }
}

$books = $conn->query(
    "select book_id, title from books
    where availability='Available' order by title"
);

$requests = $conn->query(
    "select r.*, b.title
    from exchange_requests r
    join books b on r.book_id=b.book_id
    order by r.request_id desc"
);

page_start(
    "Exchange Requests",
    "Send a request and track its status."
);
?>

<section>

    <h2>New exchange request</h2>

    <form method="post">

        <input type="hidden" name="csrf"
               value="<?= clean(csrf_token()) ?>">

        <label>Select book

            <select name="book_id" required>

                <option value="">Choose available book</option>

                <?php while ($book = $books->fetch_assoc()): ?>

                    <option value="<?= $book["book_id"] ?>"
                        <?= (int)($_GET["book"] ?? 0) ===
                            (int)$book["book_id"] ? "selected" : "" ?>>

                        <?= clean($book["title"]) ?>

                    </option>

                <?php endwhile; ?>

            </select>

        </label>

        <div class="form-row two">

            <label>Student name
                <input name="student_name"
                       maxlength="100"
                       placeholder="Enter name" required>
            </label>

            <label>University ID
                <input name="university_id"
                       pattern="[0-9]+"
                       maxlength="20"
                       placeholder="Enter ID" required>
            </label>

        </div>

        <label>Message

            <textarea name="message" required
                placeholder="Enter exchange details"></textarea>

        </label>

        <button type="submit">Send Request</button>

    </form>

</section>

<section>

    <h2>Request history</h2>

    <div class="table-wrap">

        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Requester</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($requests->num_rows === 0): ?>

                    <tr>
                        <td colspan="5">No exchange requests yet.</td>
                    </tr>

                <?php endif; ?>

                <?php while ($request = $requests->fetch_assoc()): ?>

                    <tr>

                        <td><?= clean($request["title"]) ?></td>

                        <td><?= clean($request["student_name"]) ?></td>

                        <td><?= clean($request["message"]) ?></td>

                        <td><?= clean($request["status"]) ?></td>

                        <td>

                            <?php if ($request["status"] === "Pending"): ?>

                                <form method="post" class="inline">

                                    <input type="hidden" name="csrf"
                                           value="<?= clean(csrf_token()) ?>">

                                    <input type="hidden" name="request_id"
                                           value="<?= $request["request_id"] ?>">

                                    <button class="small" name="decision"
                                            value="Accepted">
                                        Accept
                                    </button>

                                    <button class="small" name="decision"
                                            value="Rejected">
                                        Reject
                                    </button>

                                </form>

                            <?php else: ?>

                                Completed

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</section>

<?php page_end(); ?>