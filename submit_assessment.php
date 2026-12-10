<?php

session_start();
include "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: assessment.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$skill_id = isset($_POST["skill_id"]) ? (int)$_POST["skill_id"] : 0;
$answers = $_POST["answers"] ?? [];

if ($skill_id <= 0 || !is_array($answers)) {
    die("Invalid assessment submission.");
}

// Get all assessment questions for this skill
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, correct_option
     FROM questions
     WHERE skill_id = ?
     AND question_type = 'assessment'
     ORDER BY id"
);

mysqli_stmt_bind_param($stmt, "i", $skill_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$questions = [];

while ($row = mysqli_fetch_assoc($result)) {
    $questions[] = $row;
}

mysqli_stmt_close($stmt);

$total_questions = count($questions);

if ($total_questions === 0) {
    die("No assessment questions found for this skill.");
}

// Check that every question has been answered
if (count($answers) !== $total_questions) {
    die("Please answer all assessment questions.");
}

$correct_answers = 0;
$checked_answers = [];

// Verify each answer using the database's correct_option
foreach ($questions as $question) {

    $question_id = (int)$question["id"];

    if (!isset($answers[$question_id])) {
        die("An answer is missing. Please try again.");
    }

    $selected_option = strtoupper(trim($answers[$question_id]));

    if (!in_array($selected_option, ["A", "B", "C", "D"], true)) {
        die("Invalid answer option.");
    }

    $is_correct = (
        $selected_option === strtoupper($question["correct_option"])
    ) ? 1 : 0;

    if ($is_correct) {
        $correct_answers++;
    }

    $checked_answers[] = [
        "question_id" => $question_id,
        "selected_option" => $selected_option,
        "is_correct" => $is_correct
    ];
}

// Calculate percentage score
$score = round(($correct_answers / $total_questions) * 100, 2);

try {

    mysqli_begin_transaction($conn);

    // Save assessment attempt
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO assessment_attempts
         (user_id, skill_id, total_questions, correct_answers, score, completed_at)
         VALUES (?, ?, ?, ?, ?, NOW())"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iiiid",
        $user_id,
        $skill_id,
        $total_questions,
        $correct_answers,
        $score
    );

    mysqli_stmt_execute($stmt);

    $attempt_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    // Save every submitted answer
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO assessment_answers
         (attempt_id, question_id, selected_option, is_correct)
         VALUES (?, ?, ?, ?)"
    );

    foreach ($checked_answers as $answer) {

        mysqli_stmt_bind_param(
            $stmt,
            "iisi",
            $attempt_id,
            $answer["question_id"],
            $answer["selected_option"],
            $answer["is_correct"]
        );

        mysqli_stmt_execute($stmt);
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: result.php?attempt_id=" . $attempt_id);
    exit();

} catch (Throwable $e) {

    mysqli_rollback($conn);

    error_log($e->getMessage());

    die("Something went wrong while saving your result. Please try again.");
}
?>