<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $quantity = (int) ($_POST["quantity"] ?? 0);

    if ($title === "" || $author === "") {
        $message = "Title and author are required.";
        $message_type = "error";
    } elseif ($quantity < 1) {
        $message = "Quantity must be at least 1.";
        $message_type = "error";
    } else {
        $check_stmt = $conn->prepare("SELECT id, quantity FROM books WHERE title = ? AND author = ? LIMIT 1");
        $check_stmt->bind_param("ss", $title, $author);
        $check_stmt->execute();
        $existing_book = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();

        if ($existing_book) {
            $updated_quantity = (int) $existing_book["quantity"] + $quantity;
            $update_stmt = $conn->prepare("UPDATE books SET quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $updated_quantity, $existing_book["id"]);

            if ($update_stmt->execute()) {
                $message = "Existing inventory updated successfully.";
                $message_type = "success";
            } else {
                $message = "Unable to update inventory right now.";
                $message_type = "error";
            }

            $update_stmt->close();
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO books (title, author, quantity) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("ssi", $title, $author, $quantity);

            if ($insert_stmt->execute()) {
                $message = "New book added successfully.";
                $message_type = "success";
            } else {
                $message = "Unable to add the book right now.";
                $message_type = "error";
            }

            $insert_stmt->close();
        }
    }
}

$stats = [
    "total_titles" => 0,
    "total_copies" => 0,
];

$stats_result = $conn->query("SELECT COUNT(*) AS total_titles, COALESCE(SUM(quantity), 0) AS total_copies FROM books");
if ($stats_result) {
    $stats = $stats_result->fetch_assoc();
    $stats_result->close();
}

$recent_books = [];
$recent_result = $conn->query("SELECT id, title, author, quantity FROM books ORDER BY id DESC LIMIT 8");
if ($recent_result) {
    while ($row = $recent_result->fetch_assoc()) {
        $recent_books[] = $row;
    }
    $recent_result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#e0f2fe_45%,#fef3c7_100%)]">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-cyan-300">Inventory Desk</p>
                <h1 class="mt-3 text-3xl font-bold">Add Books with Clean Inventory Control</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">New titles are created instantly, and duplicate title-author pairs automatically increase stock instead of creating cluttered records.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <div class="mb-8 grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl bg-white/90 p-6 shadow-lg shadow-slate-200/60 backdrop-blur">
                <p class="text-sm font-medium text-slate-500">Total Titles</p>
                <p class="mt-2 text-3xl font-bold text-slate-900"><?php echo (int) $stats["total_titles"]; ?></p>
            </div>
            <div class="rounded-2xl bg-white/90 p-6 shadow-lg shadow-slate-200/60 backdrop-blur">
                <p class="text-sm font-medium text-slate-500">Available Copies</p>
                <p class="mt-2 text-3xl font-bold text-slate-900"><?php echo (int) $stats["total_copies"]; ?></p>
            </div>
        </div>

        <div class="grid gap-8 lg:grid-cols-[1.15fr_0.85fr]">
            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <?php if ($message !== "") { ?>
                    <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Register Inventory</h2>
                    <p class="mt-1 text-sm text-slate-500">Use clean titles and exact author names so staff can find books quickly later.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Book Title</label>
                        <input type="text" name="title" required value="<?php echo htmlspecialchars($_POST["title"] ?? ""); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-cyan-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Author Name</label>
                        <input type="text" name="author" required value="<?php echo htmlspecialchars($_POST["author"] ?? ""); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-cyan-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Quantity to Add</label>
                        <input type="number" name="quantity" min="1" required value="<?php echo htmlspecialchars($_POST["quantity"] ?? "1"); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-cyan-500 focus:bg-white">
                    </div>

                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 font-semibold text-white transition hover:bg-slate-800">
                        Save Book
                    </button>
                </form>
            </div>

            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Recent Inventory</h2>
                    <p class="mt-1 text-sm text-slate-500">Latest titles and current available stock.</p>
                </div>

                <?php if (count($recent_books) === 0) { ?>
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        No books added yet. Your first saved title will appear here.
                    </div>
                <?php } else { ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_books as $book) { ?>
                            <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($book["title"]); ?></p>
                                        <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($book["author"]); ?></p>
                                    </div>
                                    <div class="rounded-full bg-cyan-50 px-3 py-1 text-sm font-semibold text-cyan-700">
                                        <?php echo (int) $book["quantity"]; ?> in stock
                                    </div>
                                </div>
                                <p class="mt-3 text-xs uppercase tracking-[0.2em] text-slate-400">Book ID <?php echo (int) $book["id"]; ?></p>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>
