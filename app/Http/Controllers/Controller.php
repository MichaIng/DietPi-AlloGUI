<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // Allo Boss2 DAC mixer controls: view variable name => [amixer control name, output line to read]
    protected const BOSS2_CONTROLS = [
        'Master' => ['Master', 'Front Left:'],
        'Digital' => ['Digital', 'Front Left:'],
        'pcm_de_emphasis_filter' => ['PCM De-emphasis Filter', 'Mono:'],
        'pcm_filter_speed' => ['PCM Filter Speed', 'Item0:'],
        'pcm_high_pass_filter' => ['PCM High-pass Filter', 'Mono:'],
        'pcm_nonoversample' => ['PCM Nonoversample Emulate', 'Mono:'],
        'pcm_phase_compensation' => ['PCM Phase Compensation', 'Mono:'],
        'hv_enable' => ['HV_Enable', 'Mono:'],
    ];

    /**
     * Get a request parameter as string, empty if missing or not a string
     */
    protected function param(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? $value : '';
    }

    /**
     * Run a command of the root helper. Every argument is passed as a single shell-escaped argument.
     * - If the command fails, the request is aborted, and the error is shown on the previous page, or returned with status 422 to AJAX requests.
     *
     * @return array Output lines
     */
    protected function root(string ...$args): array
    {
        $output = [];
        $status = 1;
        exec($this->rootCommand($args) . ' 2>&1', $output, $status);
        if ($status !== 0) {
            // Show last non-empty output line without colour codes
            $lines = array_filter(array_map(function (string $line): string {
                return trim(preg_replace('/\e\[[0-9;]*m/', '', $line));
            }, $output), 'strlen');
            $error = 'Failed to apply settings: ' . (end($lines) ?: "Command \"$args[0]\" failed with exit code $status");
            throw new HttpResponseException(request()->ajax() ? response($error, 422) : redirect()->back()->with(['custom_error' => $error]));
        }

        return $output;
    }

    /**
     * Run a read-only command of the root helper. Failures are ignored, to show the page with missing values instead.
     *
     * @return array Output lines
     */
    protected function rootRead(string ...$args): array
    {
        $output = [];
        exec($this->rootCommand($args), $output);

        return $output;
    }

    /**
     * Get the sudo command line for the root helper with shell-escaped arguments
     */
    private function rootCommand(array $args): string
    {
        return 'sudo -n ' . escapeshellarg(base_path('bin/allo-root')) . ' ' . implode(' ', array_map('escapeshellarg', $args));
    }

    /**
     * Get the list of available Allo Boss2 mixer controls and their current values. Requires "audio" group membership.
     *
     * @return array ['controls' => array of control names, 'values' => array of view variable name => value]
     */
    protected function boss2Mixer(): array
    {
        $controls = [];
        $values = array_fill_keys(array_keys(self::BOSS2_CONTROLS), '');
        exec('amixer -c Boss2 scontrols', $output);
        foreach ($output as $line) {
            if (preg_match("/^Simple mixer control '([^']+)'/", $line, $match)) {
                $controls[] = $match[1];
            }
        }
        foreach (self::BOSS2_CONTROLS as $var => [$control, $prefix]) {
            if (!in_array($control, $controls, true)) {
                continue;
            }
            $output = [];
            exec('amixer -c Boss2 get ' . escapeshellarg($control), $output);
            foreach ($output as $line) {
                $line = trim($line);
                if (strpos($line, $prefix) !== 0) {
                    continue;
                }
                if ($prefix === 'Item0:') {
                    $values[$var] = substr($line, strlen($prefix));
                } elseif ($prefix === 'Front Left:') {
                    $values[$var] = preg_match('/\[(\d+)%\]/', $line, $match) ? $match[1] : '';
                } else {
                    $values[$var] = preg_match('/\[([^\]]*)\]/', $line, $match) ? $match[1] : '';
                }
                break;
            }
        }

        return ['controls' => $controls, 'values' => $values];
    }

    /**
     * Get MPD output format and SoX resampler settings from /etc/mpd.conf
     *
     * @return array ['frequency' => string, 'bitDepth' => string, 'soxrQuality' => string]
     */
    protected function mpdConfig(): array
    {
        $config = ['frequency' => 'Native', 'bitDepth' => 'Native', 'soxrQuality' => ''];
        foreach ($this->rootRead('mpd-get') as $line) {
            if (preg_match('/^format\s+"(\d+):(\w+):/', $line, $match)) {
                $config['frequency'] = $match[1];
                $config['bitDepth'] = $match[2];
            } elseif (preg_match('/^samplerate_converter\s+"(soxr [^"]+)"/', $line, $match)) {
                $config['soxrQuality'] = $match[1];
            }
        }

        return $config;
    }

    /**
     * Get Shairport Sync output rate and format from /usr/local/etc/shairport-sync.conf
     *
     * @return array ['frequency' => string, 'bitDepth' => string]
     */
    protected function shairportConfig(): array
    {
        $config = ['frequency' => '', 'bitDepth' => ''];
        $file = @file('/usr/local/etc/shairport-sync.conf', FILE_IGNORE_NEW_LINES) ?: [];
        foreach ($file as $line) {
            if ($config['frequency'] === '' && preg_match('/output_rate\s*=\s*"?(\w+)"?;/', $line, $match)) {
                $config['frequency'] = $match[1];
            } elseif ($config['bitDepth'] === '' && preg_match('/output_format\s*=\s*"S?(\w+)";/', $line, $match)) {
                $config['bitDepth'] = $match[1];
            }
        }

        return $config;
    }

    /**
     * Get Squeezelite sample format and DSD output format from /etc/default/squeezelite
     *
     * @return array ['bitDepth' => string, 'dsd' => string]
     */
    protected function squeezeliteConfig(): array
    {
        $config = ['bitDepth' => '16', 'dsd' => 'disabled'];
        $file = (string) @file_get_contents('/etc/default/squeezelite');
        if (preg_match('/^\s*ARGS=(.*)$/m', $file, $args)) {
            if (preg_match('/(?:^|[\s\'"])-a\s+\d*:\d*:(\w+)/', $args[1], $match)) {
                $config['bitDepth'] = $match[1];
            }
            if (preg_match('/(?:^|[\s\'"])-D\s+\S*:(\w+)/', $args[1], $match)) {
                $config['dsd'] = $match[1];
            }
        }

        return $config;
    }

    /**
     * Get WiFi hotspot SSID and passphrase from /etc/hostapd/hostapd.conf
     *
     * @return array ['ssid' => string, 'passphrase' => string]
     */
    protected function wifiConfig(): array
    {
        $config = ['ssid' => '', 'passphrase' => ''];
        foreach ($this->rootRead('wifi-get') as $line) {
            if (strpos($line, 'ssid=') === 0) {
                $config['ssid'] = substr($line, 5);
            } elseif (strpos($line, 'wpa_passphrase=') === 0) {
                $config['passphrase'] = substr($line, 15);
            }
        }

        return $config;
    }
}
