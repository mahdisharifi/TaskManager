<?php

namespace App\Livewire;

use App\Models\AdminCommandPreset;
use App\Models\AdminCommandRun;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Symfony\Component\Process\Process;
use Throwable;

class AdminCommands extends Component
{
    public string $presetName = '';
    public string $presetCommand = '';
    public string $presetParametersJson = '{}';
    public string $commandSearch = '';
    public string $selectedCommand = '';
    public string $parametersJson = '{}';
    public ?int $lastRunId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $this->selectedCommand = array_key_first($this->allCommands()) ?? '';
    }

    public function hydrate(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    public function updatedCommandSearch(): void
    {
        $matchingCommands = $this->filteredCommands();

        if (! array_key_exists($this->selectedCommand, $matchingCommands)) {
            $this->selectedCommand = array_key_first($matchingCommands) ?? '';
        }
    }

    public function savePreset(): void
    {
        $data = $this->validate([
            'presetName' => ['required', 'string', 'max:80'],
            'presetCommand' => ['required', Rule::in(array_keys($this->allCommands()))],
            'presetParametersJson' => ['required', 'string', 'json', 'max:10000'],
        ]);

        $parameters = $this->decodeParameters($data['presetParametersJson'], 'presetParametersJson');

        AdminCommandPreset::create([
            'name' => $data['presetName'],
            'command' => $data['presetCommand'],
            'parameters' => $parameters,
            'created_by' => auth()->id(),
        ]);

        $this->reset(['presetName', 'presetCommand']);
        $this->presetParametersJson = '{}';
        session()->flash('notice', 'دستور شخصی ساخته شد.');
    }

    public function togglePreset(int $id): void
    {
        $preset = AdminCommandPreset::findOrFail($id);
        abort_unless(array_key_exists($preset->command, $this->allCommands()), 403);
        $preset->update(['is_enabled' => ! $preset->is_enabled]);
    }

    public function deletePreset(int $id): void
    {
        AdminCommandPreset::findOrFail($id)->delete();
    }

    public function runSelected(): void
    {
        $commands = $this->allCommands();
        abort_unless(array_key_exists($this->selectedCommand, $commands), 403);

        $data = $this->validate([
            'parametersJson' => ['required', 'string', 'json', 'max:10000'],
        ]);
        $parameters = $this->decodeParameters($data['parametersJson'], 'parametersJson');
        $this->execute($this->selectedCommand, $parameters, $this->selectedCommand);
    }

    public function run(string $command, ?int $presetId = null): void
    {
        $commands = $this->allCommands();
        abort_unless(array_key_exists($command, $commands), 403);

        $parameters = [];
        $label = $commands[$command]['label'];

        if ($presetId !== null) {
            $preset = AdminCommandPreset::whereKey($presetId)->where('is_enabled', true)->firstOrFail();
            abort_unless($preset->command === $command, 403);
            $parameters = $preset->parameters ?? [];
            $label = $preset->name;
        }

        if ($command === 'migrate:status' && ! Schema::hasTable('migrations')) {
            $this->recordRun($command, $label, 'جدول migrations وجود ندارد. ابتدا migrationهای برنامه را اجرا کنید.', 1);

            return;
        }

        $this->execute($command, $parameters, $label);
    }

    private function allCommands(): array
    {
        $overrides = config('admin_commands.commands', []);
        $commands = [];

        foreach (Artisan::all() as $name => $artisanCommand) {
            $commands[$name] = [
                'label' => $overrides[$name]['label'] ?? $name,
                'group' => $overrides[$name]['group'] ?? 'سایر فرمان‌ها',
                'description' => $overrides[$name]['description'] ?? $artisanCommand->getDescription(),
                'confirm' => $overrides[$name]['confirm'] ?? false,
            ];
        }

        ksort($commands);

        return $commands;
    }

    private function filteredCommands(): array
    {
        $search = mb_strtolower(trim($this->commandSearch));

        return array_filter($this->allCommands(), function (array $meta, string $name) use ($search): bool {
            if ($search === '') {
                return true;
            }

            return str_contains(mb_strtolower($name), $search)
                || str_contains(mb_strtolower($meta['label']), $search)
                || str_contains(mb_strtolower($meta['description']), $search);
        }, ARRAY_FILTER_USE_BOTH);
    }

    private function decodeParameters(string $json, string $field): array
    {
        if (mb_strlen($json) > 10000) {
            throw ValidationException::withMessages([$field => 'حجم پارامترها نمی‌تواند بیشتر از ۱۰٬۰۰۰ نویسه باشد.']);
        }

        try {
            $decoded = json_decode(trim($json), false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'پارامترها باید JSON معتبر باشند؛ برای مقدار خالی از {} استفاده کنید.']);
        }

        if (! $decoded instanceof \stdClass) {
            throw ValidationException::withMessages([$field => 'پارامترها باید یک شیء JSON باشند؛ نمونه: {"--force": true}.']);
        }

        $parameters = get_object_vars($decoded);

        foreach ($parameters as $key => $value) {
            $isOption = str_starts_with($key, '--');
            $validKey = $isOption
                ? preg_match('/^--[A-Za-z][A-Za-z0-9-]*$/', $key) === 1
                : preg_match('/^[A-Za-z][A-Za-z0-9_.-]*$/', $key) === 1;

            if (! $validKey) {
                throw ValidationException::withMessages([$field => "نام پارامتر «{$key}» معتبر نیست."]);
            }

            $values = is_array($value) ? $value : [$value];

            foreach ($values as $item) {
                if (! is_scalar($item) && $item !== null) {
                    throw ValidationException::withMessages([$field => 'مقدار پارامترها فقط می‌تواند متن، عدد، true/false یا آرایه‌ای از این موارد باشد.']);
                }
            }
        }

        return $parameters;
    }

    private function execute(string $command, array $parameters, string $label): void
    {
        if ($command === 'migrate:status' && ! Schema::hasTable('migrations')) {
            $this->recordRun($command, $label, 'جدول migrations وجود ندارد. ابتدا migrationهای برنامه را اجرا کنید.', 1);

            return;
        }

        $timeout = max(5, min(90, (int) config('admin_commands.timeout', 55)));
        @set_time_limit($timeout + 10);

        if (! $this->canSpawnProcess() && in_array($command, config('admin_commands.requires_process', []), true)) {
            $this->recordRun($command, $label, 'این فرمان یک سرویس طولانی‌مدت است و روی این سرور اجرای فرایند جداگانهٔ PHP در دسترس نیست؛ آن را از SSH یا Cron اجرا کنید.', 1);

            return;
        }

        try {
            if ($this->canSpawnProcess()) {
                $process = new Process(
                    [config('admin_commands.php_binary', PHP_BINARY), base_path('artisan'), $command, '--no-interaction', '--no-ansi', ...$this->toArguments($parameters)],
                    base_path(),
                );
                $process->setTimeout($timeout);
                $process->run();
                $code = $process->getExitCode() ?? 1;
                $output = trim($process->getOutput().$process->getErrorOutput());
            } else {
                $parameters['--no-interaction'] = true;
                $parameters['--no-ansi'] = true;
                $code = Artisan::call($command, $parameters);
                $output = trim(Artisan::output());
            }
        } catch (Throwable $exception) {
            $code = 1;
            $output = isset($process)
                ? trim($process->getOutput().$process->getErrorOutput()."\n".$exception::class.': '.$exception->getMessage())
                : $exception::class.': '.$exception->getMessage();
        }

        $this->recordRun($command, $label, mb_substr($output, 0, 20000), max(0, min(65535, $code)));
    }

    private function canSpawnProcess(): bool
    {
        $disabledFunctions = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return function_exists('proc_open') && ! in_array('proc_open', $disabledFunctions, true);
    }

    private function toArguments(array $parameters): array
    {
        $options = [];
        $arguments = [];

        foreach ($parameters as $key => $value) {
            $values = is_array($value) ? $value : [$value];

            if (str_starts_with($key, '--')) {
                foreach ($values as $item) {
                    if ($item === null || $item === false) {
                        continue;
                    }

                    if ($item === true) {
                        $options[] = $key;
                    } else {
                        $options[] = $key.'='.$item;
                    }
                }

                continue;
            }

            foreach ($values as $item) {
                if ($item !== null) {
                    $arguments[] = is_bool($item) ? ($item ? '1' : '0') : (string) $item;
                }
            }
        }

        if ($arguments !== []) {
            return [...$options, '--', ...$arguments];
        }

        return $options;
    }

    private function recordRun(string $command, string $label, string $output, int $code): void
    {
        $run = AdminCommandRun::create([
            'user_id' => auth()->id(),
            'command' => $command,
            'display_name' => $label,
            'output' => $output,
            'exit_code' => $code,
        ]);

        $this->lastRunId = $run->id;
    }

    public function render()
    {
        $commands = $this->allCommands();

        return view('livewire.admin-commands', [
            'catalog' => array_intersect_key($commands, config('admin_commands.commands', [])),
            'commands' => $this->filteredCommands(),
            'allCommandNames' => array_keys($commands),
            'commandCount' => count($commands),
            'phpBinary' => config('admin_commands.php_binary', PHP_BINARY),
            'presets' => AdminCommandPreset::latest()->get(),
            'runs' => AdminCommandRun::with('user')->latest()->limit(20)->get(),
            'lastRun' => $this->lastRunId ? AdminCommandRun::find($this->lastRunId) : null,
        ])->layout('layouts.app');
    }
}
