<?php
session_start();

if (!isset($_SESSION["logged_in"])) {
    header("Location: login.php");
    exit;
}

include "db.php";

$issued_books = [];
$result = $conn->query("
    SELECT
        issues.id AS issue_id,
        students.name AS student_name,
        books.title AS book_title,
        issues.issue_date,
        issues.return_date
    FROM issues
    INNER JOIN books ON issues.book_id = books.id
    INNER JOIN students ON issues.student_id = students.id
    ORDER BY issues.id DESC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $issued_books[] = $row;
    }
    $result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Issued Books</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#dcfce7_45%,#dbeafe_100%)]">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-300">Circulation View</p>
                <h1 class="mt-3 text-3xl font-bold">Issued Books</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Review issued book records along with the student name, issue date, and return status.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-900">Issued Books Table</h2>
                <p class="mt-1 text-sm text-slate-500">Data is fetched from the separate `issues`, `books`, and `students` tables.</p>
            </div>

            <?php if (count($issued_books) === 0) { ?>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm text-slate-500">
                    No issued books found.
                </div>
            <?php } else { ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full overflow-hidden rounded-2xl border border-slate-200">
                        <thead class="bg-slate-950 text-left text-sm uppercase tracking-[0.2em] text-slate-200">
                            <tr>
                                <th class="px-4 py-4">Issue ID</th>
                                <th class="px-4 py-4">Student Name</th>
                                <th class="px-4 py-4">Book Title</th>
                                <th class="px-4 py-4">Issue Date</th>
                                <th class="px-4 py-4">Return Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white text-sm text-slate-700">
                            <?php foreach ($issued_books as $issued_book) { ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-4 font-medium text-slate-900"><?php echo (int) $issued_book["issue_id"]; ?></td>
                                    <td class="px-4 py-4"><?php echo htmlspecialchars($issued_book["student_name"]); ?></td>
                                    <td class="px-4 py-4"><?php echo htmlspecialchars($issued_book["book_title"]); ?></td>
                                    <td class="px-4 py-4"><?php echo htmlspecialchars($issued_book["issue_date"]); ?></td>
                                    <td class="px-4 py-4">
                                        <?php echo $issued_book["return_date"] === null ? "Not Returned" : htmlspecialchars($issued_book["return_date"]); ?>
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
