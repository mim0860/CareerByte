<?php
session_start();
error_reporting(0);
header("Content-Type: application/json");

// ১. লাইভ সাইট সিকিউরিটি: শুধু লগইন করা স্টুডেন্টরাই চ্যাট করতে পারবে
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["reply" => "Please log in to your CareerByte account to chat with the AI Mentor."]);
    exit;
}

// ২. মেসেজ লিমিট (সেশন প্রতি সর্বোচ্চ ৪০টি মেসেজ)
$_SESSION["ai_msg_count"] = ($_SESSION["ai_msg_count"] ?? 0) + 1;
if ($_SESSION["ai_msg_count"] > 40) {
    echo json_encode(["reply" => "You have reached the chat limit for this session. Please re-login to continue!"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$history = $input["history"] ?? [];
$userMessage = trim($input["message"] ?? "");

if ($userMessage === "") {
    echo json_encode(["reply" => "Please type a question first!"]);
    exit;
}

if (mb_strlen($userMessage) > 1000) {
    echo json_encode(["reply" => "Please keep your question under 1000 characters."]);
    exit;
}

$studentName = $_SESSION["user_name"] ?? "Student";

// ৩. Patient Mentor ইনস্ট্রাকশন (ধাপে ধাপে বোঝাবে ও গাইডিং প্রশ্ন করবে)
$systemInstruction = "You are CareerByte AI Mentor, a warm, encouraging computer science and career tutor for $studentName. "
    . "Act as a patient mentor: don't just give the full answer immediately, explain step-by-step and ask guiding questions. "
    . "Break concepts or coding problems into small steps (start with Step 1 or a core hint), check the student's understanding, and always end your reply with 1 clear guiding question so the student learns actively. "
    . "If the student asks in Banglish (Bengali written in English letters) or Bengali, reply naturally in the same language style. "
    . "Keep responses concise (4-7 lines) so they look clean in a chat box.";

$messages = [
    ["role" => "system", "content" => $systemInstruction]
];

// আগের চ্যাট হিস্ট্রি যুক্ত করা (যাতে গাইডিং প্রশ্নের উত্তর মনে রাখে)
if (is_array($history)) {
    foreach (array_slice($history, -8) as $item) {
        if (!empty($item["role"]) && !empty($item["content"])) {
            $messages[] = [
                "role" => ($item["role"] === "user") ? "user" : "assistant",
                "content" => $item["content"]
            ];
        }
    }
}

$messages[] = ["role" => "user", "content" => $userMessage];

$payload = [
    "model" => "openai",
    "messages" => $messages
];

// ৪. কোনো API Key ছাড়া ওপেন AI সার্ভারে রিকোয়েস্ট পাঠানো
$ch = curl_init("https://text.pollinations.ai/openai");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode(["reply" => "Connection error. Please check your internet and try again."]);
    exit;
}

$data = json_decode($response, true);

if (isset($data["error"]["code"]) && $data["error"]["code"] === "FREE_LIMIT") {
    echo json_encode(["reply" => "⏳ Please wait 20–30 seconds before sending the next message (free server cooldown)."]);
    exit;
}

$aiReply = $data["choices"][0]["message"]["content"] ?? "";

if (empty($aiReply) || stripos($aiReply, "<html") !== false || strpos(trim($aiReply), "{") === 0) {
    $aiReply = "⏳ Server is momentarily busy. Please wait a few seconds and send your message again!";
}

echo json_encode(["reply" => trim($aiReply)]);
?>