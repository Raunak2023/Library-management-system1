<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$message = "";
$message_type = "";

function buildGeneratedRollNumber(mysqli $conn): string
{
    do {
        $candidate = "TEMP" . date("His") . rand(100, 999);
        $check_stmt = $conn->prepare("SELECT id FROM students WHERE roll_no = ? LIMIT 1");
        $check_stmt->bind_param("s", $candidate);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();
    } while ($exists);

    return $candidate;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = (int) ($_POST["student_id"] ?? 0);
    $new_student_name = trim($_POST["new_student_name"] ?? "");
    $book_id = (int) ($_POST["book_id"] ?? 0);

    if ($book_id < 1) {
        $message = "Select a book before issuing.";
        $message_type = "error";
    } elseif ($student_id < 1 && $new_student_name === "") {
        $message = "Select an existing student or type a new student name.";
        $message_type = "error";
    } else {
        try {
            $conn->begin_transaction();

            $student = null;

            if ($new_student_name !== "") {
                $generated_roll_no = buildGeneratedRollNumber($conn);
                $default_class = "Pending";
                $create_student_stmt = $conn->prepare("INSERT INTO students (name, class, roll_no) VALUES (?, ?, ?)");
                $create_student_stmt->bind_param("sss", $new_student_name, $default_class, $generated_roll_no);

                if (!$create_student_stmt->execute()) {
                    throw new Exception("Unable to create the new student record.");
                }

                $student_id = (int) $create_student_stmt->insert_id;
                $create_student_stmt->close();
                $student = [
                    "id" => $student_id,
                    "name" => $new_student_name,
                ];
            } else {
                $student_stmt = $conn->prepare("SELECT id, name FROM students WHERE id = ? LIMIT 1");
                $student_stmt->bind_param("i", $student_id);
                $student_stmt->execute();
                $student = $student_stmt->get_result()->fetch_assoc();
                $student_stmt->close();
            }

            $book_stmt = $conn->prepare("SELECT id, title, quantity FROM books WHERE id = ? LIMIT 1");
            $book_stmt->bind_param("i", $book_id);
            $book_stmt->execute();
            $book = $book_stmt->get_result()->fetch_assoc();
            $book_stmt->close();

            if (!$student) {
                throw new Exception("Selected student was not found.");
            }

            if (!$book) {
                throw new Exception("Selected book was not found.");
            }

            if ((int) $book["quantity"] < 1) {
                throw new Exception("This title is currently out of stock.");
            }

            $duplicate_stmt = $conn->prepare("
                SELECT issues.id
                FROM issues
                LEFT JOIN returns ON returns.issue_id = issues.id
                WHERE issues.book_id = ? AND issues.student_id = ? AND returns.id IS NULL
                LIMIT 1
            ");
            $duplicate_stmt->bind_param("ii", $book_id, $student_id);
            $duplicate_stmt->execute();
            $has_active_issue = $duplicate_stmt->get_result()->fetch_assoc();
            $duplicate_stmt->close();

            if ($has_active_issue) {
                throw new Exception("This student already has an active issue for the selected book.");
            }

            $issue_date = date("Y-m-d");

            $insert_stmt = $conn->prepare("INSERT INTO issues (book_id, student_id, issue_date, return_date) VALUES (?, ?, ?, NULL)");
            $insert_stmt->bind_param("iis", $book_id, $student_id, $issue_date);

            if (!$insert_stmt->execute()) {
                throw new Exception("Unable to create the issue record.");
            }
            $insert_stmt->close();

            $update_stmt = $conn->prepare("UPDATE books SET quantity = quantity - 1 WHERE id = ?");
            $update_stmt->bind_param("i", $book_id);

            if (!$update_stmt->execute()) {
                throw new Exception("Unable to update inventory.");
            }
            $update_stmt->close();

            $conn->commit();
            $message = $new_student_name !== ""
                ? "Book issued successfully and new student added."
                : "Book issued successfully.";
            $message_type = "success";
        } catch (Throwable $exception) {
            $conn->rollback();
            $message = $exception->getMessage();
            $message_type = "error";
        }
    }
}

$students = [];
$students_result = $conn->query("SELECT id, name, class, roll_no FROM students ORDER BY name ASC");
if ($students_result) {
    while ($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
    $students_result->close();
}

$books = [];
$books_result = $conn->query("SELECT id, title, author, quantity FROM books ORDER BY title ASC");
if ($books_result) {
    while ($row = $books_result->fetch_assoc()) {
        $books[] = $row;
    }
    $books_result->close();
}

$active_issues = [];
$active_result = $conn->query("
    SELECT issues.id, issues.issue_date, books.title, books.author, students.name AS student_name
    FROM issues
    INNER JOIN books ON issues.book_id = books.id
    INNER JOIN students ON issues.student_id = students.id
    LEFT JOIN returns ON returns.issue_id = issues.id
    WHERE returns.id IS NULL
    ORDER BY issues.issue_date DESC, issues.id DESC
    LIMIT 8
");
if ($active_result) {
    while ($row = $active_result->fetch_assoc()) {
        $active_issues[] = $row;
    }
    $active_result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Issue Book</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#dbeafe_45%,#dcfce7_100%)]">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-300">Circulation Desk</p>
                <h1 class="mt-3 text-3xl font-bold">Issue Books with Better Control</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Choose from real students and current inventory, prevent duplicate active loans, and keep stock synchronized safely.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <?php if (count($books) === 0 || count($students) === 0) { ?>
            <div class="mb-8 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                <?php if (count($students) === 0 && count($books) === 0) { ?>
                    Add books first. You can type a new student name directly while issuing.
                <?php } elseif (count($students) === 0) { ?>
                    No students found yet. You can type a new student name below and it will be created automatically.
                <?php } else { ?>
                    No books found. Add inventory first so there is something available to issue.
                <?php } ?>
            </div>
        <?php } ?>

        <div class="grid gap-8 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <?php if ($message !== "") { ?>
                    <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Create New Issue</h2>
                    <p class="mt-1 text-sm text-slate-500">Staff can issue books using guided selections instead of typing raw IDs manually.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Student</label>
                        <select name="student_id" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-500 focus:bg-white">
                            <option value="">Select a student</option>
                            <?php foreach ($students as $student) { ?>
                                <option value="<?php echo (int) $student["id"]; ?>" <?php echo (isset($_POST["student_id"]) && (int) $_POST["student_id"] === (int) $student["id"]) ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($student["name"] . " - Class " . $student["class"] . " - Roll " . $student["roll_no"] . " (ID " . $student["id"] . ")"); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <p class="mt-2 text-xs text-slate-500">Pick an existing student, or leave this blank and type a new student name below.</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">New Student Name</label>
                        <input type="text" name="new_student_name" value="<?php echo htmlspecialchars($_POST["new_student_name"] ?? ""); ?>" placeholder="Type a new student name" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-500 focus:bg-white">
                        <p class="mt-2 text-xs text-slate-500">If entered, a temporary student record will be created automatically with class set to Pending.</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Book</label>
                        <select name="book_id" required class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-500 focus:bg-white">
                            <option value="">Select a book</option>
                            <?php foreach ($books as $book) { ?>
                                <option value="<?php echo (int) $book["id"]; ?>" <?php echo (isset($_POST["book_id"]) && (int) $_POST["book_id"] === (int) $book["id"]) ? "selected" : ""; ?> <?php echo (int) $book["quantity"] < 1 ? "disabled" : ""; ?>>
                                    <?php echo htmlspecialchars($book["title"] . " by " . $book["author"] . " - " . $book["quantity"] . " available"); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 font-semibold text-white transition hover:bg-slate-800" <?php echo count($books) === 0 ? "disabled" : ""; ?>>
                        Issue Book
                    </button>
                </form>
            </div>

            <div class="space-y-8">
                <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-slate-900">Available Books</h2>
                        <p class="mt-1 text-sm text-slate-500">Quick stock view for circulation staff.</p>
                    </div>

                    <?php if (count($books) === 0) { ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            No inventory available yet.
                        </div>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($books as $book) { ?>
                                <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($book["title"]); ?></p>
                                            <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($book["author"]); ?></p>
                                        </div>
                                        <div class="rounded-full px-3 py-1 text-sm font-semibold <?php echo (int) $book["quantity"] > 0 ? "bg-emerald-50 text-emerald-700" : "bg-rose-50 text-rose-700"; ?>">
                                            <?php echo (int) $book["quantity"]; ?> available
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>

                <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-slate-900">Active Issues</h2>
                        <p class="mt-1 text-sm text-slate-500">Most recent currently issued books.</p>
                    </div>

                    <?php if (count($active_issues) === 0) { ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                            No active issues yet.
                        </div>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($active_issues as $issue) { ?>
                                <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                    <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($issue["title"]); ?></p>
                                    <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($issue["student_name"]); ?> issued this on <?php echo htmlspecialchars($issue["issue_date"]); ?></p>
                                    <p class="mt-3 text-xs uppercase tracking-[0.2em] text-slate-400">Issue ID <?php echo (int) $issue["id"]; ?></p>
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
