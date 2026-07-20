<?php

declare(strict_types=1);

/**
 * 週次・月次レポートをGeminiで生成します。
 *
 * @param array<int,array<string,mixed>> $entries
 * @param array<string,mixed>|null $previousReport
 *
 * @return array{
 *     summary:string,
 *     emotions:array<int,array{name:string,score:int}>,
 *     topics:array<int,string>,
 *     insights:array<int,string>,
 *     change:string
 * }
 */
function analyze_period_report(
    array $entries,
    string $periodType,
    string $periodStart,
    string $periodEnd,
    ?array $previousReport = null
): array {
    if (!ai_enabled()) {
        throw new RuntimeException(
            'Gemini APIが有効になっていません。'
        );
    }

    if ($entries === []) {
        throw new RuntimeException(
            '分析対象の日記がありません。'
        );
    }

    $config = gemini_config();
    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim(
        (string)($config['model'] ?? 'gemini-3.5-flash')
    );

    if ($apiKey === '') {
        throw new RuntimeException(
            'Gemini APIキーが設定されていません。'
        );
    }

    $periodLabel = $periodType === 'monthly'
        ? '月次'
        : '週次';

    $sourceJson = json_encode(
        $entries,
        JSON_UNESCAPED_UNICODE
        | JSON_PRETTY_PRINT
        | JSON_THROW_ON_ERROR
    );

    $previousJson = $previousReport === null
        ? '前回レポートなし'
        : json_encode(
            $previousReport,
            JSON_UNESCAPED_UNICODE
            | JSON_PRETTY_PRINT
            | JSON_THROW_ON_ERROR
        );

    $entryCount = count($entries);

    $prompt = <<<TEXT
あなたはAIジャーナリングアプリの振り返りアシスタントです。

{$periodStart}から{$periodEnd}までの{$periodLabel}レポートを作成してください。
分析対象の日記は{$entryCount}件です。

【今回の日記データ】
{$sourceJson}

【前回のレポート】
{$previousJson}

【厳守するルール】
・必ず日本語で回答する
・日記に書かれていない事実、動機、価値観、性格を作らない
・病名、障害、性格、心理状態を断定しない
・短い記録を無理に深読みしない
・日記が3件未満の場合は、長期的な傾向を断定せず「記録が少ないため限定的な振り返り」と明記する
・感情は文章から明確に読み取れるものだけを最大3件にする
・話題は最大5件にする
・インサイトは根拠のあるものだけを最大4件にする
・前回レポートがない場合、変化の欄には「比較できる前回レポートがありません」と記載する
・助言や診断ではなく、本人が記録を振り返るための要約にする
TEXT;

    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'summary' => [
                'type' => 'STRING',
                'description' =>
                    '対象期間の記録を根拠にした簡潔な総括',
            ],
            'emotions' => [
                'type' => 'ARRAY',
                'description' =>
                    '対象期間に明確に表れていた主な感情。最大3件',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => [
                            'type' => 'STRING',
                            'description' => '感情名',
                        ],
                        'score' => [
                            'type' => 'INTEGER',
                            'description' =>
                                '期間全体での相対的な強さ。0から100',
                        ],
                    ],
                    'required' => ['name', 'score'],
                ],
            ],
            'topics' => [
                'type' => 'ARRAY',
                'description' =>
                    '対象期間によく出た話題。最大5件',
                'items' => [
                    'type' => 'STRING',
                ],
            ],
            'insights' => [
                'type' => 'ARRAY',
                'description' =>
                    '記録から直接裏付けられる気づき。最大4件',
                'items' => [
                    'type' => 'STRING',
                ],
            ],
            'change' => [
                'type' => 'STRING',
                'description' =>
                    '前回レポートとの違い。前回がなければ比較不可と記載',
            ],
        ],
        'required' => [
            'summary',
            'emotions',
            'topics',
            'insights',
            'change',
        ],
    ];

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt],
                ],
            ],
        ],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
            'temperature' => 0.4,
        ],
    ];

    $endpoint = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode($model)
    );

    $curl = curl_init($endpoint);

    if ($curl === false) {
        throw new RuntimeException(
            'cURLの初期化に失敗しました。'
        );
    }

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($curl);

    if ($response === false) {
        $message = curl_error($curl);
        curl_close($curl);

        throw new RuntimeException(
            'Gemini APIとの通信に失敗しました：' . $message
        );
    }

    $statusCode = (int)curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );

    curl_close($curl);

    if ($statusCode < 200 || $statusCode >= 300) {
        $errorData = json_decode($response, true);
        $apiMessage =
            $errorData['error']['message']
            ?? ('HTTP ' . $statusCode);

        throw new RuntimeException(
            'Gemini APIエラー：' . $apiMessage
        );
    }

    $apiResponse = json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $jsonText =
        $apiResponse['candidates'][0]['content']['parts'][0]['text']
        ?? null;

    if (!is_string($jsonText) || trim($jsonText) === '') {
        throw new RuntimeException(
            'Geminiの回答本文を取得できませんでした。'
        );
    }

    $analysis = json_decode(
        $jsonText,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($analysis)) {
        throw new RuntimeException(
            'Geminiの回答形式が正しくありません。'
        );
    }

    foreach (
        ['summary', 'emotions', 'topics', 'insights', 'change']
        as $requiredKey
    ) {
        if (!array_key_exists($requiredKey, $analysis)) {
            throw new RuntimeException(
                'Geminiの回答に必要な項目がありません：'
                . $requiredKey
            );
        }
    }

    $emotions = [];

    foreach (
        array_slice((array)$analysis['emotions'], 0, 3)
        as $emotion
    ) {
        if (!is_array($emotion)) {
            continue;
        }

        $name = trim((string)($emotion['name'] ?? ''));

        if ($name === '') {
            continue;
        }

        $emotions[] = [
            'name' => $name,
            'score' => max(
                0,
                min(100, (int)($emotion['score'] ?? 0))
            ),
        ];
    }

    $topics = [];

    foreach (
        array_slice((array)$analysis['topics'], 0, 5)
        as $topic
    ) {
        $topic = trim((string)$topic);

        if ($topic !== '') {
            $topics[] = $topic;
        }
    }

    $insights = [];

    foreach (
        array_slice((array)$analysis['insights'], 0, 4)
        as $insight
    ) {
        $insight = trim((string)$insight);

        if ($insight !== '') {
            $insights[] = $insight;
        }
    }

    return [
        'summary' => trim((string)$analysis['summary']),
        'emotions' => $emotions,
        'topics' => $topics,
        'insights' => $insights,
        'change' => trim((string)$analysis['change']),
    ];
}
