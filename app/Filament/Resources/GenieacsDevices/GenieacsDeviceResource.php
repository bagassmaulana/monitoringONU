<?php

namespace App\Filament\Resources\GenieacsDevices;

use App\Filament\Resources\GenieacsDevices\GenieacsDeviceResource\Pages;
use App\Filament\Resources\GenieacsDevices\Pages\ListGenieacsDevices;
use App\Models\GenieacsDevice;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use BackedEnum;
use Filament\Actions\Action;
// use Filament\Tables\Actions\Action; 
use Filament\Forms\Components\TextInput; 
use Illuminate\Support\Facades\Http; 
use Filament\Notifications\Notification; 
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\HeaderActionsPosition;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use function Symfony\Component\Translation\t;

class GenieacsDeviceResource extends Resource
{
    protected static ?string $model = GenieacsDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'Genieacs Device';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ONLINE' => 'success',
                        'OFFLINE' => 'warning',
                        // default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('serialNumber')->label('Serial number')->searchable(),
                TextColumn::make('softwareVersion')->label('SW Version')->searchable(),
                TextColumn::make('manufaktur')->label('Manufaktur')->searchable(),
                TextColumn::make('ipAddress')->label('IP Address')->searchable(),
                TextColumn::make(name: 'mode')->label (label:'Mode')->searchable(),
                TextColumn::make(name: 'channel')->label (label:'Channel')->searchable(),
                TextColumn::make('ssid')->label('SSID')->searchable(),
                TextColumn::make('security')->label('Security')->searchable(),
                TextColumn::make('password')->label('WiFi Password'),
                TextColumn::make('rxpower')->label('RXPower'),
                TextColumn::make(name: 'active')->label(label: 'Device Active'),
                TextColumn::make('lastInform')->label('Last Inform')->dateTime(),
            ])
            ->filters([
                SelectFilter::make('manufaktur')
                ->label('Filter Manufaktur')
                ->options(function () {
                    // Mengambil daftar unik manufaktur dari model Sushi Anda
                    return \App\Models\GenieacsDevice::query()
                        ->pluck('manufaktur', 'manufaktur')
                        ->toArray();
                })
                ->placeholder('Semua Manufaktur'),
            ])
            ->actions([
                self::gantiParameter(),
                self::rebootDevice(),
                self::deleteDevice(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGenieacsDevices::route('/'),
        ];
    }

    protected static function gantiParameter(): Action
    {
        // ⚠️ KREDENSIAL: Sesuaikan dengan kredensial GenieACS Anda
        $username = 'admin'; 
        $password = 'admin'; 
        $baseUrl = 'http://10.20.26.6:7557'; 

        return Action::make('gantiParameter')
            ->label('Ganti Parameter')
            ->color('info')
            ->icon('heroicon-o-pencil-square')
            // Mengubah judul modal menjadi Serial Number
            ->modalHeading(fn (GenieacsDevice $record): string => "Device {$record->serialNumber}")
            // Mengisi form dengan nilai saat ini
            ->fillForm(function (GenieacsDevice $record): array {
                return [
                    'ipAddress' => $record->ipAddress,
                    'ssid' => $record->ssid,
                    'security'=> $record-> security,
                    'mode'=> $record-> mode,
                    'channel'=>$record->channel,
                    // 'password'=> $record-> password,
                    'password'=> null,
                ];
            })
            ->form([
                TextInput::make('ipAddress')
                    ->label('IP Address (WAN)') 
                    ->maxLength(255),

                Select::make(name: 'mode')
                    ->label(label: 'Mode')
                    ->options(options: [
                        'b' => '802.11b',
                        'g' => '802.11g',
                        'b,g' => '802.11b/g',
                        'n' => '802.11n',
                        'g,n'=> '802.11g/n',
                        'b,g,n' =>'802.11b/g/n',
                    ])
                    ->placeholder('Pilih Type Mode'),

                Select::make(name: 'channel')
                    ->label(label: 'Channel')
                    ->options(options: [
                        '0' => '0 (Auto)',
                        '1' => '1',
                        '2' => '2',
                        '3' => '3',
                        '4' => '4',
                        '5' => '5',
                        '6' => '6',
                        '7' => '7',
                        '8' => '8',
                        '9' => '9',
                        '10' => '10',
                        '11' => '11',
                        '12' => '12',
                        '13' => '13',
                    ])
                    ->placeholder('Pilih Type Channel')
                    ->nullable(),
                
                TextInput::make('ssid')
                    ->label('SSID Baru')
                    ->maxLength(255),
                
                Select::make('security')
                ->label('Ubah Security')
                ->options([
                    'None' => 'None',
                    'WPA' => 'WPA',
                    '11i' => 'WPA2', // 11I adalah uppercase dari 11i
                    'WPAand11i'=> 'WPA/WPA2', 
                ])
                ->placeholder('Pilih Tipe Keamanan')
                ->nullable()
                ->helperText('Hanya pilih jika ingin mengubah tipe keamanan Wi-Fi.'),

                TextInput::make('password')
                    ->label('Password WiFi Baru')
                    ->placeholder('Kosongkan jika tidak ingin diubah') 
                    ->minLength(8)
                    ->maxLength(64)
                    ->nullable() 
                    ->helperText('Isi kolom ini hanya jika Anda ingin mengubah password.')
                    
                ])

            ->action(function (array $data, GenieacsDevice | null $record) use ($baseUrl, $username, $password) {
                
                if (is_null($record)) {
                    Notification::make()
                        ->title('Gagal Memuat Konteks')
                        ->body('Data perangkat hilang. Silakan muat ulang halaman.')
                        ->danger()
                        ->send();
                    return;
                }
                
                $deviceId = $record->id; 
                $encodedDeviceId = urlencode($deviceId);

                $parameterValues = [];
                $changedFields = []; 
                
                // 1. Ganti IP Address (Menggunakan Path IPAddress di Connection 2)
                if (!empty($data['ipAddress']) && $data['ipAddress'] !== $record->ipAddress) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.WANDevice.1.WANConnectionDevice.2.WANIPConnection.1.ExternalIPAddress", 
                        $data['ipAddress'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "IP Address";
                }

                //GANTI MODE
                if (!empty($data['mode']) && $data['mode'] !== $record->channel) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.Standard", 
                        $data['mode'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "Mode";
                }


                //GANTI CHANNEL
                if (isset($data['channel']) && $data['channel'] !== $record->channel) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.Channel", 
                        $data['channel'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "Channel";
                }

                // 2. Ganti SSID (Path IGD yang sudah terkonfirmasi berhasil)
                if (!empty($data['ssid']) && $data['ssid'] !== $record->ssid) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID", 
                        $data['ssid'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "SSID";
                }

                // Ganti Security
                if (!empty($data['security']) && $data['security'] !== $record->security) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.BeaconType", 
                        $data['security'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "Security";
                }

                // 3. Ganti Password (Path IGD yang dikonfirmasi oleh Dataset Anda)
                if (!empty($data['password'])) {
                    $parameterValues[] = [
                        "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase", 
                        $data['password'], 
                        "xsd:string"
                    ];
                    $changedFields[] = "Password";
                }

                if (empty($parameterValues)) {
                    Notification::make()
                        ->title('Tidak Ada Perubahan')
                        ->body('Nilai yang dimasukkan sama dengan nilai saat ini atau kosong.')
                        ->warning()
                        ->send();
                    return;
                }
                
                // --- PENGIRIMAN ASINKRON ---
                
                $setParamPayload = [
                    "name" => "setParameterValues",
                    "parameterValues" => $parameterValues
                ];

                $response1 = Http::withBasicAuth($username, $password)
                ->timeout(60)
                ->post("{$baseUrl}/devices/{$encodedDeviceId}/tasks?connection_request", $setParamPayload);

                $refreshPayload = [
                    "name" => "refreshObject",
                    "objectName" => "InternetGatewayDevice.ManagementServer" 
                ];

                $response2 = Http::withBasicAuth($username, $password)
                ->timeout(30)
                ->post("{$baseUrl}/devices/{$encodedDeviceId}/tasks?connection_request", $refreshPayload);

                if ($response1->successful() && $response2->successful()) {
                    
                    $fieldsList = implode('/', $changedFields);
                    
                    Notification::make()
                        ->title("Pergantian {$fieldsList} pada device {$deviceId} sedang diproses")
                        ->body("Perintah Set Parameter dan Refresh telah dikirim ke GenieACS")
                        ->success()
                        ->duration(10000) 
                        ->send();
                } else {
                    $errorBody = "Set Param Status: " . $response1->status() . ". Refresh Status: " . $response2->status();

                    Notification::make()
                        ->title('Task Gagal Dikirim ke GenieACS')
                        ->body("Gagal mengirim task. {$errorBody}. Pastikan kredensial benar. Respon: {$response1->body()}") 
                        ->danger()
                        ->send();
                }
            });            
    }

    //REBOOTT
    protected static function rebootDevice(): Action
    {
        return Action::make('rebootDevice')
            ->label('Reboot')
            ->icon('heroicon-o-arrow-path')
            ->color('danger')
            ->requiresConfirmation() // Agar tidak sengaja reboot
            ->modalHeading(fn (GenieacsDevice $record): string => "Reboot Device {$record->serialNumber}")
            ->modalDescription('Apakah Anda yakin ingin mereboot perangkat ini? Koneksi internet akan terputus selama proses reboot.')
            ->action(function (GenieacsDevice $record) {
                // Ambil URL dari config yang sudah Anda buat
                $baseUrl = config('genieacs.url', 'http://10.20.26.6:7557');
                $username = 'admin'; 
                $password = 'admin'; 
                $encodedDeviceId = urlencode($record->id);

                // Perintah Reboot di TR-069
                $response = \Illuminate\Support\Facades\Http::withBasicAuth($username, $password)
                    ->timeout(60)
                    ->post("{$baseUrl}/devices/{$encodedDeviceId}/tasks?connection_request", [
                        "name" => "reboot"
                    ]); 

                if ($response->successful()) {
                    \Filament\Notifications\Notification::make()
                        ->title('Perintah Reboot Dikirim')
                        ->body('Perangkat sedang memulai ulang.')
                        ->success()
                        ->send();
                } else {
                    \Filament\Notifications\Notification::make()
                        ->title('Gagal Reboot')
                        ->body('Terjadi kesalahan koneksi ke GenieACS.')
                        ->danger()
                        ->send();
                }
            });
    }    

    //DELETE DEVICESS
    protected static function deleteDevice(): Action
    {
        return Action::make('deleteDevice')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus Perangkat')
            ->modalDescription('Apakah Anda yakin ingin menghapus perangkat ini dari sistem? Perangkat akan hilang dari GenieACS dan database lokal.')
            ->modalSubmitActionLabel('Ya, Hapus Permanen')
            ->action(function (GenieacsDevice $record) {
                $baseUrl = config('genieacs.url', 'http://10.20.26.6:7557');
                $username = 'admin';
                $password = 'admin';
                $encodedDeviceId = urlencode($record->id);

                // 1. Kirim permintaan DELETE ke API GenieACS
                $response = \Illuminate\Support\Facades\Http::withBasicAuth($username, $password)
                    ->timeout(60)
                    ->delete("{$baseUrl}/devices/{$encodedDeviceId}");

                if ($response->successful() || $response->status() == 404) {
                    // 2. Jika sukses (atau perangkat memang sudah tidak ada di GenieACS),
                    // hapus record dari database Laravel kita
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Perangkat Berhasil Dihapus')
                        ->success()
                        ->send();
                } else {
                    \Filament\Notifications\Notification::make()
                        ->title('Gagal Menghapus dari GenieACS')
                        ->body('Pastikan koneksi ke server GenieACS stabil.')
                        ->danger()
                        ->send();
                }
            });
    }
}