<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$message = "";
$message_type = "";
$book_id = (int) ($_GET["id"] ?? $_POST["book_id"] ?? 0);

if ($book_id < 1) {
    header("Location: view_books.php?type=error&message=" . urlencode("Invalid book selected."));
    exit;
}

$book_stmt = $conn->prepare("SELECT id, title, author, quantity FROM books WHERE id = ? LIMIT 1");
$book_stmt->bind_param("i", $book_id);
$book_stmt->execute();
$book = $book_stmt->get_result()->fetch_assoc();
$book_stmt->close();

if (!$book) {
    header("Location: view_books.php?type=error&message=" . urlencode("Book not found."));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $quantity = (int) ($_POST["quantity"] ?? -1);

    if ($title === "" || $author === "") {
        $message = "Title and author are required.";
        $message_type = "error";
    } elseif ($quantity < 0) {
        $message = "Quantity cannot be negative.";
        $message_type = "error";
    } else {
        $duplicate_stmt = $conn->prepare("SELECT id FROM books WHERE title = ? AND author = ? AND id != ? LIMIT 1");
        $duplicate_stmt->bind_param("ssi", $title, $author, $book_id);
        $duplicate_stmt->execute();
        $duplicate_book = $duplicate_stmt->get_result()->fetch_assoc();
        $duplicate_stmt->close();

        if ($duplicate_book) {
            $message = "Another book with the same title and author already exists.";
            $message_type = "error";
        } else {
            $update_stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ssii", $title, $author, $quantity, $book_id);

            if ($update_stmt->execute()) {
                $update_stmt->close();
                header("Location: view_books.php?type=success&message=" . urlencode("Book details updated successfully."));
                exit;
            }

            $update_stmt->close();
            $message = "Unable to update the selected book.";
            $message_type = "error";
        }
    }

    $book["title"] = $title;
    $book["author"] = $author;
    $book["quantity"] = max(0, $quantity);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#e0f2fe_45%,#ede9fe_100%)]">
    <div class="mx-auto max-w-4xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-sky-300">Catalog Update</p>
                <h1 class="mt-3 text-3xl font-bold">Edit Book Details</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Update inventory information without creating duplicate records.</p>
            </div>
            <a href="view_books.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Available Books</a>
        </div>

        <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
            <?php if ($message !== "") { ?>
                <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900">Book Information</h2>
                <p class="mt-1 text-sm text-slate-500">Change the title, author, or available quantity for this record.</p>
            </div>

            <form method="post" class="space-y-5">
                <input type="hidden" name="book_id" value="<?php echo (int) $book["id"]; ?>">

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Book Title</label>
                    <input type="text" name="title" required value="<?php echo htmlspecialchars($book["title"]); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Author Name</label>
                    <input type="text" name="author" required value="<?php echo htmlspecialchars($book["author"]); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Available Quantity</label>
                    <input type="number" name="quantity" min="0" required value="<?php echo (int) $book["quantity"]; ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                </div>

                <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 font-semibold text-white transition hover:bg-slate-800">
                    Update Book
                </button>
            </form>
        </div>
    </div>
</body>
</html>
