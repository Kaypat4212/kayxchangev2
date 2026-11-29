<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;
use App\Models\BugReport;
use App\Models\FeatureRequest;

class AdminTerminalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    // ─────────────────────────── PIN management ───────────────────────────────

    /**
     * Check whether the current session has a valid terminal PIN unlock.
     */
    private function isPinUnlocked(): bool
    {
        return session('terminal_pin_unlocked_at') &&
               now()->diffInMinutes(session('terminal_pin_unlocked_at')) < 30;
    }

    /**
     * Verify the submitted PIN against the one stored in .env / config.
     */
    private function checkPin(string $pin): bool
    {
        $stored = (string) config('admin.terminal_pin', '');
        if (empty($stored)) {
            return false; // PIN not configured — disallow all access
        }
        // Support both plain text and bcrypt-hashed PINs
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2b$')) {
            return Hash::check($pin, $stored);
        }
        return hash_equals($stored, $pin);
    }

    // ─────────────────────────── Main page ────────────────────────────────────

    public function index()
    {
        $unlocked = $this->isPinUnlocked();
        $terminalPinConfigured = (string) config('admin.terminal_pin', '') !== '';
        try {
            $siteMode = \App\Models\AdminSetting::getSetting('runtime_mode', 'production');
        } catch (\Throwable $e) {
            report($e);
            $siteMode = 'production';
        }
        return view('admin.terminal', compact('unlocked', 'terminalPinConfigured', 'siteMode'));
    }

    // ─────────────────────────── PIN unlock ───────────────────────────────────

    public function unlock(Request $request)
    {
        $request->validate(['pin' => 'required|string|min:4|max:32']);

        // Rate-limit: 5 attempts per 10 minutes per admin
        $cacheKey = 'terminal_pin_attempts_' . auth()->id();
        $attempts = Cache::get($cacheKey, 0);

        if ($attempts >= 5) {
            return back()->with('pin_error', '⛔ Too many incorrect attempts. Please try again in 10 minutes.');
        }

        if (!$this->checkPin($request->pin)) {
            Cache::put($cacheKey, $attempts + 1, now()->addMinutes(10));
            Log::warning('Terminal PIN failed', [
                'admin_id' => auth()->id(),
                'ip'       => $request->ip(),
                'attempts' => $attempts + 1,
            ]);
            $remaining = max(0, 4 - $attempts);
            return back()
                ->with('pin_error', '❌ Incorrect PIN.')
                ->with('pin_attempts_left', $remaining);
        }

        // Correct — unlock
        Cache::forget($cacheKey);
        session(['terminal_pin_unlocked_at' => now()]);

        Log::info('Terminal PIN unlocked', [
            'admin_id' => auth()->id(),
            'ip'       => $request->ip(),
        ]);

        return redirect()->route('admin.terminal')->with('success', '✅ Terminal unlocked.');
    }

    public function lock(Request $request)
    {
        session()->forget('terminal_pin_unlocked_at');
        return redirect()->route('admin.terminal')->with('success', '🔒 Terminal locked.');
    }

    // ─────────────────────────── Artisan runner ───────────────────────────────

    /**
     * Allowed artisan commands (allowlist for security).
     * Only these commands may be executed.
     */
    private const ALLOWED_ARTISAN = [
        'migrate',
        'migrate:status',
        'migrate:rollback',
        'db:seed',
        'cache:clear',
        'config:clear',
        'config:cache',
        'route:clear',
        'route:cache',
        'view:clear',
        'view:cache',
        'queue:restart',
        'storage:link',
        'optimize',
        'optimize:clear',
        'schedule:run',
        'about',
        'inspire',
        'telescope:clear',
        'telescope:prune',
        'down',
        'up',
        'telegram:setup',
        'list',
        'route:list',
        'schedule:list',
        'event:list',
        'event:clear',
        'event:cache',
        'schedule:clear-cache',
        'queue:failed',
        'clear-compiled',
    ];

    /** Exact, argument-free commands exposed in the normal-command panel. */
    private const ALLOWED_SYSTEM_COMMANDS = [
        'pwd' => ['pwd'],
        'php -v' => ['php', '-v'],
        'php artisan --version' => ['php', 'artisan', '--version'],
        'git --version' => ['git', '--version'],
        'git status --short --branch' => ['git', 'status', '--short', '--branch'],
        'git log -5 --oneline' => ['git', 'log', '-5', '--oneline'],
        'git rev-parse --short HEAD' => ['git', 'rev-parse', '--short', 'HEAD'],
    ];

    /**
     * Run exact, approved system commands. This intentionally is not a shell:
     * no pipes, redirects, variables, command chaining, or arbitrary arguments.
     */
    public function runSystem(Request $request)
    {
        if (!$this->isPinUnlocked()) {
            return response()->json(['output' => 'Terminal locked. Enter PIN first.'], 403);
        }

        $request->validate(['command' => 'required|string|max:160']);
        $command = trim((string) $request->input('command'));

        if ($command === 'git pull --ff-only origin main') {
            return $this->pullMainBranch();
        }

        $argv = self::ALLOWED_SYSTEM_COMMANDS[$command] ?? null;
        if ($argv === null) {
            Log::warning('Terminal: blocked system command', [
                'admin_id' => auth()->id(),
                'command' => mb_substr($command, 0, 80),
            ]);

            return response()->json([
                'output' => "Command not allowed. Use one of the listed normal commands or the Artisan command panel.",
            ], 403);
        }

        return $this->runProcessCommand($argv, $command, 30);
    }

    private function pullMainBranch()
    {
        try {
            $branch = new Process(['git', 'branch', '--show-current'], base_path());
            $branch->setTimeout(10);
            $branch->run();
            if (!$branch->isSuccessful() || trim($branch->getOutput()) !== 'main') {
                return response()->json(['output' => 'Deploy pull stopped: this checkout is not on the main branch.'], 409);
            }

            $status = new Process(['git', 'status', '--porcelain'], base_path());
            $status->setTimeout(10);
            $status->run();
            if (!$status->isSuccessful()) {
                return response()->json(['output' => 'Deploy pull stopped: could not verify the checkout status. ' . trim($status->getErrorOutput())], 422);
            }
            if (trim($status->getOutput()) !== '') {
                return response()->json(['output' => 'Deploy pull stopped: the checkout has uncommitted changes. Review git status and clean or commit them before deploying.'], 409);
            }

            Log::warning('Terminal: admin requested fast-forward deployment pull', ['admin_id' => auth()->id()]);
            return $this->runProcessCommand(['git', 'pull', '--ff-only', 'origin', 'main'], 'git pull --ff-only origin main', 90);
        } catch (\Throwable $e) {
            Log::error('Terminal: deploy preflight failed', ['admin_id' => auth()->id(), 'error' => $e->getMessage()]);
            return response()->json(['output' => 'Deploy pull could not run. Confirm Git is installed and the application directory is a Git checkout.'], 500);
        }
    }

    private function runProcessCommand(array $argv, string $label, int $timeout)
    {
        try {
            $process = new Process($argv, base_path());
            $process->setTimeout($timeout);
            $process->run();

            $output = trim($process->getOutput() . ($process->getErrorOutput() ? "\n" . $process->getErrorOutput() : ''));
            $output = mb_substr($output, 0, 16000);
            $exitCode = $process->getExitCode() ?? 1;

            Log::info('Terminal: system command completed', [
                'admin_id' => auth()->id(),
                'command' => $label,
                'exit_code' => $exitCode,
            ]);

            return response()->json([
                'output' => $output !== '' ? $output : ($exitCode === 0 ? 'Command completed with no output.' : 'Command failed with no output.'),
                'exit_code' => $exitCode,
                'commands_run' => 1,
            ], $exitCode === 0 ? 200 : 422);
        } catch (\Throwable $e) {
            Log::error('Terminal: system command failed', [
                'admin_id' => auth()->id(),
                'command' => $label,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['output' => 'Command could not run. Check that the required program is installed and available to PHP.'], 500);
        }
    }

    public function runArtisan(Request $request)
    {
        if (!$this->isPinUnlocked()) {
            return response()->json(['output' => '⛔ Terminal locked. Enter PIN first.'], 403);
        }

        $request->validate(['command' => 'required|string|max:4000']);

        $lines = preg_split('/\R/u', trim((string) $request->input('command'))) ?: [];
        $commands = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            $line = preg_replace('/^(php\s+)?artisan\s+/', '', $line);
            $commands[] = trim($line);
        }

        if (!$commands || count($commands) > 10) {
            return response()->json(['output' => 'Paste between 1 and 10 allowlisted Artisan commands, one command per line.'], 422);
        }

        $results = [];
        $finalExitCode = 0;
        foreach ($commands as $input) {
            // This is an Artisan-only console. Reject shell syntax and control operators.
            if (preg_match('/[;&|`$<>\r\n]/', $input)
                || !preg_match('/^([a-zA-Z0-9:_-]+)(?:\s+(.+))?$/', $input, $matches)) {
                return response()->json(['output' => 'Only plain Artisan command lines are accepted. Shell syntax and pasted PHP are not supported.'], 422);
            }

            $command = $matches[1];
            $args = trim($matches[2] ?? '');
            if (!in_array($command, self::ALLOWED_ARTISAN, true)) {
                Log::warning('Terminal: blocked Artisan command', ['admin_id' => auth()->id(), 'command_name' => $command]);
                return response()->json([
                    'output' => "⛔ Command [{$command}] is not in the allowed list.\n\nAllowed: " . implode(', ', self::ALLOWED_ARTISAN),
                ], 403);
            }

            if ($args !== '' && !$this->validArtisanArguments($command, $args)) {
                return response()->json(['output' => "⛔ Arguments are not allowed for [{$command}]. Remove options or use an approved maintenance command."], 422);
            }

            Log::info('Terminal: running allowlisted Artisan command', ['admin_id' => auth()->id(), 'command_name' => $command]);
            try {
                $buffer = new \Symfony\Component\Console\Output\BufferedOutput();
                $finalExitCode = Artisan::call($input, [], $buffer);
                $results[] = '$ php artisan ' . $input . "\n" . (trim($buffer->fetch()) ?: "Done. Exit code: {$finalExitCode}");
                if ($finalExitCode !== 0) break;
            } catch (\Throwable $e) {
                Log::error('Terminal: Artisan command exception', ['command_name' => $command, 'error' => $e->getMessage()]);
                $results[] = '$ php artisan ' . $command . "\n❌ Error: " . $e->getMessage();
                $finalExitCode = 1;
                break;
            }
        }

        return response()->json([
            'output' => implode("\n\n", $results),
            'exit_code' => $finalExitCode,
            'commands_run' => count($results),
        ], $finalExitCode === 0 ? 200 : 422);
    }

    private function validArtisanArguments(string $command, string $args): bool
    {
        $tokens = preg_split('/\s+/', $args) ?: [];
        foreach ($tokens as $token) {
            $allowed = match ($command) {
                'migrate' => in_array($token, ['--force', '--pretend'], true),
                'migrate:rollback' => in_array($token, ['--force', '--pretend'], true) || preg_match('/^--step=\d{1,3}$/', $token),
                'db:seed' => $token === '--force' || preg_match('/^--class=[A-Za-z_][A-Za-z0-9_]*$/', $token),
                'telescope:prune' => preg_match('/^--hours=\d{1,4}$/', $token),
                default => false,
            };
            if (!$allowed) return false;
        }
        return true;
    }

    // ─────────────────────────── Admin: Bug Reports ───────────────────────────

    public function bugReports(Request $request)
    {
        $query = BugReport::with('user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $reports = $query->paginate(20)->appends($request->query());
        $stats  = [
            'open'          => BugReport::where('status', 'open')->count(),
            'investigating' => BugReport::where('status', 'investigating')->count(),
            'resolved'      => BugReport::where('status', 'resolved')->count(),
            'closed'        => BugReport::where('status', 'closed')->count(),
        ];

        return view('admin.bug-reports', compact('reports', 'stats'));
    }

    public function updateBugReport(Request $request, BugReport $bugReport)
    {
        $request->validate([
            'status'      => 'required|in:open,investigating,resolved,closed',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $bugReport->update([
            'status'      => $request->status,
            'admin_notes' => $request->admin_notes,
            'resolved_at' => in_array($request->status, ['resolved', 'closed']) ? now() : null,
        ]);

        return response()->json(['success' => true, 'status' => $bugReport->status]);
    }

    // ─────────────────────────── Admin: Feature Requests ─────────────────────

    public function featureRequests(Request $request)
    {
        $query = FeatureRequest::with('user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $requests = $query->paginate(20)->appends($request->query());
        $stats   = [
            'pending'   => FeatureRequest::where('status', 'pending')->count(),
            'in_review' => FeatureRequest::where('status', 'in_review')->count(),
            'planned'   => FeatureRequest::where('status', 'planned')->count(),
            'completed' => FeatureRequest::where('status', 'completed')->count(),
            'rejected'  => FeatureRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.feature-requests', compact('requests', 'stats'));
    }

    public function updateFeatureRequest(Request $request, FeatureRequest $featureRequest)
    {
        $request->validate([
            'status'      => 'required|in:pending,in_review,planned,completed,rejected',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $featureRequest->update([
            'status'      => $request->status,
            'admin_notes' => $request->admin_notes,
        ]);

        return response()->json(['success' => true, 'status' => $featureRequest->status]);
    }
}
