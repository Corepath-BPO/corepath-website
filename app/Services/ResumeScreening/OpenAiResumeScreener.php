<?php

namespace App\Services\ResumeScreening;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiResumeScreener implements ResumeScreener
{
    public function __construct(
        private string $apiKey,
        private string $model,
    ) {}

    public function screen(string $pdfAbsolutePath, string $jobTitle, string $jobDescription): ScreeningResult
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $plain = trim(html_entity_decode(strip_tags($jobDescription)));
        $base64 = base64_encode(file_get_contents($pdfAbsolutePath));

        $response = Http::withToken($this->apiKey)
            ->timeout(60)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an HR screening assistant. Rate how well a candidate fits a specific role from 0 to 100 and summarize strengths and gaps objectively.',
                    ],
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => "Job title: {$jobTitle}\n\nJob description:\n{$plain}\n\nAssess the attached resume against this role.",
                            ],
                            [
                                'type' => 'file',
                                'file' => [
                                    'filename' => 'resume.pdf',
                                    'file_data' => 'data:application/pdf;base64,'.$base64,
                                ],
                            ],
                        ],
                    ],
                ],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => [
                        'name' => 'fit_assessment',
                        'strict' => true,
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'score' => ['type' => 'integer'],
                                'summary' => ['type' => 'string'],
                            ],
                            'required' => ['score', 'summary'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
            ])
            ->throw();

        $content = $response->json('choices.0.message.content');
        $data = json_decode((string) $content, true);

        if (! is_array($data) || ! isset($data['score'], $data['summary'])) {
            throw new RuntimeException('Unexpected OpenAI screening response.');
        }

        return new ScreeningResult(
            score: max(0, min(100, (int) $data['score'])),
            summary: (string) $data['summary'],
        );
    }
}
