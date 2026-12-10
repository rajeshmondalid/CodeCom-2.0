<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Exam/judge.php';

if (!examJudgeConfigured()) {
    fwrite(STDERR, "FAIL: check PHP cURL and set ONLINECOMPILER_API_KEY for hosted execution.\n");
    exit(1);
}

$probe = "CodeCom judge smoke test";
try {
    $result = judgeCode('python', "print(input())\n", $probe . "\n");
    if (!$result['ok'] || normalizeExamOutput($result['stage']['stdout']) !== $probe) {
        throw new RuntimeException('Expected Python to echo standard input.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, "FAIL: Python input/output check: " . $error->getMessage() . "\n");
    exit(1);
}
fwrite(STDOUT, "PASS: Python input/output check\n");

if (!in_array('--all', $argv, true)) {
    exit(0);
}

$missing = missingExamLanguages();
if ($missing) {
    fwrite(STDERR, 'FAIL: missing runtimes: ' . implode(', ', $missing) . "\n");
    exit(1);
}

$failed = [];
foreach (examLanguages() as $language => [$label, , , $starter]) {
    if ($language === 'python') {
        continue;
    }
    try {
        $result = judgeCode($language, $starter, "");
        if (!$result['ok']) {
            $failed[] = $label;
            fwrite(STDERR, "FAIL: {$label} starter did not compile/run.\n");
            continue;
        }
        fwrite(STDOUT, "PASS: {$label}\n");
    } catch (Throwable $error) {
        $failed[] = $label;
        fwrite(STDERR, "FAIL: {$label}: {$error->getMessage()}\n");
    }
}

if ($failed) {
    fwrite(STDERR, 'Failed languages: ' . implode(', ', $failed) . "\n");
    exit(1);
}

fwrite(STDOUT, count(examLanguages()) . " CodeCom languages are ready.\n");

