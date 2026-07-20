<?php

declare(strict_types=1);

/**
 * 日記をGeminiで分析して、DB保存用の5項目を返します。
 *
 * @return array{
 *     reply:string,
 *     summary:string,
 *     emotions:array<int,array{name:string,score:int}>,
 *     topics:array<int,string>,
 *     insight:string
 * }
 */
function analyze_journal(string $content): array
{
    if (!ai_enabled()) {
        throw new RuntimeException('Gemini APIが有効になっていません。');
    }

    $config = gemini_config();
    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim((string)($config['model'] ?? 'gemini-3.5-flash'));

    if ($apiKey === '') {
        throw new RuntimeException('Gemini APIキーが設定されていません。');
    }

    $normalizedContent = trim($content);
    $isShortEntry = mb_strlen($normalizedContent) < 40;
    $shortEntryRule = $isShortEntry
        ? '・今回は短い記録です。返答は簡潔にし、書かれていない目的・価値観・健康意識を推測しない。インサイトは「今回の短い記録だけでは、明確な傾向は判断できません。」とする。感情は文章中に明示されている場合だけ出す。話題は最大2件。'
        : '・根拠が弱い場合は無理にインサイトを作らず、「今回の記録だけでは、明確な傾向は判断できません。」とする。';

    $endpoint = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode($model)
    );

    $prompt = <<<TEXT
あなたはAIジャーナリングアプリのアシスタントです。

以下の日記を読み、ユーザーの自己理解に役立つ形で整理してください。

【日記】
{$normalizedContent}

【回答方針】
・必ず日本語で回答する
・日記に明示されている事実だけを根拠にする
・病名、障害、性格、価値観、無意識の動機を断定しない
・一度の出来事から生活習慣や人格の傾向を推測しない
・食べ物を選んだだけで、健康意識や自己管理の意思を推測しない
・過度に大げさな共感、賞賛、ポジティブ変換をしない
・入力が簡単なら、返答も簡潔にする
・インサイトは根拠がある場合だけ仮説として表現する
・感情は最大3件。感情が読み取れない場合は空配列でよい
・感情スコアは0から100の整数
・話題は最大5件
・要約は書かれた内容を忠実かつ簡潔にまとめる
{$shortEntryRule}
TEXT;

    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'reply' => [
                'type' => 'STRING',
                'description' => '日記の内容に忠実な、自然で落ち着いた日本語のコメント',
            ],
            'summary' => [
                'type' => 'STRING',
                'description' => '日記内容を簡潔かつ事実ベースでまとめた日本語の要約',
            ],
            'emotions' => [
                'type' => 'ARRAY',
                'description' => '明確に読み取れる主な感情。最大3件。読み取れない場合は空配列',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => ['type' => 'STRING', 'description' => '感情名'],
                        'score' => [
                            'type' => 'INTEGER',
                            'description' => '感情の強さ。0から100の整数',
                        ],
                    ],
                    'required' => ['name', 'score'],
                ],
            ],
            'topics' => [
                'type' => 'ARRAY',
                'description' => '日記に明示されている主な話題',
                'items' => ['type' => 'STRING'],
            ],
            'insight' => [
                'type' => 'STRING',
                'description' => '十分な根拠がある場合だけ示す自己理解の仮説。根拠がなければ明確な傾向は判断できないと返す',
            ],
        ],
        'required' => ['reply', 'summary', 'emotions', 'topics', 'insight'],
    ];

    $payload = [
        'contents' => [[
            'parts' => [['text' => $prompt]],
        ]],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
            'temperature' => 0.3,
        ],
    ];

    $curl = curl_init($endpoint);

    if ($curl === false) {
        throw new RuntimeException('cURLの初期化に失敗しました。');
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
        CURLOPT_TIMEOUT => 45,
    ]);

    $response = curl_exec($curl);

    if ($response === false) {
        $message = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('Gemini APIとの通信に失敗しました：' . $message);
    }

    $statusCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($statusCode < 200 || $statusCode >= 300) {
        $errorData = json_decode($response, true);
        $apiMessage = $errorData['error']['message'] ?? ('HTTP ' . $statusCode);
        throw new RuntimeException('Gemini APIエラー：' . $apiMessage);
    }

    $apiResponse = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    $jsonText = $apiResponse['candidates'][0]['content']['parts'][0]['text'] ?? null;

    if (!is_string($jsonText) || trim($jsonText) === '') {
        throw new RuntimeException('Geminiの回答本文を取得できませんでした。');
    }

    $analysis = json_decode($jsonText, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($analysis)) {
        throw new RuntimeException('Geminiの回答形式が正しくありません。');
    }

    foreach (['reply', 'summary', 'emotions', 'topics', 'insight'] as $requiredKey) {
        if (!array_key_exists($requiredKey, $analysis)) {
            throw new RuntimeException('Geminiの回答に必要な項目がありません：' . $requiredKey);
        }
    }

    $emotions = [];

    foreach (array_slice((array)$analysis['emotions'], 0, 3) as $emotion) {
        if (!is_array($emotion)) {
            continue;
        }

        $name = trim((string)($emotion['name'] ?? ''));

        if ($name === '') {
            continue;
        }

        $emotions[] = [
            'name' => $name,
            'score' => max(0, min(100, (int)($emotion['score'] ?? 0))),
        ];
    }

    $topicLimit = $isShortEntry ? 2 : 5;
    $topics = [];

    foreach (array_slice((array)$analysis['topics'], 0, $topicLimit) as $topic) {
        $topic = trim((string)$topic);

        if ($topic !== '') {
            $topics[] = $topic;
        }
    }

    $insight = $isShortEntry
        ? '今回の短い記録だけでは、明確な傾向は判断できません。'
        : trim((string)$analysis['insight']);

    if ($insight === '') {
        $insight = '今回の記録だけでは、明確な傾向は判断できません。';
    }

    return [
        'reply' => trim((string)$analysis['reply']),
        'summary' => trim((string)$analysis['summary']),
        'emotions' => $emotions,
        'topics' => $topics,
        'insight' => $insight,
    ];
}
