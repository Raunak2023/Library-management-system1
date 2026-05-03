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
    $name = trim($_POST["name"] ?? "");
    $class = trim($_POST["class"] ?? "");
    $roll_no = trim($_POST["roll_no"] ?? "");

    if ($name === "" || $class === "" || $roll_no === "") {
        $message = "Name, class, and roll no are required.";
        $message_type = "error";
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM students WHERE roll_no = ? LIMIT 1");
        $check_stmt->bind_param("s", $roll_no);
        $check_stmt->execute();
        $existing_student = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();

        if ($existing_student) {
            $message = "This roll number already exists.";
            $message_type = "error";
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO students (name, class, roll_no) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $name, $class, $roll_no);

            if ($insert_stmt->execute()) {
                $message = "Student added successfully.";
                $message_type = "success";
                $_POST = [];
            } else {
                $message = "Unable to add student right now.";
                $message_type = "error";
            }

            $insert_stmt->close();
        }
    }
}

$recent_students = [];
$students_result = $conn->query("SELECT id, name, class, roll_no FROM students ORDER BY id DESC LIMIT 8");
if ($students_result) {
    while ($row = $students_result->fetch_assoc()) {
        $recent_students[] = $row;
    }
    $students_result->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[linear-gradient(160deg,#f8fafc_0%,#ede9fe_45%,#e0f2fe_100%)]">
    <div class="mx-auto max-w-5xl px-4 py-10">
        <div class="mb-8 flex flex-col gap-4 rounded-[28px] bg-slate-950 px-8 py-8 text-white shadow-2xl md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-sky-300">Student Registry</p>
                <h1 class="mt-3 text-3xl font-bold">Add Student</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">Create student records with class and roll number so issuing books stays organized.</p>
            </div>
            <a href="index.php" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition hover:bg-white/20">Back to Dashboard</a>
        </div>

        <div class="grid gap-8 lg:grid-cols-[1fr_0.9fr]">
            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <?php if ($message !== "") { ?>
                    <div class="mb-6 rounded-2xl border px-4 py-3 text-sm <?php echo $message_type === "success" ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-rose-200 bg-rose-50 text-rose-700"; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Student Details</h2>
                    <p class="mt-1 text-sm text-slate-500">Fill in the student information below.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Name</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST["name"] ?? ""); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Class</label>
                        <input type="text" name="class" required value="<?php echo htmlspecialchars($_POST["class"] ?? ""); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">Roll No</label>
                        <input type="text" name="roll_no" required value="<?php echo htmlspecialchars($_POST["roll_no"] ?? ""); ?>" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none transition focus:border-sky-500 focus:bg-white">
                    </div>

                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 font-semibold text-white transition hover:bg-slate-800">
                        Save Student
                    </button>
                </form>
            </div>

            <div class="rounded-[28px] bg-white p-8 shadow-xl shadow-slate-200/70">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">Recent Students</h2>
                    <p class="mt-1 text-sm text-slate-500">Latest student records added to the system.</p>
                </div>

                <?php if (count($recent_students) === 0) { ?>
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        No students added yet.
                    </div>
                <?php } else { ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_students as $student) { ?>
                            <div class="rounded-2xl border border-slate-200 px-4 py-4">
                                <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($student["name"]); ?></p>
                                <p class="mt-1 text-sm text-slate-500">Class <?php echo htmlspecialchars($student["class"]); ?></p>
                                <p class="mt-2 text-xs uppercase tracking-[0.2em] text-slate-400">Roll No <?php echo htmlspecialchars($student["roll_no"]); ?></p>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>
