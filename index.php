<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$admin_name = $_SESSION["admin_username"] ?? "Admin";

$stats = [
    "titles" => 0,
    "copies" => 0,
    "students" => 0,
    "active_issues" => 0,
    "returned_books" => 0,
    "low_stock" => 0,
];

$books_stats = $conn->query("
    SELECT
        COUNT(*) AS titles,
        COALESCE(SUM(quantity), 0) AS copies,
        SUM(CASE WHEN quantity BETWEEN 1 AND 2 THEN 1 ELSE 0 END) AS low_stock
    FROM books
");
if ($books_stats) {
    $book_row = $books_stats->fetch_assoc();
    $stats["titles"] = (int) $book_row["titles"];
    $stats["copies"] = (int) $book_row["copies"];
    $stats["low_stock"] = (int) $book_row["low_stock"];
    $books_stats->close();
}

$students_stats = $conn->query("SELECT COUNT(*) AS students FROM students");
if ($students_stats) {
    $stats["students"] = (int) $students_stats->fetch_assoc()["students"];
    $students_stats->close();
}

$issues_stats = $conn->query("
    SELECT COUNT(*) AS active_issues
    FROM issues
    LEFT JOIN returns ON returns.issue_id = issues.id
    WHERE returns.id IS NULL
");
if ($issues_stats) {
    $stats["active_issues"] = (int) $issues_stats->fetch_assoc()["active_issues"];
    $issues_stats->close();
}

$returns_stats = $conn->query("SELECT COUNT(*) AS returned_books FROM returns");
if ($returns_stats) {
    $stats["returned_books"] = (int) $returns_stats->fetch_assoc()["returned_books"];
    $returns_stats->close();
}

$recent_books = [];
$recent_books_result = $conn->query("SELECT id, title, author, quantity FROM books ORDER BY id DESC LIMIT 5");
if ($recent_books_result) {
    while ($row = $recent_books_result->fetch_assoc()) {
        $recent_books[] = $row;
    }
    $recent_books_result->close();
}

$recent_issues = [];
$recent_issues_result = $conn->query("
    SELECT issues.id, issues.issue_date, returns.return_date, books.title, students.name AS student_name
    FROM issues
    INNER JOIN books ON issues.book_id = books.id
    INNER JOIN students ON issues.student_id = students.id
    LEFT JOIN returns ON returns.issue_id = issues.id
    ORDER BY issues.id DESC
    LIMIT 6
");
if ($recent_issues_result) {
    while ($row = $recent_issues_result->fetch_assoc()) {
        $recent_issues[] = $row;
    }
    $recent_issues_result->close();
}

$low_stock_books = [];
$low_stock_result = $conn->query("
    SELECT id, title, author, quantity
    FROM books
    WHERE quantity BETWEEN 1 AND 2
    ORDER BY quantity ASC, title ASC
    LIMIT 4
");
if ($low_stock_result) {
    while ($row = $low_stock_result->fetch_assoc()) {
        $low_stock_books[] = $row;
    }
    $low_stock_result->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top,_#dbeafe_0%,_#f8fafc_38%,_#fff7ed_100%)] text-slate-900">
    <div class="absolute inset-x-0 top-0 -z-10 h-72 bg-[linear-gradient(120deg,rgba(15,23,42,0.96),rgba(14,116,144,0.92),rgba(120,53,15,0.88))]"></div>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <nav class="mb-8 rounded-[28px] border border-white/10 bg-slate-950/85 px-6 py-4 text-white shadow-2xl backdrop-blur">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 text-lg font-bold text-cyan-200">
                        LMS
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-cyan-300">Admin Console</p>
                        <h1 class="mt-1 text-2xl font-bold">Library Dashboard</h1>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-slate-200">
                        <span class="font-semibold text-white"><?php echo htmlspecialchars($admin_name); ?></span>
                        <span class="mx-2 text-slate-500">|</span>
                        <?php echo htmlspecialchars(date("F j, Y")); ?>
                    </div>
                    <div class="flex flex-wrap gap-2 text-sm">
                        <!-- <a href="view_books.php" class="rounded-xl border border-white/10 bg-white/5 px-4 py-2 transition hover:bg-white/10">Books</a>
                        <a href="view_issued_books.php" class="rounded-xl border border-white/10 bg-white/5 px-4 py-2 transition hover:bg-white/10">Issued</a>
                        <a href="return_book.php" class="rounded-xl border border-white/10 bg-white/5 px-4 py-2 transition hover:bg-white/10">Returns</a> -->
                        <a href="logout.php" class="rounded-xl bg-rose-500/90 px-4 py-2 font-medium text-white transition hover:bg-rose-500">Logout</a>
                    </div>
                </div>
            </div>
        </nav>

        <section class="mb-8 grid gap-6 lg:grid-cols-[1.45fr_0.85fr]">
            <div class="rounded-[32px] border border-slate-200/60 bg-white/85 p-8 shadow-xl shadow-slate-200/60 backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-sky-700">Operations Overview</p>
                <h2 class="mt-4 max-w-3xl text-4xl font-bold tracking-tight text-slate-950">Manage books, circulation, and student records from one organized control center.</h2>
                <p class="mt-4 max-w-2xl text-sm leading-6 text-slate-600">The dashboard highlights stock position, active loans, and the fastest routes to daily tasks so the admin can work without jumping between scattered pages.</p>

                <!-- <div class="mt-8 flex flex-wrap gap-3">
                    <a href="add_book.php" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Add New Book</a>
                    <a href="issue_book.php" class="rounded-2xl bg-emerald-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-600">Issue Book</a>
                    <a href="add_student.php" class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Register Student</a>
                </div> -->
            </div>

            <!-- <div class="rounded-[32px] border border-amber-200/60 bg-[linear-gradient(145deg,#fff7ed,#fef3c7)] p-8 shadow-xl shadow-amber-100/70">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-amber-700">Attention Area</p>
                <h3 class="mt-4 text-2xl font-bold text-slate-900">Stock Watch</h3>
                <p class="mt-2 text-sm text-slate-600">Titles with very limited copies are surfaced here so the admin can restock before circulation slows down.</p>

                <div class="mt-6 rounded-2xl bg-white/80 p-5">
                    <p class="text-sm font-medium text-slate-500">Low Stock Titles</p>
                    <p class="mt-2 text-3xl font-bold text-slate-950"><?php echo $stats["low_stock"]; ?></p>
                </div>

                <?php if (count($low_stock_books) === 0) { ?>
                    <div class="mt-4 rounded-2xl border border-dashed border-amber-300 bg-white/60 px-4 py-5 text-sm text-slate-600">
                        Inventory looks healthy. No titles are currently sitting at low stock.
                    </div>
                <?php } else { ?>
                    <div class="mt-4 space-y-3">
                        <?php foreach ($low_stock_books as $book) { ?>
                            <div class="rounded-2xl bg-white/75 px-4 py-4">
                                <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($book["title"]); ?></p>
                                <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($book["author"]); ?></p>
                                <p class="mt-2 text-xs font-semibold uppercase tracking-[0.2em] text-amber-700"><?php echo (int) $book["quantity"]; ?> copies left</p>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div> -->
        </section>

        <section class="mb-8 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50">
                <p class="text-sm font-medium text-slate-500">Book Titles</p>
                <p class="mt-3 text-4xl font-bold text-slate-950"><?php echo $stats["titles"]; ?></p>
                <p class="mt-2 text-sm text-slate-500">Registered titles in the catalog.</p>
            </div>

            <div class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50">
                <p class="text-sm font-medium text-slate-500">Available Copies</p>
                <p class="mt-3 text-4xl font-bold text-slate-950"><?php echo $stats["copies"]; ?></p>
                <p class="mt-2 text-sm text-slate-500">Copies ready for issue right now.</p>
            </div>

            <div class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50">
                <p class="text-sm font-medium text-slate-500">Students</p>
                <p class="mt-3 text-4xl font-bold text-slate-950"><?php echo $stats["students"]; ?></p>
                <p class="mt-2 text-sm text-slate-500">Students currently registered.</p>
            </div>

            <div class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50">
                <p class="text-sm font-medium text-slate-500">Active Issues</p>
                <p class="mt-3 text-4xl font-bold text-slate-950"><?php echo $stats["active_issues"]; ?></p>
                <p class="mt-2 text-sm text-slate-500">Books still out with students.</p>
            </div>

            <div class="rounded-[26px] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50">
                <p class="text-sm font-medium text-slate-500">Returned Books</p>
                <p class="mt-3 text-4xl font-bold text-slate-950"><?php echo $stats["returned_books"]; ?></p>
                <p class="mt-2 text-sm text-slate-500">Completed returns on record.</p>
            </div>
        </section>

        <section class="mb-8 rounded-[32px] border border-slate-200 bg-white/85 p-8 shadow-xl shadow-slate-200/60 backdrop-blur">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-indigo-700">Quick Actions</p>
                    <h2 class="mt-3 text-3xl font-bold text-slate-950">Daily Library Operations</h2>
                    <p class="mt-2 text-sm text-slate-500">Everything the admin needs for catalog, student management, and circulation in one place.</p>
                </div>
            </div>

            <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <a href="add_student.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-sky-600">Students</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">Add Student</h3>
                    <p class="mt-2 text-sm text-slate-500">Create new student records with class and roll number.</p>
                    <p class="mt-6 text-sm font-semibold text-sky-700 group-hover:text-sky-800">Open Student Form</p>
                </a>

                <a href="add_book.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-cyan-600">Inventory</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">Add Book</h3>
                    <p class="mt-2 text-sm text-slate-500">Register titles and increase available copies without duplication.</p>
                    <p class="mt-6 text-sm font-semibold text-cyan-700 group-hover:text-cyan-800">Manage Inventory</p>
                </a>

                <a href="issue_book.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-emerald-600">Circulation</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">Issue Book</h3>
                    <p class="mt-2 text-sm text-slate-500">Assign books to students with stock-aware issue control.</p>
                    <p class="mt-6 text-sm font-semibold text-emerald-700 group-hover:text-emerald-800">Start New Issue</p>
                </a>

                <a href="return_book.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">Returns</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">Return Book</h3>
                    <p class="mt-2 text-sm text-slate-500">Close open loans and restore quantities automatically.</p>
                    <p class="mt-6 text-sm font-semibold text-amber-700 group-hover:text-amber-800">Process Return</p>
                </a>

                <a href="view_books.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-600">Catalog</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">View Available Books</h3>
                    <p class="mt-2 text-sm text-slate-500">Review books currently in stock in a clean searchable-style table.</p>
                    <p class="mt-6 text-sm font-semibold text-indigo-700 group-hover:text-indigo-800">Open Catalog View</p>
                </a>

                <a href="view_issued_books.php" class="group rounded-[28px] border border-slate-200 bg-[linear-gradient(180deg,#ffffff,#f8fafc)] p-6 transition hover:-translate-y-1 hover:shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-emerald-700">Reports</p>
                    <h3 class="mt-4 text-2xl font-bold text-slate-900">View Issued Books</h3>
                    <p class="mt-2 text-sm text-slate-500">See every issued record with student name, dates, and return status.</p>
                    <p class="mt-6 text-sm font-semibold text-emerald-800 group-hover:text-emerald-900">Open Issue Report</p>
                </a>
            </div>
        </section>

        <section class="grid gap-8 xl:grid-cols-[1fr_1fr]">
            <div class="rounded-[32px] border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/60">
                <div class="mb-6 flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-cyan-700">Inventory Feed</p>
                        <h2 class="mt-3 text-2xl font-bold text-slate-950">Recent Books</h2>
                        <p class="mt-1 text-sm text-slate-500">Latest titles and stock updates recorded in the system.</p>
                    </div>
                    <a href="view_books.php" class="text-sm font-semibold text-cyan-700 hover:text-cyan-800">View All</a>
                </div>

                <?php if (count($recent_books) === 0) { ?>
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        No books in inventory yet.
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
                                        <?php echo (int) $book["quantity"]; ?> copies
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

            <div class="rounded-[32px] border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/60">
                <div class="mb-6 flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-700">Circulation Feed</p>
                        <h2 class="mt-3 text-2xl font-bold text-slate-950">Latest Activity</h2>
                        <p class="mt-1 text-sm text-slate-500">Recent issue and return activity across the library.</p>
                    </div>
                    <a href="view_issued_books.php" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">View Report</a>
                </div>

                <?php if (count($recent_issues) === 0) { ?>
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        No issue activity recorded yet.
                    </div>
                <?php } else { ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_issues as $issue) { ?>
                            <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($issue["title"]); ?></p>
                                        <p class="mt-1 text-sm text-slate-500"><?php echo htmlspecialchars($issue["student_name"]); ?> on <?php echo htmlspecialchars($issue["issue_date"]); ?></p>
                                    </div>
                                    <div class="rounded-full px-3 py-1 text-sm font-semibold <?php echo $issue["return_date"] === null ? "bg-amber-50 text-amber-700" : "bg-emerald-50 text-emerald-700"; ?>">
                                        <?php echo $issue["return_date"] === null ? "Open" : "Returned"; ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>
    </div>
</body>
</html>
