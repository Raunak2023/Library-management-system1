<?php
session_start();

include "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($admin && password_verify($password, $admin["password_hash"])) {
        $_SESSION["logged_in"] = true;
        $_SESSION["admin_id"] = (int) $admin["id"];
        $_SESSION["admin_username"] = $admin["username"];
        header("Location: index.php");
        exit;
    } else {
        $message = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
            <div class="mb-8 text-center">
                <h2 class="text-3xl font-bold text-slate-800">Library Login</h2>
                <p class="mt-2 text-sm text-slate-500">Sign in to manage books, issues, and returns.</p>
            </div>

            <?php if ($message !== "") { ?>
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <form method="post" class="space-y-5">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Username</label>
                    <input type="text" name="username" required class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                    <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500">
                </div>

                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 font-semibold text-white transition hover:bg-slate-800">
                    Login
                </button>
            </form>
        </div>
    </div>
</body>
</html>
