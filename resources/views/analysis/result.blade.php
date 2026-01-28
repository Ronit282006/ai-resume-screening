<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-blue-600 leading-tight">
            {{ __('Analysis Results') }} for {{ $analysis->job_role }}
        </h2>
    </x-slot>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <div class="py-12 bg-white min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- OVERALL SCORE CARD -->
            <div class="clean-card shadow-sm sm:rounded-lg p-6 text-center">
                <h3 class="text-lg font-semibold text-gray-700">Overall Match Score</h3>
                <div class="relative w-48 h-48 mx-auto mt-4">
                    <canvas id="scoreChart"></canvas>
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <span class="text-4xl font-bold {{ $analysis->overall_score >= 80 ? 'text-green-500' : ($analysis->overall_score >= 50 ? 'text-blue-500' : 'text-red-500') }}">
                            {{ $analysis->overall_score }}%
                        </span>
                    </div>
                </div>
                <p class="mt-4 text-xl font-medium text-gray-800">
                    {{ $analysis->ai_response_json['candidate_summary']['one_line_feedback'] ?? 'Analysis Complete' }}
                </p>
                <div class="mt-2 inline-block px-3 py-1 rounded-full text-sm font-semibold 
                    {{ ($analysis->ai_response_json['candidate_summary']['overall_fit'] ?? '') == 'Excellent' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                    Fit: {{ $analysis->ai_response_json['candidate_summary']['overall_fit'] ?? 'N/A' }}
                </div>
            </div>

            <!-- SECTION SCORES & STRENGTHS/WEAKNESSES GRID -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- RADAR CHART -->
                <div class="clean-card shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4">Detailed Breakdown</h3>
                    <canvas id="radarChart"></canvas>
                </div>

                <!-- STRENGTHS & WEAKNESSES -->
                <div class="space-y-6">
                    <div class="clean-card shadow-sm sm:rounded-lg p-6 border-l-4 border-green-500">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Strengths</h3>
                        <ul class="list-disc pl-5 text-gray-600 space-y-1">
                            @foreach(($analysis->ai_response_json['strengths'] ?? []) as $strength)
                                <li>{{ $strength }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="clean-card shadow-sm sm:rounded-lg p-6 border-l-4 border-red-500">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Weaknesses</h3>
                        <ul class="list-disc pl-5 text-gray-600 space-y-1">
                            @foreach(($analysis->ai_response_json['weaknesses'] ?? []) as $weakness)
                                <li>{{ $weakness }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- IMPROVEMENT SUGGESTIONS -->
            <div class="clean-card shadow-sm sm:rounded-lg p-6">
                <h3 class="text-2xl font-bold text-gray-800 mb-6">Actionable Improvements</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach(['skills', 'experience', 'projects', 'resume_formatting'] as $section)
                        <div class="bg-gray-50 p-4 rounded-lg shadow-sm border border-gray-100">
                            <h4 class="font-bold text-blue-500 capitalize mb-2">{{ str_replace('_', ' ', $section) }}</h4>
                            <p class="text-sm text-gray-600">
                                {{ $analysis->ai_response_json['resume_improvement_suggestions'][$section] ?? 
                                   ($analysis->ai_response_json['section_scores'][$section]['feedback'] ?? 'No specific feedback.') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>

             <!-- JOB SPECIFIC TIPS -->
             @if(!empty($analysis->ai_response_json['job_role_specific_tips']))
             <div class="clean-card shadow-sm sm:rounded-lg p-6 bg-blue-50 border border-blue-100">
                <h3 class="text-lg font-semibold text-blue-900 mb-3">🚀 Role-Specific Tips</h3>
                <ul class="list-decimal pl-5 text-blue-800 space-y-2">
                     @foreach($analysis->ai_response_json['job_role_specific_tips'] as $tip)
                        <li>{{ $tip }}</li>
                     @endforeach
                </ul>
             </div>
             @endif

            <!-- JOB SEARCH SECTION -->
            <div class="clean-card shadow-sm sm:rounded-lg p-6 mt-6 border-t-4 border-indigo-500">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">Job Matching</h3>
                    <button id="searchJobsBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-lg transition duration-200 shadow-md flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        Find Matched Jobs
                    </button>
                </div>
                
                <div id="jobResultsArea" class="hidden">
                    <div id="loadingJobs" class="hidden text-center py-8">
                        <svg class="animate-spin h-8 w-8 text-indigo-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="mt-2 text-gray-600">Finding matches based on your skills...</p>
                    </div>
                    <div id="jobsContainer" class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                        <!-- Job Cards Injected Here -->
                    </div>
                </div>
            </div>

            <!-- Apply Modal -->
            <div id="applyModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden">
                <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Apply for <span id="modalJobTitle" class="text-indigo-600"></span></h3>
                    <div class="space-y-3 mb-6">
                        <p class="text-gray-600">Comapny: <span id="modalCompany" class="font-semibold text-gray-800"></span></p>
                        <p class="text-gray-600">Your Match: <span id="modalMatch" class="font-bold text-green-600"></span></p>
                        <p class="text-sm text-gray-500">Your profile and resume score will be sent with this application.</p>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                        <button id="confirmApplyBtn" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">Confirm Apply</button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Data for charts
        const score = {{ $analysis->overall_score }};
        const sectionScores = @json($analysis->ai_response_json['section_scores'] ?? []);
        
        // Extract section labels and values safely
        const labels = Object.keys(sectionScores).map(s => s.replace('_', ' ').toUpperCase());
        const data = Object.keys(sectionScores).map(s => sectionScores[s].score || 0);

        // 1. Overall Score Gauge (Doughnut)
        const ctxScore = document.getElementById('scoreChart').getContext('2d');
        new Chart(ctxScore, {
            type: 'doughnut',
            data: {
                labels: ['Score', 'Remaining'],
                datasets: [{
                    data: [score, 100 - score],
                    backgroundColor: [
                        score >= 80 ? '#10B981' : (score >= 50 ? '#3B82F6' : '#EF4444'),
                        '#E5E7EB'
                    ],
                    borderWidth: 0,
                    cutout: '80%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } }
            }
        });

        // 2. Radar Chart
        const ctxRadar = document.getElementById('radarChart').getContext('2d');
        new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Section Scores',
                    data: data,
                    fill: true,
                    backgroundColor: 'rgba(59, 130, 246, 0.2)', // Sky blue with opacity
                    borderColor: '#3B82F6', // Sky blue
                    pointBackgroundColor: '#3B82F6',
                    pointBorderColor: '#fff',
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: '#3B82F6'
                }]
            },
            options: {
                scales: {
                    r: {
                        angleLines: { color: 'rgba(0,0,0,0.05)' },
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        pointLabels: {
                             font: { size: 12 },
                             color: '#4B5563' // Gray 600
                        },
                        suggestedMin: 0,
                        suggestedMax: 100
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
        // Job Search Logic
        const skills = @json($analysis->ai_response_json['extracted_skills'] ?? []);
        const resumeScore = {{ $analysis->overall_score }};
        const jobRole = "{{ $analysis->job_role }}";
        
        const searchBtn = document.getElementById('searchJobsBtn');
        const resultsArea = document.getElementById('jobResultsArea');
        const loading = document.getElementById('loadingJobs');
        const jobsContainer = document.getElementById('jobsContainer');
        const applyModal = document.getElementById('applyModal');
        let currentJob = null;

        searchBtn.addEventListener('click', async () => {
            searchBtn.disabled = true;
            searchBtn.classList.add('opacity-50');
            resultsArea.classList.remove('hidden');
            loading.classList.remove('hidden');
            jobsContainer.innerHTML = '';

            try {
                const response = await fetch('{{ route("jobs.search") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        extracted_skills: skills,
                        resume_score: resumeScore,
                        job_role: jobRole
                    })
                });

                const data = await response.json();
                loading.classList.add('hidden');
                
                if (data.jobs && data.jobs.length > 0) {
                    data.jobs.forEach(match => {
                        const job = match.job;
                        // Escape single quotes for the onclick handler
                        const jobTitleSafe = job.title.replace(/'/g, "\\'");
                        const jobCompanySafe = job.company.replace(/'/g, "\\'");
                        const jobUrlSafe = job.url;

                        const card = document.createElement('div');
                        card.className = `p-6 rounded-lg border-2 ${match.eligible ? 'border-indigo-100 bg-white' : 'border-gray-200 bg-gray-50 opacity-75'} relative overflow-hidden`;
                        
                        // Badge for Source
                        const sourceBadge = `<span class="absolute top-0 right-0 bg-blue-600 text-white text-xs px-2 py-1 rounded-bl-lg">Source: ${job.source}</span>`;

                        card.innerHTML = `
                            ${sourceBadge}
                            <div class="flex justify-between items-start mb-2 pr-12">
                                <div>
                                    <h4 class="text-lg font-bold text-gray-800 leading-tight">${job.title}</h4>
                                    <p class="text-sm text-gray-600 font-medium">${job.company}</p>
                                </div>
                            </div>
                            <div class="mb-4">
                                <div class="flex items-center text-xs text-gray-500 mb-2 gap-2">
                                    <span class="flex items-center"><svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>${job.location}</span>
                                    <span class="flex items-center border-l pl-2 border-gray-300"><svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>${job.type}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5 mt-2">
                                    <div class="bg-indigo-600 h-2.5 rounded-full" style="width: ${match.match_percentage}%"></div>
                                </div>
                                <p class="text-xs text-right mt-1 font-semibold text-indigo-600">${match.match_percentage}% Skill Match</p>
                            </div>
                            <div class="flex flex-wrap gap-1 mb-4 h-16 overflow-y-auto content-start">
                                ${match.matched_skills.map(skill => `<span class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-xs rounded-full border border-indigo-100">${skill}</span>`).join('')}
                            </div>
                            <button onclick="openApplyModal('${jobTitleSafe}', '${jobCompanySafe}', '${jobUrlSafe}', ${match.match_percentage})" 
                                class="w-full py-2 rounded font-medium transition duration-200 flex justify-center items-center
                                ${match.eligible ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-gray-300 text-gray-500 cursor-not-allowed'}"
                                ${!match.eligible ? 'disabled' : ''}>
                                ${match.eligible ? 'Apply on Company Site <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>' : 'Not Eligible'}
                            </button>
                        `;
                        jobsContainer.appendChild(card);
                    });
                } else {
                    // FALLBACK UI
                    jobsContainer.innerHTML = `
                        <div class="col-span-1 md:col-span-2 text-center py-8 bg-yellow-50 rounded-lg border border-yellow-200">
                            <svg class="h-12 w-12 text-yellow-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <h3 class="text-lg font-medium text-gray-900">Live job data temporarily unavailable</h3>
                            <p class="mt-1 text-sm text-gray-600 max-w-md mx-auto">We couldn't fetch live listings from our partners at this moment. You can still search directly on major job platforms.</p>
                            
                            <div class="mt-6 flex justify-center gap-4">
                                <a href="https://www.google.com/search?q=${encodeURIComponent(jobRole + ' jobs')}&ibp=htl;jobs" target="_blank" class="flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    <img src="https://www.google.com/favicon.ico" class="w-4 h-4 mr-2"> Search Google Jobs
                                </a>
                                <a href="https://www.linkedin.com/jobs/search/?keywords=${encodeURIComponent(jobRole)}" target="_blank" class="flex items-center px-4 py-2 bg-[#0077b5] border border-transparent rounded-md shadow-sm text-sm font-medium text-white hover:bg-[#006097]">
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                                    Search LinkedIn
                                </a>
                            </div>
                        </div>
                    `;
                }

            } catch (error) {
                console.error(error);
                loading.classList.add('hidden');
                jobsContainer.innerHTML = '<p class="text-center text-red-500 col-span-2">An error occurred while fetching jobs.</p>';
            } finally {
                searchBtn.disabled = false;
                searchBtn.classList.remove('opacity-50');
            }
        });

        window.openApplyModal = (title, company, url, match) => {
            currentJob = { title, company, url, match };
            document.getElementById('modalJobTitle').innerText = title;
            document.getElementById('modalCompany').innerText = company;
            document.getElementById('modalMatch').innerText = match + '%';
            applyModal.classList.remove('hidden');
            
            // Temporary storage for apply
            applyModal.dataset.score = resumeScore;
            applyModal.dataset.match = match;
        }

        window.closeModal = () => {
             applyModal.classList.add('hidden');
             currentJob = null;
        }

        document.getElementById('confirmApplyBtn').addEventListener('click', async () => {
             if(!currentJob) return;
            
             const btn = document.getElementById('confirmApplyBtn');
             // Change to "Redirecting..."
             btn.innerText = 'Redirecting...';
             btn.disabled = true;

             try {
                // 1. Log the "Application" (Click)
                await fetch('{{ route("jobs.apply") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        job_title: currentJob.title,
                        company: currentJob.company,
                        job_url: currentJob.url,
                        resume_score: applyModal.dataset.score,
                        skill_match: applyModal.dataset.match
                    })
                });

                // 2. Redirect User
                window.open(currentJob.url, '_blank');
                
                // 3. Close Modal & Reset
                closeModal();
                alert('Redirecting to job application page...');
                
             } catch (e) {
                 console.error(e);
                 // Even if logging fails, ensure user gets to the job
                 window.open(currentJob.url, '_blank');
                 closeModal();
             } finally {
                 btn.innerText = 'Confirm Apply';
                 btn.disabled = false;
             }
        });
    </script>
</x-app-layout>
