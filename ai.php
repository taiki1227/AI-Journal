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
        throw new RuntimeException(
            'Gemini APIが有効になっていません。'
        );
    }

    $config = gemini_config();
    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim((string)($config['model'] ?? 'gemini-3.5-flash'));

    if ($apiKey === '') {
        throw new RuntimeException(
            'Gemini APIキーが設定されていません。'
        );
    }

    $endpoint = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode($model)
    );

    $prompt = <<<TEXT
あなたはAIジャーナリングアプリのアシスタントです。

以下の日記を読み、ユーザーの自己理解に役立つ形で整理してください。

【日記】
{$content}

【回答方針】
・必ず日本語で回答する
・病名、障害、性格を断定しない
・過度に大げさな共感や賞賛をしない
・日記に書かれていない事実を作らない
・インサイトは「〜かもしれません」「〜の可能性があります」と仮説として表現する
・感情は最大3件
・感情スコアは0から100の整数
・話題は最大5件
・要約は簡潔にする
TEXT;

    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'reply' => [
                'type' => 'STRING',
                'description' =>
                    '日記を書いたユーザーへの自然で落ち着いた日本語のコメント',
            ],
            'summary' => [
                'type' => 'STRING',
                'description' =>
                    '日記内容を簡潔にまとめた日本語の要約',
            ],
            'emotions' => [
                'type' => 'ARRAY',
                'description' => '読み取れる主な感情。最大3件',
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
                                '感情の強さ。0から100の整数',
                        ],
                    ],
                    'required' => ['name', 'score'],
                ],
            ],
            'topics' => [
                'type' => 'ARRAY',
                'description' => '日記の主な話題。最大5件',
                'items' => [
                    'type' => 'STRING',
                ],
            ],
            'insight' => [
                'type' => 'STRING',
                'description' =>
                    '自己理解につながる可能性のある気づき。断定しない',
            ],
        ],
        'required' => [
            'reply',
            'summary',
            'emotions',
            'topics',
            'insight',
        ],
    ];

    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $prompt,
                    ],
                ],
            ],
        ],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
            'temperature' => 0.6,
        ],
    ];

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
        CURLOPT_TIMEOUT => 45,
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
        ['reply', 'summary', 'emotions', 'topics', 'insight']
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

        $score = max(
            0,
            min(100, (int)($emotion['score'] ?? 0))
        );

        $emotions[] = [
            'name' => $name,
            'score' => $score,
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

    return [
        'reply' => trim((string)$analysis['reply']),
        'summary' => trim((string)$analysis['summary']),
        'emotions' => $emotions,
        'topics' => $topics,
        'insight' => trim((string)$analysis['insight']),
    ];
}
