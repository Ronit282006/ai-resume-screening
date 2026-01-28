<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/dashboard-custom.css') }}">
    
    <div class="dashboard-container">
        <!-- Header -->
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
                <p class="text-gray-500 mt-1">Welcome back, {{ Auth::user()->name }}! Here's your resume analysis overview.</p>
            </div>
            <a href="#upload-section" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium transition shadow-lg shadow-indigo-200">
                New Analysis
            </a>
        </div>

        <!-- Stats Row -->
        <div class="stats-grid">
            <div class="clean-card stat-card">
                <div class="stat-icon blue">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <div>
                    <div class="stat-value">{{ $stats['total_scans'] }}</div>
                    <div class="stat-label">Total Resumes Scanned</div>
                </div>
            </div>
            
            <div class="clean-card stat-card">
                <div class="stat-icon green">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                </div>
                <div>
                    <div class="stat-value">{{ number_format($stats['average_score'], 1) }}</div>
                    <div class="stat-label">Average Resume Score</div>
                </div>
            </div>
        </div>

        @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg relative flex items-center shadow-sm" role="alert">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        <div class="dashboard-grid">
            <!-- Left: Upload Section -->
            <div class="clean-card p-8" id="upload-section">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-gray-800 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Upload AI Resume Scanner
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Get instant AI-feedback on your resume.</p>
                </div>

                <form method="POST" action="{{ route('analyze') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div>
                        <label for="job_role" class="block text-sm font-medium text-gray-700 mb-1">Target Job Role</label>
                        <input type="text" name="job_role" id="job_role" required 
                            class="clean-input block w-full rounded-md border-gray-300 text-gray-900 shadow-sm sm:text-sm py-2 px-3"
                            placeholder="e.g. Senior Product Designer">
                    </div>

                    <div>
                        <label for="job_description" class="block text-sm font-medium text-gray-700 mb-1">Job Description <span class="text-gray-400 font-normal">(Optional)</span></label>
                        <textarea name="job_description" id="job_description" rows="4" 
                            class="clean-input block w-full rounded-md border-gray-300 text-gray-900 shadow-sm sm:text-sm py-2 px-3"
                            placeholder="Paste the job description here for better context..."></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Upload Resume</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-indigo-500 transition-colors cursor-pointer group bg-gray-50 relative">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400 group-hover:text-indigo-500 transition-colors" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600 justify-center">
                                    <label for="resume" class="relative cursor-pointer rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-none">
                                        <span>Upload a file</span>
                                        <input id="resume" name="resume" type="file" class="sr-only" accept=".pdf,.docx,.doc" required>
                                    </label>
                                    <p class="pl-1">or drag and drop</p>
                                </div>
                                <p class="text-xs text-gray-500">PDF, DOCX up to 5MB</p>
                                <p id="file-preview" class="text-sm text-indigo-600 font-semibold mt-2 hidden"></p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" onclick="this.disabled=true;this.innerHTML='Since analyzing...';this.form.submit();"
                            class="clean-btn w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Analyze Resume Now
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right: Recent Scans -->
            <div class="clean-card flex flex-col h-full">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">Recent Scans</h2>
                </div>
                
                @if($recentAnalyses->isEmpty())
                    <div class="p-8 text-center text-gray-500 flex-grow flex flex-col justify-center items-center">
                        <svg class="w-10 h-10 mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        <p>No scans yet.</p>
                    </div>
                @else
                    <ul class="scan-list flex-grow overflow-auto">
                        @foreach($recentAnalyses as $analysis)
                            <li class="scan-item">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $analysis->job_role }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $analysis->created_at->diffForHumans() }}</div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    @php
                                        $score = $analysis->overall_score;
                                        $scoreClass = 'score-low';
                                        if($score >= 70) $scoreClass = 'score-high';
                                        elseif($score >= 40) $scoreClass = 'score-medium';
                                    @endphp
                                    <span class="score-badge {{ $scoreClass }}">{{ $score }}%</span>
                                    <a href="{{ route('analysis.show', $analysis->id) }}" class="text-gray-400 hover:text-indigo-600 p-1">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="p-4 bg-gray-50 border-t border-gray-100 rounded-b-lg">
                        <a href="#" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 block text-center">View All History &rarr;</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
    
    <script src="{{ asset('js/dashboard-custom.js') }}"></script>
</x-app-layout>
