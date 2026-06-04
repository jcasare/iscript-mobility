<?php

namespace App\Http\Controllers;

use App\Enums\BugReportStatus;
use App\Http\Requests\StoreBugReportRequest;
use App\Http\Requests\UpdateBugReportStatusRequest;
use App\Models\BugReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BugReportController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $reports = BugReport::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->with('reporter:id,name,email')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('BugReports/Index', [
            'reports' => $reports,
            'filters' => ['status' => $status],
            'statuses' => collect(BugReportStatus::cases())
                ->map(fn (BugReportStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values()
                ->all(),
        ]);
    }

    public function store(StoreBugReportRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $disk = (string) config('uploads.documents_disk', 'local');

        $screenshotPath = null;
        $screenshotMime = null;
        $screenshotSize = null;

        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
            $filename = Str::ulid()->toBase32().'.'.$ext;
            $screenshotPath = Storage::disk($disk)->putFileAs('bug-reports', $file, $filename);
            $screenshotMime = $file->getMimeType();
            $screenshotSize = $file->getSize();
        }

        BugReport::create([
            'reporter_id' => $request->user()?->getKey(),
            'url' => $data['url'] ?? $request->fullUrl(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'description' => $data['description'],
            'screenshot_disk' => $screenshotPath ? $disk : null,
            'screenshot_path' => $screenshotPath,
            'screenshot_mime' => $screenshotMime,
            'screenshot_size_bytes' => $screenshotSize,
            'status' => BugReportStatus::New->value,
        ]);

        return back()->with('success', 'Thanks for the report.');
    }

    public function updateStatus(UpdateBugReportStatusRequest $request, BugReport $bugReport): RedirectResponse
    {
        $bugReport->update([
            'status' => $request->validated('status'),
            'triage_notes' => $request->validated('triage_notes') ?? $bugReport->triage_notes,
        ]);

        return back();
    }

    public function viewScreenshot(BugReport $bugReport): StreamedResponse
    {
        abort_if($bugReport->screenshot_path === null, 404);

        return Storage::disk((string) $bugReport->screenshot_disk)
            ->response(
                (string) $bugReport->screenshot_path,
                'screenshot',
                ['Content-Type' => $bugReport->screenshot_mime ?: 'application/octet-stream'],
            );
    }
}
