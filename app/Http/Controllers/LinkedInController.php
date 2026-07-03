<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Services\LinkedInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class LinkedInController extends Controller
{
    public function connect(Request $request, LinkedInService $linkedIn): RedirectResponse
    {
        if (! $linkedIn->isConfigured()) {
            return redirect()->route('jobs.create')
                ->with('error', 'LinkedIn is not configured. Add LINKEDIN_CLIENT_ID, LINKEDIN_CLIENT_SECRET and LINKEDIN_REDIRECT_URI.');
        }

        if ($request->filled('job_id')) {
            $request->session()->put('linkedin_publish_job_id', (int) $request->integer('job_id'));
        }

        $state = Str::random(40);
        $request->session()->put('linkedin_oauth_state', $state);

        return redirect()->away($linkedIn->authorizationUrl($state));
    }

    public function callback(Request $request, LinkedInService $linkedIn): RedirectResponse
    {
        if ($request->filled('error')) {
            $oauthError = (string) $request->query('error');
            $oauthErrorDescription = (string) $request->query('error_description', 'Unknown LinkedIn OAuth error.');

            return redirect()->route('jobs.index')
                ->with('error', "LinkedIn authorization failed ({$oauthError}): {$oauthErrorDescription}");
        }

        $expectedState = (string) $request->session()->pull('linkedin_oauth_state');
        $receivedState = (string) $request->query('state', '');

        if (! hash_equals($expectedState, $receivedState)) {
            return redirect()->route('jobs.index')->with('error', 'LinkedIn authorization failed due to invalid state. Please try again.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            Log::warning('LinkedIn callback missing authorization code.', [
                'query' => $request->query(),
                'user_id' => $request->user()?->id,
            ]);

            return redirect()->route('jobs.index')->with('error', 'LinkedIn authorization code is missing.');
        }

        try {
            $tokenResponse = $linkedIn->exchangeCodeForAccessToken($code);
            $accessToken = (string) ($tokenResponse['access_token'] ?? '');
            $expiresIn = (int) ($tokenResponse['expires_in'] ?? 0);

            if ($accessToken === '') {
                return redirect()->route('jobs.index')->with('error', 'LinkedIn did not return an access token.');
            }

            $personUrn = $linkedIn->fetchPersonUrn($accessToken);

            $request->user()->forceFill([
                'linkedin_access_token' => $accessToken,
                'linkedin_refresh_token' => $tokenResponse['refresh_token'] ?? null,
                'linkedin_token_expires_at' => $expiresIn > 0 ? now()->addSeconds($expiresIn) : null,
                'linkedin_person_urn' => $personUrn,
            ])->save();

            $jobId = (int) $request->session()->pull('linkedin_publish_job_id', 0);
            if ($jobId > 0) {
                $job = Job::query()
                    ->where('id', $jobId)
                    ->where('user_id', $request->user()->id)
                    ->first();

                if ($job) {
                    $linkedIn->publishJob($job, $accessToken, $personUrn);

                    return redirect()->route('jobs.show', $job)->with('success', 'Job created and posted to LinkedIn.');
                }
            }

            return redirect()->route('jobs.index')->with('success', 'LinkedIn connected successfully.');
        } catch (Throwable $e) {
            return redirect()->route('jobs.index')->with('error', 'LinkedIn connection failed: '.$e->getMessage());
        }
    }
}
