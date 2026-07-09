<?php

namespace App\Services\ResumeScreening;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeResumeScreener implements ResumeScreener
{
    public function __construct(
        private string $apiKey,
        private string $model,
    ) {}

    public function screen(string $pdfAbsolutePath, string $jobTitle, string $jobDescription): ScreeningResult
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Anthropic API key is not configured.');
        }

        $plain = trim(html_entity_decode(strip_tags($jobDescription)));
        $base64 = base64_encode(file_get_contents($pdfAbsolutePath));

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 1024,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $base64]],
                    ['type' => 'text', 'text' => "Job title: {$jobTitle}\n\nJob description:\n{$plain}\n\nRate how well the attached resume fits this role from 0 to 100 and give a 2-4 sentence summary of strengths and gaps. Respond ONLY with a JSON object: {\"score\": <int 0-100>, \"summary\": \"<text>\"}."],
                ],
            ]],
        ])->throw();

        $text = collect($response->json('content', []))
            ->firstWhere('type', 'text')['text'] ?? '';
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', (string) $text));
        $data = json_decode($text, true);

        if (! is_array($data) || ! isset($data['score'], $data['summary'])) {
            throw new RuntimeException('Unexpected Claude screening response.');
        }

        return new ScreeningResult(
            score: max(0, min(100, (int) $data['score'])),
            summary: (string) $data['summary'],
        );
    }
}
