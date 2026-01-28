<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class JobService
{
    protected $apiUrl = 'https://remotive.com/api/remote-jobs';

    /**
     * Fetch jobs from Remotive API based on role.
     */
    public function fetchRemotiveJobs(string $role)
    {
        // Cache results for 1 hour to avoid hitting API rate limits and improve speed
        return Cache::remember("jobs_remotive_{$role}", 3600, function () use ($role) {
            try {
                Log::info("Fetching Remotive Jobs for role: $role");
                $response = Http::withOptions(['verify' => false])->timeout(10)->get($this->apiUrl, [
                    'search' => $role,
                    'limit' => 20
                ]);
    
                if ($response->failed()) {
                    Log::error("Remotive API Failed: " . $response->body());
                    return ['error' => 'API Request Failed: ' . $response->status()];
                }
    
                $jobs = $response->json()['jobs'] ?? [];
                
                if (empty($jobs)) {
                     // Check if response is weird
                     Log::warning("Remotive API returned zero jobs or unexpected structure: " . json_encode($response->json()));
                }
                
                // Map to our structure
                return array_map(function($job) {
                    return [
                        'id' => $job['id'],
                        'title' => $job['title'],
                        'company' => $job['company_name'],
                        'skills' => $job['tags'] ?? [], // Remotive calls them tags
                        'description' => strip_tags($job['description']), // Clean HTML
                        'min_score' => 60, // Default threshold for external jobs
                        'location' => $job['candidate_required_location'] ?? 'Remote',
                        'type' => $job['job_type'] ?? 'Full-time',
                        'money' => $job['salary'] ?? '',
                        'url' => $job['url'], // Apply Link
                        'source' => 'Remotive'
                    ];
                }, $jobs);

            } catch (\Exception $e) {
                Log::error("Remotive API Exception: " . $e->getMessage());
                return [];
            }
        });
    }

    public function matchJobs(string $role, array $userSkills, int $resumeScore)
    {
        // 1. Fetch Real Jobs
        $jobs = $this->fetchRemotiveJobs($role);
        
        // RETRY LOGIC: If no jobs found, try broader terms
        if (empty($jobs) || isset($jobs['error'])) {
            Log::info("No jobs found for '$role'. Retrying with broader terms.");
            
            $fallbacks = ['developer', 'software', 'engineer', 'remote'];
            foreach ($fallbacks as $fallback) {
                // Don't retry if the role was already this generic
                if (str_contains(strtolower($role), $fallback)) continue;
                
                $jobs = $this->fetchRemotiveJobs($fallback);
                if (!empty($jobs) && !isset($jobs['error'])) {
                    Log::info("Found fallback jobs using '$fallback'");
                    break;
                }
            }
        }

        if (isset($jobs['error'])) {
             Log::error("Job Matching Aborted: " . $jobs['error']);
             return []; 
        }

        $matches = [];
        $userSkills = array_map('strtolower', $userSkills);

        if (empty($jobs)) {
            return []; // Return empty to trigger fallback on frontend
        }

        foreach ($jobs as $job) {
            // calculated skill match based on Description + Tags
            $jobText = strtolower($job['title'] . ' ' . $job['description'] . ' ' . implode(' ', $job['skills']));
            
            $matchedSkills = [];
            foreach ($userSkills as $skill) {
                if (str_contains($jobText, $skill)) {
                    $matchedSkills[] = ucfirst($skill);
                }
            }
            
            // Heuristic Match %
            // If user has 5 skills and 3 are found in job description -> 60%? 
            // Better: If job has tags, use tags. If not, use generic confidence.
            
            $score = 0;
            if (!empty($job['skills'])) {
                // If job has tags, intersection is best
                $jobTags = array_map('strtolower', $job['skills']);
                $intersection = array_intersect($userSkills, $jobTags);
                if (count($jobTags) > 0) {
                    $score = (count($intersection) / count($jobTags)) * 100;
                }
            } else {
                // Text search based score (Rough estimate)
                $score = (count($matchedSkills) / count($userSkills)) * 100; 
                // Cap it reasonable
                if ($score > 90) $score = 90; 
                if ($score < 20 && count($matchedSkills) > 0) $score = 30;
            }
            
            // Adjust score based on role relevance (simple check)
            if (str_contains(strtolower($job['title']), strtolower($role))) {
                $score += 10;
            }

            $matchPercentage = min(100, round($score));
            
            // Check eligibility
            $isEligible = $resumeScore >= 60; // Lower bar for external listing to encourage applying

            $matches[] = [
                'job' => $job,
                'match_percentage' => $matchPercentage,
                'eligible' => $isEligible,
                'matched_skills' => array_unique($matchedSkills) // Dedupe
            ];
        }

        // Sort by match percentage desc
        usort($matches, function ($a, $b) {
            return $b['match_percentage'] <=> $a['match_percentage'];
        });

        // Top 10 only
        return array_slice($matches, 0, 10);
    }

    public function saveApplication($userId, $jobTitle, $company, $jobUrl, $resumeScore, $skillMatch)
    {
        $filePath = 'applications.json';
        
        $applications = [];
        if (Storage::disk('local')->exists($filePath)) {
            $json = Storage::disk('local')->get($filePath);
            $applications = json_decode($json, true) ?? [];
        }

        $application = [
            'user_id' => $userId,
            'job_title' => $jobTitle,
            'company' => $company,
            'job_url' => $jobUrl,
            'resume_score' => $resumeScore,
            'skill_match' => $skillMatch,
            'status' => 'Clicked Apply', // External jobs we only track click
            'applied_at' => now()->toDateTimeString()
        ];

        // Prepend to show newest first
        array_unshift($applications, $application);

        Storage::disk('local')->put($filePath, json_encode($applications, JSON_PRETTY_PRINT));

        return true;
    }

    public function getUserApplications($userId)
    {
        $filePath = 'applications.json';
        
        if (!Storage::disk('local')->exists($filePath)) {
            return [];
        }

        $json = Storage::disk('local')->get($filePath);
        $applications = json_decode($json, true) ?? [];

        $userApps = array_filter($applications, function ($app) use ($userId) {
            return isset($app['user_id']) && $app['user_id'] == $userId;
        });

        // Sanitize data (handle legacy dummy data structure)
        return array_map(function($app) {
            return array_merge([
                'job_title' => $app['job_title'] ?? 'Unknown Job',
                'company' => $app['company'] ?? 'Unknown Company',
                'job_url' => $app['job_url'] ?? '#', // Fallback for old records
                'resume_score' => $app['resume_score'] ?? 0,
                'skill_match' => $app['skill_match'] ?? 0,
                'status' => $app['status'] ?? 'Applied',
                'applied_at' => $app['applied_at'] ?? now()->toDateTimeString()
            ], $app);
        }, $userApps);
    }
}
