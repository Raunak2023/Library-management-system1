<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$message = "";
$message_type = "";

if (isset($_GET["message"])) {
    $message = trim((string) $_GET["message"]);
    $message_type = ($_GET["type"] ?? "") === "success" ? "success" : "error";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $book_id = (int) ($_POST["book_id"] ?? 0);

    if ($book_id < 1) {
        $message = "Invalid book selected.";
        $message_type = "error";
    } else {
        $issue_check_stmt = $conn->prepare("SELECT id FROM issues WHERE book_id = ? LIMIT 1");
        $issue_check_stmt->bind_param("i", $book_id);
        $issue_check_stmt->execute();
        $has_issue_history = $issue_check_stmt->get_result()->fetch_assoc();
        $issue_check_stmt->close();

        if ($has_issue_history) {
            $message = "This book cannot be deleted because it has issue history.";
            $message_type = "error";
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM books WHERE id = ? LIMIT 1");
            $delete_stmt->bind_param("i", $book_id);

            if ($delete_stmt->execute() && $delete_stmt->affected_rows > 0) {
                $message = "Book deleted successfully.";
                $message_type = "success";
            } else {
                $message = "Unable to delete the selected book.";
                $message_type = "error";
            }

            $delete_stmt->close();
        }
    }
}

$books = [];
$result = $conn->query("SELECT id, title, author, quantity FROM books WHERE quantity > 0 ORDER BY title ASC");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    $result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Books</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#dbeafe_45%,#ecfeff_100%)]">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-cyan-300">Inventory View</p>
                <h1 class="mt-3 text-3xl font-bold">Available Books</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Browse all books that are currently in stock and ready to issue.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
            <?php if ($message !== "") { ?>
                <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900">Books Table</h2>
                <p class="mt-1 text-sm text-slate-500">Only books with quantity greater than zero are shown here.</p>
            </div>

            <?php if (count($books) === 0) { ?>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm text-slate-500">
                    No available books found.
                </div>
            <?php } else { ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full overflow-hidden rounded-2xl border border-slate-200">
                        <thead class="bg-slate-950 text-left text-sm uppercase tracking-[0.2em] text-slate-200">
                            <tr>
                                <th class="px-4 py-4">ID</th>
                                <th class="px-4 py-4">Title</th>
                                <th class="px-4 py-4">Author</th>
                                <th class="px-4 py-4">Quantity</th>
                                <th class="px-4 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white text-sm text-slate-700">
                            <?php foreach ($books as $book) { ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-4 font-medium text-slate-900"><?php echo (int) $book["id"]; ?></td>
                                    <td class="px-4 py-4"><?php echo htmlspecialchars($book["title"]); ?></td>
                                    <td class="px-4 py-4"><?php echo htmlspecialchars($book["author"]); ?></td>
                                    <td class="px-4 py-4"><?php echo (int) $book["quantity"]; ?></td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="edit_book.php?id=<?php echo (int) $book["id"]; ?>" class="rounded-lg bg-sky-100 px-3 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-200">
                                                Edit
                                            </a>
                                            <form method="post" onsubmit="return confirm('Delete this book?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="book_id" value="<?php echo (int) $book["id"]; ?>">
                                                <button type="submit" class="rounded-lg bg-rose-100 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-200">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
</body>
</html>
