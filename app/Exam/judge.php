<?php

class ExamJudgeOffline extends RuntimeException
{
}

class ExamJudgeBusy extends RuntimeException
{
}

function examJudgeApiKey(): string
{
    $configuredKey = defined('ONLINECOMPILER_API_KEY') ? trim(ONLINECOMPILER_API_KEY) : '';
    if ($configuredKey !== '') {
        return $configuredKey;
    }

    // Depending on the PHP handler, server variables may not be exposed by
    // getenv() (this is common with PHP-FPM on shared hosting).
    foreach ([
        getenv('ONLINECOMPILER_API_KEY'),
        $_ENV['ONLINECOMPILER_API_KEY'] ?? null,
        $_SERVER['ONLINECOMPILER_API_KEY'] ?? null,
    ] as $key) {
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }
    }

    return '';
}

function examJudgeConfigured(): bool
{
    return function_exists('curl_init') && examJudgeApiKey() !== '';
}

function examJudgeConnectionOptions(string $endpoint): array
{
    return [
        CURLOPT_URL => 'https://api.onlinecompiler.io/api/v2/piston/' . $endpoint,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ];
}

function examLanguages(): array
{
    return [
        'c' => ['C', 'main.c', 'c_cpp', "#include <stdio.h>\n\nint main(void) {\n    return 0;\n}\n"],
        'c++' => ['C++', 'main.cpp', 'c_cpp', "#include <iostream>\n\nint main() {\n    return 0;\n}\n"],
        'java' => ['Java', 'Main.java', 'java', "import java.util.*;\n\npublic class Main {\n    public static void main(String[] args) {\n    }\n}\n"],
        'python' => ['Python 3', 'main.py', 'python', "import sys\n\n# Write your solution here\n"],
        'javascript' => ['JavaScript (Node.js)', 'main.js', 'javascript', "const input = require('fs').readFileSync(0, 'utf8');\n"],
    ];
}

function examJudgeRuntimes(): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $handle = curl_init();
    curl_setopt_array($handle, examJudgeConnectionOptions('runtimes') + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: ' . examJudgeApiKey()],
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
    ]);
    $body = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_errno($handle);
    curl_close($handle);
    $runtimes = is_string($body) && $status === 200 ? json_decode($body, true) : null;
    if (!is_array($runtimes)) {
        error_log("Code judge readiness check failed (HTTP {$status}, cURL {$error}).");
    }
    return is_array($runtimes) ? $runtimes : null;
}

function missingExamLanguages(): array
{
    $runtimes = examJudgeRuntimes();
    if ($runtimes === null) {
        return array_keys(examLanguages());
    }
    $available = [];
    foreach ($runtimes as $runtime) {
        if (is_string($runtime['language'] ?? null)) {
            $available[] = strtolower($runtime['language']);
            foreach (($runtime['aliases'] ?? []) as $alias) {
                if (is_string($alias)) {
                    $available[] = strtolower($alias);
                }
            }
        }
    }
    return array_values(array_diff(array_keys(examLanguages()), array_unique($available)));
}

function normalizeExamOutput(string $output): string
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $output));
    $lines = array_map(static fn (string $line): string => rtrim($line, " \t\v\f"), $lines);
    return rtrim(implode("\n", $lines), "\n");
}

function comparePublicSample(string $output, string $expected): array
{
    $actual = normalizeExamOutput($output);
    $expectedNormalized = normalizeExamOutput($expected);
    if ($actual === $expectedNormalized) {
        return ['matches' => true, 'expected' => $expected, 'message' => 'Sample output matches.'];
    }
    $message = 'Sample output does not match. Compare your output with the expected sample, including line breaks.';
    if ($expectedNormalized !== '' && str_ends_with($actual, $expectedNormalized)) {
        $prefix = substr($actual, 0, -strlen($expectedNormalized));
        if (preg_match('/\p{L}/u', $prefix) && preg_match('/[\s:=]\z/', $prefix)) {
            $message = 'The expected sample appears after extra text. Remove prompts or labels and print only the requested result.';
        }
    }
    return ['matches' => false, 'expected' => $expected, 'message' => $message];
}

function examJudgeReady(): bool
{
    return availableExamLanguages() !== [];
}

function availableExamLanguages(): array
{
    static $available;
    if (is_array($available)) {
        return $available;
    }
    if (!examJudgeConfigured()) {
        error_log('Code judge is not configured: PHP cURL or ONLINECOMPILER_API_KEY is missing.');
        return [];
    }
    $available = array_diff_key(examLanguages(), array_flip(missingExamLanguages()));
    return $available;
}

function judgeCode(string $language, string $source, string $stdin): array
{
    $response = examJudgePost(examJudgeConnectionOptions('execute'), [
        'language' => $language,
        'version' => '*',
        'files' => [['name' => examLanguages()[$language][1], 'content' => $source]],
        'stdin' => $stdin,
        'compile_timeout' => 10000,
        'run_timeout' => 3000,
        'compile_memory_limit' => 536870912,
        'run_memory_limit' => 536870912,
    ], 30);
    foreach (['compile', 'run'] as $name) {
        if ($name === 'compile' && !isset($response[$name])) {
            continue;
        }
        $stage = $response[$name] ?? [];
        if (!is_string($stage['stdout'] ?? null) || !is_string($stage['stderr'] ?? null)
            || !array_key_exists('code', $stage) || ($stage['status'] ?? null) === 'XX') {
            throw new RuntimeException('Invalid judge response.');
        }
        $ok = $stage['code'] === 0 && empty($stage['signal']) && empty($stage['status']);
        if (!$ok || $name === 'run') {
            return ['ok' => $ok, 'stage' => $stage];
        }
    }
    throw new RuntimeException('Missing judge result.');
}

function examJudgePost(array $connection, array $payload, int $timeout): array
{
    if (!examJudgeConfigured()) {
        throw new RuntimeException('The judge requires PHP cURL and ONLINECOMPILER_API_KEY.');
    }
    $headers = ['Content-Type: application/json', 'Authorization: ' . examJudgeApiKey()];

    $body = '';
    $retryAfter = null;
    $handle = curl_init();
    curl_setopt_array($handle, $connection + [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$retryAfter): int {
            if (stripos($line, 'Retry-After:') === 0) {
                $value = trim(substr($line, strlen('Retry-After:')));
                $date = ctype_digit($value) ? null : strtotime($value);
                $retryAfter = $date === null ? (int) $value : ($date === false ? null : max(0, $date - time()));
            }
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 65536) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    $deadline = microtime(true) + $timeout;
    $success = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    if ($status === 429) {
        // Retry once within the original request budget and spread concurrent retries.
        $delay = max(1, $retryAfter ?? 2) + random_int(0, 750) / 1000;
        if ($delay <= 6 && $deadline - microtime(true) > $delay + 1) {
            usleep((int) ($delay * 1000000));
            $body = '';
            curl_setopt($handle, CURLOPT_TIMEOUT_MS, max(1, (int) (($deadline - microtime(true)) * 1000)));
            $success = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        }
    }
    $error = curl_errno($handle);
    curl_close($handle);
    if (in_array($error, [CURLE_COULDNT_CONNECT, CURLE_COULDNT_RESOLVE_HOST, CURLE_OPERATION_TIMEDOUT], true)) {
        throw new ExamJudgeOffline('The code judge did not respond.');
    }
    if ($status === 429) {
        throw new ExamJudgeBusy('OnlineCompiler.io returned HTTP 429.');
    }
    if ($status === 401 || $status === 403) {
        throw new RuntimeException('The code judge rejected its credentials.');
    }
    if (!$success || $status !== 200) {
        throw new RuntimeException("The code judge request failed (HTTP {$status}, cURL {$error}).");
    }
    return json_decode($body, true, 32, JSON_THROW_ON_ERROR);
}

function judgeSubmission(string $language, string $source, array $cases): string
{
    // Native compiler IDs used by OnlineCompiler.io's batch grading endpoint.
    $compilers = [
        'c' => 'gcc-15',
        'c++' => 'g++-15',
        'java' => 'openjdk-25',
        'python' => 'python-3.14',
        'javascript' => 'nodejs-24',
    ];
    $tests = [];
    foreach ($cases as [$input, $expected]) {
        $tests[] = ['input' => $input, 'expected_output' => $expected, 'hidden' => true];
    }
    $result = examJudgePost([
        CURLOPT_URL => 'https://api.onlinecompiler.io/api/run-tests/',
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ], [
        'compiler' => $compilers[$language],
        'code' => $source,
        'tests' => $tests,
        'checker' => 'trim',
        'time_limit' => 3,
        'stop_on_failure' => true,
    ], 65);

    $verdict = $result['verdict'] ?? null;
    if ($verdict === 'incomplete') {
        throw new ExamJudgeBusy('The judge could not start every test in time.');
    }
    foreach ($result['tests'] ?? [] as $test) {
        if (($test['verdict'] ?? null) === 'internal_error') {
            throw new RuntimeException('The judge could not run a hidden test.');
        }
    }
    if (($result['total'] ?? null) !== count($tests)) {
        throw new RuntimeException('Unexpected hidden test count from the judge.');
    }
    if ($verdict === 'accepted' && ($result['passed'] ?? null) === count($tests)) {
        return 'accepted';
    }
    if (in_array($verdict, ['wrong_answer', 'compilation_error', 'runtime_error',
        'time_limit_exceeded', 'memory_limit_exceeded', 'output_limit_exceeded'], true)) {
        return $verdict;
    }
    throw new RuntimeException('Unexpected hidden test verdict from the judge.');
}
