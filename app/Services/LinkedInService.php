<?php

namespace App\Services;

use App\Models\Job;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class LinkedInService
{
    public function isConfigured(): bool
    {
        return filled(config('services.linkedin.client_id'))
            && filled(config('services.linkedin.client_secret'))
            && filled(config('services.linkedin.redirect_uri'));
    }

    public function authorizationUrl(string $state): string
    {
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.linkedin.client_id'),
            'redirect_uri' => config('services.linkedin.redirect_uri'),
            'state' => $state,
            'scope' => 'openid profile w_member_social',
        ]);

        return "https://www.linkedin.com/oauth/v2/authorization?{$query}";
    }

    public function exchangeCodeForAccessToken(string $code): array
    {
        $response = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.linkedin.redirect_uri'),
            'client_id' => config('services.linkedin.client_id'),
            'client_secret' => config('services.linkedin.client_secret'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('LinkedIn token exchange failed: '.$response->body());
        }

        return $response->json();
    }

    public function fetchPersonUrn(string $accessToken): string
    {
        $userinfoResponse = Http::withToken($accessToken)->get('https://api.linkedin.com/v2/userinfo');

        if ($userinfoResponse->successful() && filled($userinfoResponse->json('sub'))) {
            return 'urn:li:person:'.$userinfoResponse->json('sub');
        }

        $response = Http::withToken($accessToken)->get('https://api.linkedin.com/v2/me');

        if (! $response->successful()) {
            throw new RuntimeException('Unable to fetch LinkedIn profile: '.$response->body());
        }

        $id = $response->json('id');
        if (! $id) {
            throw new RuntimeException('LinkedIn profile response did not include an id.');
        }

        return 'urn:li:person:'.$id;
    }

    public function publishJob(Job $job, string $accessToken, string $authorUrn): void
    {
        $jobUrl = route('jobs.show', $job);

        $salaryText = ! is_null($job->salary)
            ? '$'.number_format((float) $job->salary)
            : 'N/A';

        $locationText = $job->city && $job->state
            ? $job->city.', '.$job->state
            : 'N/A';

        $modeText = ((int) $job->remote) === 1 ? 'Remote' : 'On-site';
        $tagsText = filled($job->tags) ? $job->tags : 'N/A';
        $descriptionText = Str::limit(trim(strip_tags((string) $job->description)), 160);

        $lines = array_values(array_filter([
            (string) $job->title,
            (string) ($job->job_type ?: 'N/A'),
            '',
            $descriptionText ?: 'No description provided.',
            '',
            'Salary: '.$salaryText,
            ! is_null($job->ctc_lpa) ? 'CTC: '.number_format((float) $job->ctc_lpa, 1).' LPA' : null,
            'Location: '.$locationText.' ('.$modeText.')',
            'Tags: '.$tagsText,
        ], static fn ($line) => ! is_null($line)));

        $text = implode("\n", $lines);

        $payload = [
            'author' => $authorUrn,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $text,
                    ],
                    'shareMediaCategory' => 'ARTICLE',
                    'media' => [[
                        'status' => 'READY',
                        'originalUrl' => $jobUrl,
                        'title' => [
                            'text' => (string) $job->title,
                        ],
                        'description' => [
                            'text' => $descriptionText ?: 'View job details and apply.',
                        ],
                    ]],
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];

        $response = Http::withToken($accessToken)
            ->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])
            ->post('https://api.linkedin.com/v2/ugcPosts', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('LinkedIn publish failed: '.$response->body());
        }
    }
}
