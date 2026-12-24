@props(['baseUrl' => null])

@php
    $transcriptBaseUrl = $baseUrl ?: url('live-streaming');
@endphp

    <flux:modal name="modal-live-transcript" class="max-w-4xl">
        <div class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <flux:heading size="lg">Transkrip Live</flux:heading>
                    <flux:subheading id="transcript-subtitle">–</flux:subheading>
                </div>
                <span id="transcript-status-badge" class="hidden rounded-full border px-2.5 py-1 text-xs font-semibold"></span>
            </div>

            <div id="transcript-meta" class="flex flex-wrap gap-2 text-xs text-zinc-500 dark:text-zinc-400"></div>

            <div id="transcript-loading" class="rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-8 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/50 dark:text-zinc-400">
                Memuat transkrip...
            </div>

            <div id="transcript-empty" class="hidden rounded-xl border border-dashed border-zinc-300 px-4 py-8 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                Belum ada transkrip untuk live ini. Unggah berkas .txt/.srt atau buat transkripsi dari rekaman live.
            </div>

            <div id="transcript-error-box" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-300"></div>

            <div id="transcript-content" class="hidden max-h-[28rem] overflow-y-auto whitespace-pre-wrap rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-sm leading-7 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900/60 dark:text-zinc-200"></div>
            <div id="transcript-segments" class="hidden max-h-[28rem] space-y-2 overflow-y-auto rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900/60"></div>

            @unless (auth()->user()?->isViewOnly())
                <div class="grid gap-4 border-t border-zinc-200 pt-4 dark:border-zinc-700 md:grid-cols-2">
                    <form id="transcript-upload-form" onsubmit="uploadTranscript(event)" class="space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div>
                            <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Upload Transkrip (.txt / .srt)</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Maksimal {{ number_format(max(1, (int) config('live-transcription.max_upload_kb', 5120)) / 1024, 0) }} MB. Upload akan menggantikan transkrip yang ada.</p>
                        </div>
                        <input
                            id="transcript-file"
                            type="file"
                            accept=".txt,.srt,text/plain"
                            required
                            class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs text-zinc-700 shadow-xs file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-2.5 file:py-1.5 file:text-xs file:font-medium dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:file:bg-zinc-700"
                        />
                        <button
                            type="submit"
                            id="btn-upload-transcript"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Upload Transkrip
                        </button>
                    </form>

                    <div class="space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div>
                            <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Speech to Text dari Rekaman</p>
                            <p id="transcript-recording-info" class="text-xs text-zinc-500 dark:text-zinc-400">Mencari rekaman live...</p>
                        </div>
                        <button
                            type="button"
                            id="btn-transcribe-live"
                            onclick="generateTranscript()"
                            disabled
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Transkripsi dari Rekaman
                        </button>
                        <p class="text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                            Menggunakan Whisper (faster-whisper) dengan bahasa Indonesia. Proses berjalan di antrean.
                        </p>
                    </div>
                </div>
            @endunless
        </div>
    </flux:modal>

<script>
        const TRANSCRIPT_CSRF_TOKEN = '{{ csrf_token() }}';

        // --- Transcript ---
        const transcriptBaseUrl = '{{ $transcriptBaseUrl }}';
        let transcriptLiveId = null;
        let transcriptPollTimer = null;
        let transcriptPollAttempts = 0;

        function transcriptUrl(liveId, suffix = '') {
            return `${transcriptBaseUrl}/${liveId}/transcript${suffix}`;
        }

        function clearTranscriptPoll() {
            if (transcriptPollTimer) {
                clearTimeout(transcriptPollTimer);
                transcriptPollTimer = null;
            }
        }

        function scheduleTranscriptPoll() {
            clearTranscriptPoll();

            if (transcriptPollAttempts >= 30 || !transcriptLiveId) {
                return;
            }

            transcriptPollAttempts++;
            transcriptPollTimer = setTimeout(() => {
                if (transcriptLiveId) {
                    loadTranscript(transcriptLiveId, true);
                }
            }, 4000);
        }

        function openTranscriptModal(liveId) {
            transcriptLiveId = liveId;
            transcriptPollAttempts = 0;
            clearTranscriptPoll();

            document.getElementById('transcript-subtitle').textContent = 'Memuat...';
            document.getElementById('transcript-meta').innerHTML = '';
            document.getElementById('transcript-status-badge').classList.add('hidden');
            document.getElementById('transcript-loading').classList.remove('hidden');
            document.getElementById('transcript-empty').classList.add('hidden');
            document.getElementById('transcript-error-box').classList.add('hidden');
            document.getElementById('transcript-content').classList.add('hidden');
            document.getElementById('transcript-segments').classList.add('hidden');

            const fileInput = document.getElementById('transcript-file');
            if (fileInput) {
                fileInput.value = '';
            }

            Flux.modal('modal-live-transcript').show();
            loadTranscript(liveId);
        }

        function showTranscriptError(message) {
            const box = document.getElementById('transcript-error-box');
            box.textContent = message;
            box.classList.remove('hidden');
        }

        function formatTranscriptTime(seconds) {
            if (seconds === null || seconds === undefined || seconds === '' || Number.isNaN(Number(seconds))) {
                return '';
            }

            const total = Math.max(0, Math.floor(Number(seconds)));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;

            return h > 0
                ? `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
                : `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        function renderTranscript(data) {
            const live = data.live || {};
            const transcript = data.transcript;
            const recording = data.recording;

            document.getElementById('transcript-subtitle').textContent =
                `${live.platform || '–'} • ${live.live_date || '–'}${live.additional_info ? ' • ' + live.additional_info : ''}`;

            const meta = document.getElementById('transcript-meta');
            meta.innerHTML = '';

            if (transcript) {
                const items = [
                    transcript.source_label || transcript.source,
                    (transcript.format || 'txt').toUpperCase(),
                    transcript.language ? `Bahasa: ${transcript.language}` : null,
                    transcript.word_count ? `${Number(transcript.word_count).toLocaleString('id-ID')} kata` : null,
                ].filter(Boolean);

                items.forEach((item) => {
                    const badge = document.createElement('span');
                    badge.className = 'rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300';
                    badge.textContent = item;
                    meta.appendChild(badge);
                });
            }

            const statusBadge = document.getElementById('transcript-status-badge');
            if (transcript) {
                statusBadge.textContent = transcript.status_label || transcript.status || '';
                statusBadge.className = `rounded-full border px-2.5 py-1 text-xs font-semibold ${transcript.status_badge || ''}`;
                statusBadge.classList.remove('hidden');
            } else {
                statusBadge.classList.add('hidden');
            }

            document.getElementById('transcript-loading').classList.add('hidden');

            const errorBox = document.getElementById('transcript-error-box');
            if (transcript && transcript.status === 'failed' && transcript.error_message) {
                showTranscriptError(transcript.error_message);
            } else {
                errorBox.classList.add('hidden');
            }

            const isEmptyActive = transcript && ['pending', 'processing'].includes(transcript.status);
            const contentEl = document.getElementById('transcript-content');
            const segmentsEl = document.getElementById('transcript-segments');
            const emptyEl = document.getElementById('transcript-empty');

            if (isEmptyActive) {
                contentEl.classList.add('hidden');
                segmentsEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
                emptyEl.textContent = transcript.status === 'pending'
                    ? 'Transkripsi menunggu antrean. Halaman ini akan memuat ulang status secara otomatis.'
                    : 'Transkripsi sedang diproses di latar belakang. Halaman ini akan memuat ulang status secara otomatis.';
                scheduleTranscriptPoll();
            } else if (transcript && transcript.content) {
                clearTranscriptPoll();
                emptyEl.classList.add('hidden');

                if (Array.isArray(transcript.segments) && transcript.segments.length > 0) {
                    contentEl.classList.add('hidden');
                    segmentsEl.classList.remove('hidden');
                    segmentsEl.innerHTML = '';
                    transcript.segments.forEach((segment) => {
                        const row = document.createElement('div');
                        row.className = 'flex gap-3 rounded-lg border border-zinc-100 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-900/60';
                        const time = document.createElement('span');
                        time.className = 'shrink-0 font-mono text-xs text-zinc-400';
                        time.textContent = formatTranscriptTime(segment.start);
                        const text = document.createElement('span');
                        text.className = 'min-w-0 flex-1 whitespace-pre-wrap leading-6 text-zinc-700 dark:text-zinc-200';
                        text.textContent = segment.text || '';
                        row.appendChild(time);
                        row.appendChild(text);
                        segmentsEl.appendChild(row);
                    });
                } else {
                    segmentsEl.classList.add('hidden');
                    contentEl.classList.remove('hidden');
                    contentEl.textContent = transcript.content;
                }
            } else {
                clearTranscriptPoll();
                contentEl.classList.add('hidden');
                segmentsEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
                emptyEl.textContent = 'Belum ada transkrip untuk live ini. Unggah berkas .txt/.srt atau buat transkripsi dari rekaman live.';
            }

            const generateButton = document.getElementById('btn-transcribe-live');
            const recordingInfo = document.getElementById('transcript-recording-info');

            if (generateButton) {
                generateButton.disabled = !recording || isEmptyActive;
                if (recordingInfo) {
                    recordingInfo.textContent = recording
                        ? `Rekaman: ${recording.member_name || 'Live'} • ${recording.started_at || '–'} (${recording.duration || '–'})`
                        : 'Tidak ada rekaman live yang cocok untuk sesi ini.';
                }
            }
        }

        async function loadTranscript(liveId, silent = false) {
            if (!silent) {
                document.getElementById('transcript-loading').classList.remove('hidden');
            }

            try {
                const response = await fetch(transcriptUrl(liveId), {
                    headers: { 'Accept': 'application/json' },
                });
                const payload = await response.json();

                if (!response.ok || !payload.success) {
                    throw new Error(payload.message || 'Gagal memuat transkrip.');
                }

                if (transcriptLiveId === liveId) {
                    renderTranscript(payload.data || {});
                }
            } catch (error) {
                if (transcriptLiveId !== liveId) {
                    return;
                }

                document.getElementById('transcript-loading').classList.add('hidden');
                showTranscriptError(error && error.message ? error.message : 'Gagal memuat transkrip.');
            }
        }

        async function uploadTranscript(event) {
            event.preventDefault();

            const liveId = transcriptLiveId;
            const fileInput = document.getElementById('transcript-file');
            const file = fileInput && fileInput.files ? fileInput.files[0] : null;

            if (!liveId || !file) {
                window.appAlert('Pilih berkas transkrip terlebih dahulu.', { variant: 'error' });

                return;
            }

            const button = document.getElementById('btn-upload-transcript');
            const originalText = button ? button.textContent : '';
            if (button) {
                button.disabled = true;
                button.textContent = 'Uploading...';
            }

            const formData = new FormData();
            formData.append('transcript', file);

            try {
                const response = await fetch(transcriptUrl(liveId, '/upload'), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': TRANSCRIPT_CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json();

                if (!response.ok || !payload.success) {
                    const firstError = payload.errors
                        ? Object.values(payload.errors).flat()[0]
                        : null;
                    throw new Error(firstError || payload.message || 'Upload transkrip gagal.');
                }

                if (payload.data) {
                    renderTranscript(payload.data);
                }
                if (fileInput) {
                    fileInput.value = '';
                }
                window.appAlert(payload.message || 'Transkrip berhasil diunggah.', { variant: 'success' });
            } catch (error) {
                window.appAlert(error && error.message ? error.message : 'Upload transkrip gagal.', { variant: 'error' });
            } finally {
                if (button) {
                    button.disabled = false;
                    button.textContent = originalText;
                }
            }
        }

        async function generateTranscript() {
            const liveId = transcriptLiveId;
            const button = document.getElementById('btn-transcribe-live');

            if (!liveId || !button) {
                return;
            }

            const originalText = button.textContent;
            button.disabled = true;
            button.textContent = 'Menyiapkan...';

            try {
                const response = await fetch(transcriptUrl(liveId, '/transcribe'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': TRANSCRIPT_CSRF_TOKEN,
                    },
                    body: JSON.stringify({}),
                });
                const payload = await response.json();

                if (!response.ok || !payload.success) {
                    throw new Error(payload.message || 'Gagal memulai transkripsi.');
                }

                transcriptPollAttempts = 0;
                if (payload.data) {
                    renderTranscript(payload.data);
                }
                window.appAlert(payload.message || 'Transkripsi sedang diproses.', { variant: 'success' });
            } catch (error) {
                button.disabled = false;
                window.appAlert(error && error.message ? error.message : 'Gagal memulai transkripsi.', { variant: 'error' });
            } finally {
                button.textContent = originalText;
                loadTranscript(liveId, true);
            }
        }
    </script>
