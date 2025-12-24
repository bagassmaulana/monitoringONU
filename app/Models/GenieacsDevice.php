<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sushi\Sushi;
use Carbon\Carbon;

class GenieacsDevice extends Model
{
    use Sushi;
    
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'serialNumber', 'softwareVersion', 'manufaktur','ipAddress', 'mode','channel','ssid', 'security',
        'password','rxpower','active' ,'lastInform', 'status', 
    ];
    
    protected $schema = [
        'id' => 'string',
        'serialNumber' => 'string',
        'softwareVersion' => 'string',
        'manufaktur' => 'string',
        'ipAddress' => 'string',
        'mode'      => 'string',
        'channel' => 'string',
        'ssid' => 'string',
        'security' => 'string',
        'password' => 'string',
        'rxpower' => 'string',
        'active' => 'string',
        'lastInform' => 'string',
        'status' => 'string',
    ];

    public function getRows(): array
    {
        // 1. Tentukan semua path parameter yang ingin diambil dari GenieACS (Projection)
        $projections = [
            '_id', '_lastInform',
            'DeviceID.SerialNumber',
            'InternetGatewayDevice.DeviceInfo.SerialNumber',
            'Device.DeviceInfo.SerialNumber',
            'InternetGatewayDevice.DeviceInfo.SoftwareVersion',
            'Device.DeviceInfo.SoftwareVersion',
            'InternetGatewayDevice.DeviceInfo.Manufacturer',
            'Device.DeviceInfo.Manufacturer',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ExternalIPAddress',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.2.WANIPConnection.1.ExternalIPAddress',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.3.WANIPConnection.1.ExternalIPAddress',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.ExternalIPAddress',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.Standard',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.2.Standard',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.Channel',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.2.Channel',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.2.SSID',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.BeaconType',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.TotalAssociations',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.2.TotalAssociations',
            'VirtualParameters.RXPower'
        ];

        $apiUrl = 'http://10.20.26.6:7557/devices?projection=' . implode(',', $projections); 

        // 2. Ambil data dengan timeout 60 detik agar tidak "Connection Timeout"
        try {
            $response = Http::withBasicAuth('admin', 'admin')
                            ->timeout(60) 
                            ->get($apiUrl);

            if ($response->failed()) {
                return [];
            }
        } catch (\Exception $e) {
            return [];
        }

        $devices = $response->json();
        if (!is_array($devices)) {
            return [];
        }
        
        $formattedRows = [];
        
        // Fungsi pembantu untuk mengambil nilai dari array GenieACS
        $extractValue = function ($param, $default = 'N/A') {
            return (is_array($param) && isset($param['_value'])) ? $param['_value'] : $default;
        };
        
        foreach ($devices as $device) {
            
            // --- PROSES EKSTRAKSI DATA (Definisikan Variabel) ---
            
            // 1. Serial Number
            $serialParam = $device['InternetGatewayDevice']['DeviceInfo']['SerialNumber'] 
                        ?? $device['DeviceID']['SerialNumber'] 
                        ?? $device['Device']['DeviceInfo']['SerialNumber'] 
                        ?? $device['_id'] ?? null;
            $serialNumber = $extractValue($serialParam); 

            // 2. ID untuk Filament
            $deviceId = $device['_id'] ?? $serialNumber;

            // 3. Manufaktur
            $manufakturParam = $device['InternetGatewayDevice']['DeviceInfo']['Manufacturer'] 
                            ?? $device['Device']['DeviceInfo']['Manufacturer'] ?? null;
            $manufaktur = $extractValue($manufakturParam);
            
            // 4. Software Version
            $swParam = $device['InternetGatewayDevice']['DeviceInfo']['SoftwareVersion'] 
                    ?? $device['Device']['DeviceInfo']['SoftwareVersion'] ?? null;
            $softwareVersion = $extractValue($swParam);

            // 5. IP Address
            $ipParam = $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['1']['WANIPConnection']['1']['ExternalIPAddress']
                    ?? $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['2']['WANIPConnection']['1']['ExternalIPAddress']
                    ?? $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['3']['WANIPConnection']['1']['ExternalIPAddress']
                    ?? $device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['4']['WANIPConnection']['1']['ExternalIPAddress'] ?? null;
            $ipAddress = $extractValue($ipParam);

            // 6. Mode & Channel
            $mode = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['Standard'] ?? null);
            $channel = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['Channel'] ?? null);

            // 7. SSID & Security & Password
            $ssid = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['SSID'] ?? null);
            $security = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['BeaconType'] ?? null);
            $password = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['KeyPassphrase'] ?? null);

            // 8. RXPower & Active
            $rxpower = $extractValue($device['VirtualParameters']['RXPower'] ?? null);
            $active = $extractValue($device['InternetGatewayDevice']['LANDevice']['1']['WLANConfiguration']['1']['TotalAssociations'] ?? null);

            // 9. Status (Logika Carbon)
            $lastInform = $device['_lastInform'] ?? null;
            $status = 'OFFLINE';
            if ($lastInform) {
                try {
                    $lastInformTime = \Carbon\Carbon::parse($lastInform);
                    $limitOnline = \Carbon\Carbon::now()->subMinutes(5);
                    $status = $lastInformTime->greaterThan($limitOnline) ? 'ONLINE' : 'OFFLINE';
                } catch (\Exception $e) {
                    $status = 'ERROR';
                }
            }

            // --- MASUKKAN KE ARRAY HASIL ---
            $formattedRows[] = [
                'id'              => $deviceId,      
                'serialNumber'    => $serialNumber,   
                'softwareVersion' => $softwareVersion,
                'manufaktur'      => $manufaktur,
                'ipAddress'       => $ipAddress,
                'mode'            => $mode,
                'channel'         => $channel, 
                'ssid'            => $ssid,
                'security'        => $security,
                'password'        => $password,
                'rxpower'         => $rxpower,
                'active'          => $active,
                'lastInform'      => $lastInform,
                'status'          => $status,
            ];
        }

        return $formattedRows;
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'device_id');
    }
    
}