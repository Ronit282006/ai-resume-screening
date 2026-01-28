<?php

namespace App\Http\Controllers;

use App\Services\JobService;
use Illuminate\Http\Request;

class JobController extends Controller
{
    protected $jobService;

    public function __construct(JobService $jobService)
    {
        $this->jobService = $jobService;
    }

    public function search(Request $request)
    {
        $request->validate([
            'extracted_skills' => 'required|array',
            'resume_score' => 'required|integer',
            'job_role' => 'nullable|string'
        ]);

        $role = $request->input('job_role', 'Developer'); // Default if missing
        $matches = $this->jobService->matchJobs($role, $request->extracted_skills, $request->resume_score);

        return response()->json([
            'jobs' => $matches
        ]);
    }

    public function apply(Request $request)
    {
        // For external jobs, we just want to log that they clicked it
        $request->validate([
            'job_title' => 'required|string',
            'company' => 'required|string',
            'job_url' => 'required|url',
            'resume_score' => 'required|integer',
            'skill_match' => 'required|numeric',
        ]);

        $this->jobService->saveApplication(
            auth()->id(),
            $request->job_title,
            $request->company,
            $request->job_url,
            $request->resume_score,
            $request->skill_match
        );

        return response()->json(['message' => 'Application tracked successfully!']);
    }

    public function myApplications()
    {
        $applications = $this->jobService->getUserApplications(auth()->id());
        return view('jobs.my-applications', compact('applications'));
    }
}
