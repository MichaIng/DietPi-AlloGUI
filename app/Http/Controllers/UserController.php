<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function mpdSettings(Request $request)
    {
        $mpd_status = rtrim(exec("systemctl is-active mpd"));
        $ipaddress = exec(". /boot/dietpi/func/dietpi-globals; G_GET_NET ip");
        $current_date = date("M d, Y");
        $current_time = date("h:i a");
        $mpd = $this->mpdConfig();
        $soxrQuality = $mpd['soxrQuality'];
        $soxr_status = $soxrQuality === '' ? 'inactive' : 'active';
        $outputFrequencies = $mpd['frequency'];
        $bitDepth = $mpd['bitDepth'];
        $urlLink = "http://$ipaddress/ompd";

        return view('frontend.mpd_settings')->with(['mpd_status' => $mpd_status, 'soxrQuality' => $soxrQuality, 'outputFrequencies' => $outputFrequencies, 'bitDepth' => $bitDepth, 'current_date' => $current_date, 'current_time' => $current_time, 'urlLink' => $urlLink, 'soxr_status' => $soxr_status, 'ipaddress' => $ipaddress]);
    }

    public function changeMpdSettings(Request $request)
    {
        $mpd_status = $this->param($request, 'mpd');
        $soxr_status = $this->param($request, 'soxrStatus');
        $bitDepth = $this->param($request, 'bitDepth');
        $frequency = $this->param($request, 'frequency');
        $soxrQuality = $this->param($request, 'soxrQuality');
        // if disabled, status = yes ; if enabled, status = no
        if ($mpd_status === 'yes') {

            $this->root('service', 'disable', 'mpd');

        } elseif ($mpd_status === 'no') {

            if ($soxr_status === 'yes') {

                $this->root('mpd-soxr', 'off');

            } elseif ($soxr_status === 'no' && $soxrQuality !== '') {

                $this->root('mpd-soxr', $soxrQuality);

            }

            // 0 = native
            if ($frequency === 'Native' || $bitDepth === 'Native') {

                $this->root('mpd-format', 'native');

            } elseif ($frequency !== '' && $bitDepth !== '') {

                $this->root('mpd-format', $frequency, $bitDepth);

            }

            $this->root('service', 'enable', 'mpd');
            $this->root('service', 'restart', 'mpd');

        }

        return redirect('/user/mpd_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function roonSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $roonStatus = rtrim(exec("systemctl is-active roonbridge"));

        return view('frontend.roon_settings')->with(['current_date' => $current_date, 'roonStatus' => $roonStatus]);
    }

    public function changeRoonSettings(Request $request)
    {
        $roon = $this->param($request, 'roon');
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($roon === 'yes') {
            $this->root('service', 'disable', 'roonbridge');
        } elseif ($roon === 'no') {
            $this->root('service', 'enable', 'roonbridge');
        }

        return redirect('/user/roon_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function gmrenderSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $gmrenderStatus = rtrim(exec("systemctl is-active gmediarender"));

        return view('frontend.gmrender_settings')->with(['current_date' => $current_date, 'gmrenderStatus' => $gmrenderStatus]);
    }

    public function changeGmrenderSettings(Request $request)
    {
        $gmrenderStatus = $this->param($request, 'gmrenderStatus');
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($gmrenderStatus === 'yes') {
            $this->root('service', 'disable', 'gmediarender');
        } elseif ($gmrenderStatus === 'no') {
            $this->root('service', 'enable', 'gmediarender');
        }

        return redirect('/user/gmrender_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function netdataSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $netdataStatus = rtrim(exec("systemctl is-active netdata"));
        $ipLocal = exec(". /boot/dietpi/func/dietpi-globals; G_GET_NET ip");

        return view('frontend.netdata_settings')->with(['current_date' => $current_date, 'netdataStatus' => $netdataStatus, 'ipLocal'=>$ipLocal]);
    }

    public function changeNetdataSettings(Request $request)
    {
        $netdataStatus = $this->param($request, 'netdataStatus');
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($netdataStatus === 'yes') {
            $this->root('service', 'disable', 'netdata');
        } elseif ($netdataStatus === 'no') {
            $this->root('service', 'enable', 'netdata');
        }

        return redirect('/user/netdata_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function squeezeliteSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $squeezeliteStatus = rtrim(exec("systemctl is-active squeezelite"));
        $squeezelite = $this->squeezeliteConfig();
        $bitDepth = $squeezelite['bitDepth'];
        $DSD_NATIVE = $squeezelite['dsd'];

        return view('frontend.squeezelite_settings')->with(['current_date' => $current_date, 'squeezeliteStatus' => $squeezeliteStatus, 'bitDepth'=>$bitDepth, 'DSD_NATIVE'=>$DSD_NATIVE]);
    }

    public function changeSqueezeliteSettings(Request $request)
    {
        $squeezeliteStatus = $this->param($request, 'squeezeliteStatus');
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($squeezeliteStatus === 'yes') {
            $this->root('service', 'disable', 'squeezelite');
        } elseif ($squeezeliteStatus === 'no') {
            $bitDepth = $this->param($request, 'bitDepth');
            $DSD_NATIVE = $this->param($request, 'DSD_NATIVE');
            if ($bitDepth !== '') {
                $this->root('squeezelite-format', $bitDepth, $DSD_NATIVE === '' ? 'disabled' : $DSD_NATIVE);
            }
            $this->root('service', 'enable', 'squeezelite');
            $this->root('service', 'restart', 'squeezelite');
        }

        return redirect('/user/squeezelite_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function shairPortSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $shairPortStatus = rtrim(exec("systemctl is-active shairport-sync"));
        $shairport = $this->shairportConfig();
        $outputFrequencies = $shairport['frequency'];
        $bitDepth = $shairport['bitDepth'];

        return view('frontend.shair_port_settings')->with(['current_date' => $current_date, 'shairPortStatus' => $shairPortStatus, 'outputFrequencies' => $outputFrequencies, 'bitDepth' => $bitDepth]);
    }

    public function changeshairPortSettings(Request $request)
    {
        $shairPort = $this->param($request, 'shairPort');
        $bitDepth = $this->param($request, 'bitDepth');
        $frequency = $this->param($request, 'frequency');
        if ($frequency !== '') {
            $this->root('shairport-rate', $frequency);
        }
        if ($bitDepth !== '') {
            $this->root('shairport-bits', $bitDepth);
        }
        if ($shairPort === 'yes') {
            $this->root('service', 'disable', 'shairport-sync');
        } elseif ($shairPort === 'no') {
            $this->root('service', 'enable', 'shairport-sync');
            $this->root('service', 'restart', 'shairport-sync');
        }

        return redirect('/user/shair_port_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function daemonSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $daemonStatus = rtrim(exec("systemctl is-active networkaudiod"));

        return view('frontend.daemon_settings')->with(['current_date' => $current_date, 'daemonStatus' => $daemonStatus]);
    }

    public function changeDaemonSettings(Request $request)
    {
        $daemon = $this->param($request, 'daemon');
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($daemon === 'yes') {
            $this->root('service', 'disable', 'networkaudiod');
        } elseif ($daemon === 'no') {
            $this->root('service', 'enable', 'networkaudiod');
        }

        return redirect('/user/daemon_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function wifiSettings(Request $request)
    {
        $current_date = date("M d, Y");
        $wifiStatus = rtrim(exec("systemctl is-active hostapd"));
        $wifi = $this->wifiConfig();
        $currentSSID = $wifi['ssid'];
        $currentPasskey = $wifi['passphrase'];

        return view('frontend.wifi_settings')->with(['current_date' => $current_date, 'wifiStatus' => $wifiStatus, 'currentSSID' => $currentSSID, 'currentPasskey' => $currentPasskey]);
    }

    public function changeWifiSettings(Request $request)
    {
        $currentSSID = $this->param($request, 'wifiSsid');
        $wifiStatus = $this->param($request, 'wifiStatus');
        $currentPasskey = $this->param($request, 'wifiPasskey');
        // for changing SSID and passkey
        if ($currentSSID !== '' && $currentPasskey !== '') {
            $this->root('wifi-set', $currentSSID, $currentPasskey);
        }
        // if status to be enabled ,status = no ; if status to be disabled ,status = yes
        if ($wifiStatus === 'yes') {
            $this->root('service', 'disable', 'hostapd');
        } elseif ($wifiStatus === 'no') {
            $this->root('service', 'enable', 'hostapd');
            $this->root('service', 'restart', 'hostapd');
        }

        return redirect('/user/wifi_settings')->with(['custom_message' => 'Successfully updated']);
    }

    public function download(Request $request)
    {
        $run = function (string $command): string {
            $output = [];
            exec($command, $output);
            return implode("\n", $output);
        };
        $output = "\n\n----- USB DAC INFO -----\n\n";
        $output .= $run("lsusb");
        $output .= "\n\n---- USB PORT INFO----\n\n";
        $output .= $run("lsusb -t");
        $output .= "\n\n---- SOUND CARDS INFO----\n\n";
        $hw_param = (string) @file_get_contents('/proc/asound/card1/stream0');
        if ($hw_param === '') {
            $hw_param = "NO SOUND CARDS";
        }
        $output .= $hw_param;
        $output .= "\n\n---- APLAY INFO ----\n\n";
        $output .= $run("aplay -l");
        $output .= "\n\n---- DMESG INFO ----\n\n";
        $output .= implode("\n", $this->rootRead('dmesg'));
        $output .= "\n\n\n--------------*******-----------\n\n";

        return response($output, 200, [
            'Content-Description' => 'File Transfer',
            'Content-Type' => 'application/txt',
            'Content-Disposition' => 'attachment; filename="Sound_Card_Status.txt"',
        ]);
    }

    public function status(Request $request)
    {
        $ipLocal = exec(". /boot/dietpi/func/dietpi-globals; G_GET_NET ip");
        $current_date = date("M d, Y");
        $status = exec("cat /proc/asound/card*/pcm0p/sub0/hw_params");
        $cpu_temp = exec(". /boot/dietpi/func/dietpi-globals; G_OBTAIN_CPU_TEMP");
        $cpu_usage = exec(". /boot/dietpi/func/dietpi-globals; G_OBTAIN_CPU_USAGE");
        $total_memory = exec("echo \"$(( $(mawk '/^MemTotal:/{print $2;exit}' /proc/meminfo) / 1000 ))\"");
        $free_memory = exec("echo \"$(( $(mawk '/^MemFree:/{print $2;exit}' /proc/meminfo) / 1000 ))\"");
        $memory_usage = intval($total_memory) - intval($free_memory);
        $memory_usage_perc = intval($memory_usage) * 100 /intval($total_memory);
        $total_storage = exec("df -m | mawk '/\/$/{print $2;exit}'");
        $free_storage = exec("df -m | mawk '/\/$/{print $4;exit}'");
        $storage_usage = intval($total_storage) - intval($free_storage);
        $storage_usage_perc = intval($storage_usage) * 100 /intval($total_storage);
        $alsaInfo = exec("cat /proc/asound/card*/pcm0p/sub0/hw_params | sed ':a;N;$!ba;s/\'n'/ | /g'");
        $alsaInfo = ltrim($alsaInfo, 'closed |');
        $lsusb = exec("lsusb");
        $lsusb_port = exec("lsusb -t");
        $hw_param = exec("cat /proc/asound/card1/stream0");
        if(preg_match('/\bNo such file or directory\b/', $hw_param)) {
            $hw_param = "No Sound Cards";
        }
        $aplay = exec("aplay -l");
        $dmesg = $this->rootRead('dmesg');
        $dmesg = (string) end($dmesg);

        return view('frontend.status')->with(['ipLocal' => $ipLocal, 'current_date' => $current_date, 'status' => $status,'cpu_temp'=>$cpu_temp, 'cpu_usage'=>$cpu_usage,'total_memory'=>$total_memory,'free_memory'=>$free_memory,'memory_usage'=>$memory_usage, 'memory_usage_perc'=>$memory_usage_perc,'total_storage'=>$total_storage,'free_storage'=>$free_storage, 'storage_usage'=>$storage_usage,'storage_usage_perc'=>$storage_usage_perc,'alsaInfo'=>$alsaInfo,'lsusb'=>$lsusb,'lsusb_port'=>$lsusb_port, 'hw_param'=>$hw_param, 'aplay'=>$aplay, 'dmesg'=>$dmesg]);
    }

    public function systemSettings(Request $request)
    {
        $selected = exec("grep -cim1 'iface eth0 inet dhcp' /etc/network/interfaces");
        $ipaddress = exec("ip a s eth0 | grep -m1 '^[[:blank:]]*inet ' | mawk '{print $2}' | sed 's|/.*$||'");
        $current_date = date("M d, Y");
        $current_time = date("h:i a");
        $soundCard = exec("sed -n '/^CONFIG_SOUNDCARD=/{s/^[^=]*=//p;q}' /boot/dietpi.txt");
        $amixerCtrlList = [];
        $mixer = array_fill_keys(array_keys(self::BOSS2_CONTROLS), '');
        if (trim($soundCard) === 'allo-boss2-dac-audio') {
            ['controls' => $amixerCtrlList, 'values' => $mixer] = $this->boss2Mixer();
        }
        $hostName = exec("cat /etc/hostname");
        $ipGateway = exec("ip r l 0/0 | mawk '/default/{print $3;exit}'");
        $ipMask = '255.255.255.0';
        $ipDns = exec("mawk '/nameserver/{print $2;exit}' /etc/resolv.conf");
        $soundCard = preg_replace('/\s+/', '', $soundCard);
        $cpuGovernor = exec("sed -n '/^CONFIG_CPU_GOVERNOR=/{s/^[^=]*=//p;q}' /boot/dietpi.txt");
        $cpuGovernor = preg_replace('/\s+/', '', $cpuGovernor);
        $updateDietPiStatus = exec("[ -f '/run/dietpi/.update_available' ] && cat /run/dietpi/.update_available");
        $currentversionDietPi = exec(". /boot/dietpi/.version; echo \"\$G_DIETPI_VERSION_CORE.\$G_DIETPI_VERSION_SUB.\$G_DIETPI_VERSION_RC\"");
        $HW_MODEL = exec(". /boot/dietpi/.hw_model; echo \$G_HW_MODEL");
        $rangeVal = exec("sed -n '/^AUTO_SETUP_SWAPFILE_SIZE=/{s/^[^=]*=//p;q}' /boot/dietpi.txt");

        return view('frontend.system_settings')->with(array_merge($mixer, ['ipAddress' => $ipaddress, 'soundCard' => $soundCard, 'amixerCtrlList' => $amixerCtrlList, 'hostName' => $hostName,'ipGateway' => $ipGateway, 'ipMask' => $ipMask, 'ipDns' => $ipDns, 'current_date' => $current_date,'current_time' => $current_time, 'selectoption' => $selected, 'updateDietPiStatus' => $updateDietPiStatus, 'currentversionDietPi' => $currentversionDietPi,'cpuGovernor' => $cpuGovernor,'HW_MODEL' => $HW_MODEL,'rangeVal' => $rangeVal]));
    }

    public function changeSystemSettings(Request $request)
    {
        $ip = $this->param($request, 'IP');
        $host = $this->param($request, 'host');
        $address = $this->param($request, 'address');
        $gateway = $this->param($request, 'gateway');
        $mask = $this->param($request, 'mask');
        $dns = $this->param($request, 'dns');
        $chag_sort = $this->param($request, 'chag_sort');
        $soundcard = $this->param($request, 'soundcard');
        $cpuGovernor = $this->param($request, 'cpuGovernor');
        // Allo Boss2 mixer settings: amixer control name => [new value, amixer options]
        $mixerSettings = [
            'Master' => [$this->param($request, 'master_chng_val'), '-q'],
            'Digital' => [$this->param($request, 'digital_chng_val'), '-q'],
            'PCM De-emphasis Filter' => [$this->param($request, 'pcm_de_emphasis_val'), '-M -q'],
            'PCM Filter Speed' => [$this->param($request, 'pcm_filter_speed_val'), '-M -q'],
            'PCM High-pass Filter' => [$this->param($request, 'pcm_high_pass_filter_val'), '-M -q'],
            'PCM Nonoversample Emulate' => [$this->param($request, 'pcm_nonoversample_val'), '-M -q'],
            'PCM Phase Compensation' => [$this->param($request, 'pcm_phase_compensation_val'), '-M -q'],
            'HV_Enable' => [$this->param($request, 'hv_enable_val'), '-M -q'],
        ];

        $currentSoundcard = trim(exec("sed -n '/^CONFIG_SOUNDCARD=/{s/^[^=]*=//p;q}' /boot/dietpi.txt"));
        $currentHost = trim(exec("cat /etc/hostname"));
        $currentGovernor = trim(exec("sed -n '/^CONFIG_CPU_GOVERNOR=/{s/^[^=]*=//p;q}' /boot/dietpi.txt"));

        if ($soundcard !== '' && $soundcard !== $currentSoundcard) {
            $this->root('soundcard', $soundcard);
        }

        if ($host === '') {
            return redirect('/user/system_settings')->with(['custom_message' => 'Please enter the hostname']);
        }
        if ($host !== $currentHost) {
            $this->root('hostname', $host);
        }

        if ($soundcard === 'allo-boss2-dac-audio') {
            $amixerCtrlList = $this->boss2Mixer()['controls'];
            foreach ($mixerSettings as $control => [$value, $options]) {
                if (!in_array($control, $amixerCtrlList, true)) {
                    continue;
                }
                if ($control === 'Master' || $control === 'Digital') {
                    // Volume in percent
                    if (!preg_match('/^\d{1,3}$/', $value)) {
                        continue;
                    }
                    $value .= '%';
                } elseif (!preg_match('/^[A-Za-z]+$/', $value)) {
                    // Switch or enumerated value, like "on", "off", "Slow", "Fast"
                    continue;
                }
                exec("amixer -c Boss2 $options set " . escapeshellarg($control) . ' ' . escapeshellarg($value));
            }
            $this->root('mixer-store');
        }
        if ($chag_sort !== '') {
            $this->root('swapfile', $chag_sort);
        }
        if ($cpuGovernor !== '' && $cpuGovernor !== $currentGovernor) {
            $this->root('governor', $cpuGovernor);
        }
        if ($ip === 'dhcp') {
            $this->root('network', 'dhcp');
        } else {
            $this->root('network', 'static', $address, $gateway, $mask, $dns);
        }

        return redirect('/user/system_settings')->with(
            ['custom_message' => '<p>NB: If any of the following items have been changed, please reboot your system to apply the new settings:</p>
	    <ul>
	        <li>IP Address Change (DHCP/STATIC)</li>
		<li>Soundcard Selection</li>
		<li>Update DietPi</li>
	    </ul>'
            ]
        );
    }

    public function updateDietPi(Request $request)
    {
        set_time_limit(0);
        $this->root('update');

        return 1;
    }

    public function reboot(Request $request)
    {
        $this->root('reboot');

        return 1;
    }

    public function power(Request $request)
    {
        $this->root('poweroff');

        return 1;
    }
}
