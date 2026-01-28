<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Models\Resume;
use App\Services\AIService;
use App\Services\TextExtractionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnalysisController extends Controller
{
    public function create()
    {
        $user = auth()->user();
        
        $stats = [
            'total_scans' => Analysis::whereHas('resume', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->count(),
            'average_score' => Analysis::whereHas('resume', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->avg('overall_score') ?? 0,
        ];

        $recentAnalyses = Analysis::whereHas('resume', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with('resume')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentAnalyses'));
    }

    public function store(Request $request, TextExtractionService $extractor, AIService $ai)
    {
        $request->validate([
            'resume' => 'required|file|mimes:pdf,docx,doc|max:5120', // 5MB
            'job_role' => 'required|string|max:255',
            'job_description' => 'nullable|string',
        ]);

        $file = $request->file('resume');
        $path = $file->store('resumes', 'public');
        
        // Extract text
        $fullPath = storage_path('app/public/' . $path);
        // Ensure the file is actually there before parsing
        if (!file_exists($fullPath)) {
             // Fallback if public disk storage_path is mapped differently
             $fullPath = Storage::disk('public')->path($path);
        }

        $text = $extractor->extract($fullPath, $file->getClientOriginalExtension());
        
        if (empty(trim($text))) {
            return back()->with('error', 'Could not extract text from resume. Please ensure it is a text-based PDF or DOCX.');
        }

        $resume = Resume::create([
            'user_id' => auth()->id(),
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'extracted_text' => $text,
        ]);

        $analysisResult = $ai->analyzeResume($text, $request->job_role, $request->job_description);

        if (isset($analysisResult['error'])) {
            return back()->with('error', 'AI Analysis Failed: ' . $analysisResult['error']);
        }

        $analysis = Analysis::create([
            'resume_id' => $resume->id,
            'job_role' => $request->job_role,
            'job_description' => $request->job_description,
            'ai_response_json' => $analysisResult, // Casts will handle array to json
            'overall_score' => $analysisResult['final_resume_score'] ?? 0,
        ]);

        return redirect()->route('analysis.show', $analysis->id);
    }

    public function show(Analysis $analysis)
    {
        if ($analysis->resume->user_id !== auth()->id()) {
            abort(403);
        }
        
        return view('analysis.result', compact('analysis'));
    }
}
