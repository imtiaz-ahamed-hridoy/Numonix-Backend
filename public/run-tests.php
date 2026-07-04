<?php

function http_request($method, $url, $headers = [], $data = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // Disable SSL verification for local dev (.test domains)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    if ($data) {
        $json = json_encode($data);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Content-Length: ' . strlen($json);
    }
    
    $headers[] = 'Accept: application/json';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['status' => $status, 'body' => json_decode($result, true), 'raw' => $result];
}

$baseUrl = 'http://leemcwest-backend.test/api';
$report = [];

// 1. Identify Guest
$guestRes = http_request('POST', "$baseUrl/guest/identify", [], [
    'device_id' => 'test_device_' . uniqid(),
    'token' => 'test_token_' . uniqid()
]);

if ($guestRes['status'] !== 200) {
    echo json_encode(['error' => 'Guest Identify Failed', 'res' => $guestRes]);
    exit;
}

$guestDeviceId = $guestRes['body']['data']['device_id'];
$guestToken = $guestRes['body']['data']['token'];
$guestFingerprint = $guestRes['body']['data']['guest_fingerprint'];

$headers = [
    "X-Guest-Device-Id: $guestDeviceId",
    "X-Guest-Token: $guestToken",
    "X-Guest-Fingerprint: $guestFingerprint"
];

$report[] = "✅ Guest Identify Successful [200]";

// 2. Get Levels
$levelsRes = http_request('GET', "$baseUrl/ear-training/levels", $headers);
if ($levelsRes['status'] !== 200 || empty($levelsRes['body']['data']['levels'])) {
    echo json_encode(['error' => 'Levels Failed', 'res' => $levelsRes]);
    exit;
}
$levelId = $levelsRes['body']['data']['levels'][0]['id'];
$report[] = "✅ Fetched Levels. Selected Level ID: $levelId [200]";

// 3. Get Quizzes
$quizzesRes = http_request('GET', "$baseUrl/ear-training/levels/quizzes/$levelId", $headers);
if ($quizzesRes['status'] !== 200 || empty($quizzesRes['body']['data']['quizzes'])) {
    echo json_encode(['error' => 'Quizzes Failed', 'res' => $quizzesRes]);
    exit;
}
$quizId = $quizzesRes['body']['data']['quizzes'][0]['id'];
$report[] = "✅ Fetched Quizzes. Selected Quiz ID: $quizId [200]";

// 4. Get Questions
$questionsRes = http_request('GET', "$baseUrl/ear-training/quizzes/questions/$quizId", $headers);
if ($questionsRes['status'] !== 200 || empty($questionsRes['body']['data'])) {
    echo json_encode(['error' => 'Questions Failed', 'res' => $questionsRes]);
    exit;
}

$answers = [];
foreach ($questionsRes['body']['data'] as $q) {
    if (!isset($q['correct_answer'])) {
        echo json_encode(['error' => 'Missing correct_answer in questions response!', 'res' => $questionsRes]);
        exit;
    }
    $answers[] = [
        'question_id' => $q['id'],
        'answer' => $q['correct_answer']
    ];
}
$report[] = "✅ Fetched Questions & Extracted Correct Answers [200]";

// 5. Submit Perfect Score
$submitRes = http_request('POST', "$baseUrl/ear-training/submit/$quizId", $headers, [
    'answers' => $answers
]);

if ($submitRes['status'] !== 200) {
    echo json_encode(['error' => 'Submit Failed', 'res' => $submitRes]);
    exit;
}

$result = $submitRes['body']['data']['result'];
if ($result['accuracy'] !== 100 || $result['score'] !== 10) {
    echo json_encode(['error' => 'Statistics mismatch!', 'res' => $submitRes]);
    exit;
}
$report[] = "✅ Submitted Quiz successfully. Assertions Passed (Accuracy: 100, Score: 10) [200]";

// 6. Test Edge Case: Missing Headers
$edgeRes = http_request('GET', "$baseUrl/ear-training/levels");
if ($edgeRes['status'] === 401 || $edgeRes['status'] === 403 || $edgeRes['status'] === 422) {
    $report[] = "✅ Edge Case Passed: Missing headers correctly blocked [" . $edgeRes['status'] . "]";
} else {
    $report[] = "❌ Edge Case Failed: Missing headers not blocked correctly! Status: " . $edgeRes['status'];
}

echo json_encode([
    'success' => true,
    'message' => 'All Postman Automation Flow Tests Executed Successfully via PHP HTTP Runner.',
    'report' => $report
]);
