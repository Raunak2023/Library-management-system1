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
    $issue_id = (int) ($_POST["issue_id"] ?? 0);

    if ($issue_id < 1) {
        $message = "Select an active issue record to continue.";
        $message_type = "error";
    } else {
        try {
            $conn->begin_transaction();

            $issue_stmt = $conn->prepare("
                SELECT issues.id, issues.book_id, issues.student_id, returns.id AS return_id
                FROM issues
                LEFT JOIN returns ON returns.issue_id = issues.id
                WHERE issues.id = ?
                LIMIT 1
            ");
            $issue_stmt->bind_param("i", $issue_id);
            $issue_stmt->execute();
            $issue = $issue_stmt->get_result()->fetch_assoc();
            $issue_stmt->close();

            if (!$issue) {
                throw new Exception("Issue record not found.");
            }

            if ($issue["return_id"] !== null) {
                throw new Exception("This issue has already been returned.");
            }

            $return_date = date("Y-m-d");
            $insert_return_stmt = $conn->prepare("INSERT INTO returns (issue_id, book_id, student_id, return_date) VALUES (?, ?, ?, ?)");
            $insert_return_stmt->bind_param("iiis", $issue_id, $issue["book_id"], $issue["student_id"], $return_date);

            if (!$insert_return_stmt->execute()) {
                throw new Exception("Unable to save the return record.");
            }
            $insert_return_stmt->close();

            $update_issue_stmt = $conn->prepare("UPDATE issues SET return_date = ? WHERE id = ?");
            $update_issue_stmt->bind_param("si", $return_date, $issue_id);
            $update_issue_stmt->execute();
            $update_issue_stmt->close();

            $update_book_stmt = $conn->prepare("UPDATE books SET quantity = quantity + 1 WHERE id = ?");
            $update_book_stmt->bind_param("i", $issue["book_id"]);

            if (!$update_book_stmt->execute()) {
                throw new Exception("Unable to restore the book quantity.");
            }
            $update_book_stmt->close();

            $conn->commit();
            $message = "Book returned successfully.";
            $message_type = "success";
        } catch (Throwable $exception) {
            $conn->rollback();
            $message = $exception->getMessage();
            $message_type = "error";
        }
    }
}

$active_issues = [];
$active_result = $conn->query("
    SELECT issues.id, issues.issue_date, books.title, books.author, students.name AS student_name
    FROM issues
    INNER JOIN books ON issues.book_id = books.id
    INNER JOIN students ON issues.student_id = students.id
    LEFT JOIN returns ON returns.issue_id = issues.id
    WHERE returns.id IS NULL
    ORDER BY issues.issue_date ASC, issues.id ASC
");
if ($active_result) {
    while ($row = $active_result->fetch_assoc()) {
        $active_issues[] = $row;
    }
    $active_result->close();
}

$recent_returns = [];
$returns_result = $conn->query("
    SELECT returns.id, returns.return_date, issues.issue_date, books.title, students.name AS student_name
    FROM returns
    INNER JOIN issues ON returns.issue_id = issues.id
    INNER JOIN books ON returns.book_id = books.id
    INNER JOIN students ON returns.student_id = students.id
    ORDER BY returns.return_date DESC, returns.id DESC
    LIMIT 8
");
if ($returns_result) {
    while ($row = $returns_result->fetch_assoc()) {
        $recent_returns[] = $row;
    }
    $returns_result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Return Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#fff7ed_0%,#fef3c7_45%,#ecfccb_100%)]">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-amber-300">Returns Desk</p>
                <h1 class="mt-3 text-3xl font-bold">Return Books with a Clear Loan Trail</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Close active issues from a readable list, restore inventory automatically, and keep recent return activity visible for staff.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <div class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr]">
            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <?php if ($message !== "") { ?>
                    <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Process Return</h2>
                    <p class="mt-1 text-sm text-slate-500">Select one active loan and complete the return in a single safe update.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Active Issue Record</label>
                        <select name="issue_id" required class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-amber-500 focus:bg-white">
                            <option value="">Select an active issue</option>
                            <?php foreach ($active_issues as $issue) { ?>
                                <option value="<?php echo (int) $issue["id"]; ?>" <?php echo (isset($_POST["issue_id"]) && (int) $_POST["issue_id"] === (int) $issue["id"]) ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($issue["student_name"] . " - " . $issue["title"] . " - issued " . $issue["issue_date"] . " (Issue ID " . $issue["id"] . ")"); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 font-semibold text-white transition hover:bg-slate-800" <?php echo count($active_issues) === 0 ? "disabled" : ""; ?>>
                        Return Book
                    </button>
                </form>

                <?php if (count($active_issues) === 0) { ?>
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        There are no open issue records to return right now.
                    </div>
                <?php } ?>
            </div>

            <div class="space-y-8">
                <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-slate-900">Open Loans</h2>
                        <p class="mt-1 text-sm text-slate-500">All issue records that are still awaiting return.</p>
                    </div>

                    <?php if (count($active_issues) === 0) { ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            No open loans found.
                        </div>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($active_issues as $issue) { ?>
                                <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                    <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($issue["title"]); ?></p>
                                    <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($issue["student_name"]); ?> borrowed this on <?php echo htmlspecialchars($issue["issue_date"]); ?></p>
                                    <p class="mt-3 text-xs uppercase tracking-[0.2em] text-slate-400">Issue ID <?php echo (int) $issue["id"]; ?></p>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>

                <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-slate-900">Recent Returns</h2>
                        <p class="mt-1 text-sm text-slate-500">Latest completed return transactions.</p>
                    </div>

                    <?php if (count($recent_returns) === 0) { ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            No books have been returned yet.
                        </div>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_returns as $return) { ?>
                                <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                    <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($return["title"]); ?></p>
                                    <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($return["student_name"]); ?> returned this on <?php echo htmlspecialchars($return["return_date"]); ?></p>
                                    <p class="mt-3 text-xs uppercase tracking-[0.2em] text-slate-400">Originally issued <?php echo htmlspecialchars($return["issue_date"]); ?></p>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
