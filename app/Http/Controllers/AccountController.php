<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccountController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function Index()
    {
        $current_date = date("M d, Y");
        $current_time = date("h:i a");
        $ipaddress = exec("ip a s eth0 | grep -m1 '^[[:blank:]]*inet ' | mawk '{print $2}' | sed 's|/.*$||'");
        $hostName = exec("cat /etc/hostname");
        $soundCard = exec("sed -n '/^CONFIG_SOUNDCARD=/{s/^[^=]*=//p;q}' /boot/dietpi.txt");

        $mixer = array_fill_keys(array_keys(self::BOSS2_CONTROLS), '');
        if (trim($soundCard) === 'allo-boss2-dac-audio') {
            $mixer = $this->boss2Mixer()['values'];
        }

        $mpd_status = rtrim(exec("systemctl is-active mpd"));
        $mpd = $this->mpdConfig();
        $mpdNativeOutput = $mpd['frequency'] === 'Native' ? 0 : 1;
        $outputFrequencies = $mpd['frequency'] === 'Native' ? 'Native' : $mpd['frequency'] . ' Hz';
        $bitDepth = $mpd['bitDepth'];

        $roon_status = rtrim(exec("systemctl is-active roonbridge"));

        $daemon_status = rtrim(exec("systemctl is-active networkaudiod"));

        $wifiStatus = rtrim(exec("systemctl is-active hostapd"));

        $wifi = $this->wifiConfig();
        $currentSSID = $wifi['ssid'];
        $currentPasskey = $wifi['passphrase'];

        $shairPortStatus = rtrim(exec("systemctl is-active shairport-sync"));
        $shairport = $this->shairportConfig();
        $outputFrequencies_shair = $shairport['frequency'];
        $bitDepth_shair = $shairport['bitDepth'];

        $cpu_temp = exec(". /boot/dietpi/func/dietpi-globals; G_OBTAIN_CPU_TEMP");

        $gmrenderStatus = rtrim(exec("systemctl is-active gmediarender"));

        $netdataStatus = rtrim(exec("systemctl is-active netdata"));

        $squeezeliteStatus = rtrim(exec("systemctl is-active squeezelite"));

        $bitDepth_squeezelite = $this->squeezeliteConfig()['bitDepth'];

        return view('frontend.dashboard')->with(array_merge($mixer, ['ipAddress' => $ipaddress, 'current_date' => $current_date, 'current_time' => $current_time, 'ipaddress' => $ipaddress, 'hostName' => $hostName, 'soundCard' => $soundCard, 'mpd_status'=>$mpd_status, 'outputFrequencies'=>$outputFrequencies,'bitDepth'=>$bitDepth,'roon_status'=>$roon_status, 'daemon_status' =>$daemon_status,'wifiStatus'=>$wifiStatus,'currentSSID'=>$currentSSID, 'currentPasskey'=>$currentPasskey,'shairPortStatus'=>$shairPortStatus,'cpu_temp' =>$cpu_temp, 'outputFrequencies_shair'=>$outputFrequencies_shair,'bitDepth_shair'=>$bitDepth_shair, 'mpdNativeOutput'=>$mpdNativeOutput, 'gmrenderStatus'=>$gmrenderStatus, 'netdataStatus'=>$netdataStatus, 'squeezeliteStatus'=>$squeezeliteStatus, 'bitDepth_squeezelite'=>$bitDepth_squeezelite]));
    }
}
